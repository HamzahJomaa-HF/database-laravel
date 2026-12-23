<?php

namespace App\Console\Commands;

use App\Mail\ActivityDataReminder;
use App\Models\Activity;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends each data focal point one email listing all their finished activities
 * whose participants are not entered yet. Scheduled daily in routes/console.php.
 * An activity leaves the list once it has participants or its "Contains Data"
 * is "No data"; a person with nothing left gets no email.
 */
class SendActivityDataReminders extends Command
{
    protected $signature = 'activities:send-data-reminders {--dry-run : List the emails without sending them}';

    protected $description = 'Remind data focal points to enter the data of activities that have ended';

    public function handle(): int
    {
        $settings = config('activities.data_reminder');
        $today = now($settings['timezone'])->toDateString();

        $activities = Activity::query()
            ->whereRaw('COALESCE(end_date, start_date)::date < ?', [$today])
            ->whereRaw('COALESCE(end_date, start_date)::date >= ?', [$settings['start_date']])
            ->where(fn ($q) => $q->whereNull('contains_data')->orWhere('contains_data', true))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('activity_users')
                ->whereColumn('activity_users.activity_id', 'activities.activity_id')
                ->whereNull('activity_users.deleted_at'))
            ->orderByRaw('COALESCE(end_date, start_date)') // longest waiting first
            ->orderBy('activity_title_en')
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($this->recipients($activities) as $recipient) {
            if ($this->option('dry-run')) {
                $this->line("{$recipient->email}: " . $recipient->activities->pluck('external_id')->implode(', '));
                continue;
            }

            // One failed address must not stop the others
            try {
                Mail::mailer(config('activities.notifications.mailer'))
                    ->to($recipient->email)
                    ->send(new ActivityDataReminder($recipient->activities, $recipient->first_name ?: 'Focal Point'));
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error('Activity data reminder failed', [
                    'employee_id' => $recipient->employee_id,
                    'activity_ids' => $recipient->activities->pluck('activity_id')->all(),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (!$this->option('dry-run')) {
            $summary = "Activity data reminders: {$sent} sent, {$failed} failed, {$activities->count()} activities pending.";
            $this->info($summary);
            Log::info($summary);
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Every data focal point of these activities, each with their own list of activities. */
    private function recipients(Collection $activities): Collection
    {
        return DB::table('activity_focal_points as afp')
            ->join('rp_focalpoints as rf', 'rf.rp_focalpoints_id', '=', 'afp.rp_focalpoints_id')
            ->join('employees as e', 'e.employee_id', '=', 'rf.employee_id')
            ->whereIn('afp.activity_id', $activities->pluck('activity_id'))
            ->whereNull('afp.deleted_at')
            ->whereNull('rf.deleted_at')
            ->whereNull('e.deleted_at')
            ->whereNotNull('e.email')
            ->where('e.email', '!=', '')
            ->get(['e.employee_id', 'e.first_name', 'e.email', 'afp.activity_id'])
            ->groupBy('employee_id')
            ->map(fn ($rows) => (object) [
                'employee_id' => $rows[0]->employee_id,
                'first_name'  => $rows[0]->first_name,
                'email'       => $rows[0]->email,
                'activities'  => $activities->whereIn('activity_id', $rows->pluck('activity_id'))->values(),
            ])
            ->values();
    }
}
