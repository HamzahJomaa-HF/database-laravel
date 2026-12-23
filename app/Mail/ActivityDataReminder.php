<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Daily reminder to a data focal point: one email listing all of their
 * activities that have ended and have no participant data yet.
 */
class ActivityDataReminder extends Mailable
{
    use Queueable, SerializesModels;

    /** @param Collection<int, \App\Models\Activity> $activities */
    public function __construct(
        public Collection $activities,
        public string $recipientName,
    ) {
    }

    public function build()
    {
        // Sender comes from the server .env (see config/activities.php → notifications)
        $from = config('activities.notifications.from_address');
        if ($from) {
            $this->from($from, config('activities.notifications.from_name'));
        }

        $today = now(config('activities.data_reminder.timezone'))->toDateString();
        $rows = $this->activities->map(function ($activity) use ($today) {
            $ended = $activity->end_date ?? $activity->start_date;
            $days = $ended ? (int) Carbon::parse($ended->toDateString())->diffInDays(Carbon::parse($today)) : null;

            return [
                'title'    => $activity->activity_title_en ?: $activity->activity_title_ar,
                'title_ar' => $activity->activity_title_en ? $activity->activity_title_ar : null,
                'meta'     => implode(' · ', array_filter([$activity->folder_name ?? $activity->external_id, $activity->venue])),
                'ended'    => $ended?->format('d M Y'),
                'ago'      => $days === null ? null : ($days === 1 ? 'yesterday' : "{$days} days ago"),
            ];
        })->values();

        return $this
            ->subject($rows->count() === 1
                ? 'Reminder: Please enter the data for "' . $rows[0]['title'] . '"'
                : "Reminder: {$rows->count()} activities are waiting for their data")
            ->view('emails.activity-data-reminder')
            ->with([
                'rows'          => $rows,
                'activitiesUrl' => config('activities.notifications.activities_url'),
            ]);
    }
}
