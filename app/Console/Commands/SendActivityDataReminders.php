<?php

namespace App\Console\Commands;

use App\Mail\ActivityDataReminder;
use App\Models\Activity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Emails the data focal points of every finished activity whose participants
 * are not entered yet. Scheduled daily in routes/console.php. Stops for an
 * activity once it has participants or its "Contains Data" is "No data".
 */
class SendActivityDataReminders extends Command
{
    protected $signature = 'activities:send-data-reminders {--dry-run : List the emails without sending them}';

    protected $description = 'Remind data focal points to enter the data of activities that have ended';

    public function handle(): int
    {
        $settings = config('activities.data_reminder');
        $today = now($settings['timezone'])->toDateString();

        $activities = Activity::with('assignedProjects')
            ->whereRaw('COALESCE(end_date, start_date)::date < ?', [$today])
            ->whereRaw('COALESCE(end_date, start_date)::date >= ?', [$settings['start_date']])
            ->where(fn ($q) => $q->whereNull('contains_data')->orWhere('contains_data', true))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('activity_users')
                ->whereColumn('activity_users.activity_id', 'activities.activity_id')
                ->whereNull('activity_users.deleted_at'))
            ->orderBy('end_date')
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($activities as $activity) {
            foreach ($this->dataFocalPoints($activity->activity_id) as $employee) {
                if ($this->option('dry-run')) {
                    $this->line("{$activity->external_id} -> {$employee->email}");
                    continue;
                }

                // One failed address must not stop the others
                try {
                    Mail::mailer(config('activities.notifications.mailer'))
                        ->to($employee->email)
                        ->send(new ActivityDataReminder($activity, $employee->first_name ?: 'Focal Point'));
                    $sent++;
                } catch (\Throwable $e) {
                    $failed++;
                    Log::error('Activity data reminder failed', [
                        'activity_id' => $activity->activity_id,
                        'employee_id' => $employee->employee_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        if (!$this->option('dry-run')) {
            $summary = "Activity data reminders: {$sent} sent, {$failed} failed, {$activities->count()} activities pending.";
            $this->info($summary);
            Log::info($summary);
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function dataFocalPoints(string $activityId)
    {
        return DB::table('activity_focal_points as afp')
            ->join('rp_focalpoints as rf', 'rf.rp_focalpoints_id', '=', 'afp.rp_focalpoints_id')
            ->join('employees as e', 'e.employee_id', '=', 'rf.employee_id')
            ->where('afp.activity_id', $activityId)
            ->whereNull('afp.deleted_at')
            ->whereNull('rf.deleted_at')
            ->whereNull('e.deleted_at')
            ->whereNotNull('e.email')
            ->where('e.email', '!=', '')
            ->select('e.employee_id', 'e.first_name', 'e.email')
            ->distinct()
            ->get();
    }
}
