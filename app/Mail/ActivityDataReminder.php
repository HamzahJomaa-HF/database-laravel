<?php

namespace App\Mail;

use App\Models\Activity;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Reminder to a data focal point: the activity has ended and its
 * participant data has not been entered yet.
 */
class ActivityDataReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Activity $activity,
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

        $title = $this->activity->activity_title_en ?: $this->activity->activity_title_ar;

        return $this
            ->subject('Reminder: Please enter the data for "' . $title . '"')
            ->view('emails.activity-data-reminder')
            ->with([
                'details' => array_filter([
                    'Activity (EN)' => $this->activity->activity_title_en,
                    'Activity (AR)' => $this->activity->activity_title_ar,
                    'Activity ID'   => $this->activity->folder_name ?? $this->activity->external_id,
                    'Type'          => $this->activity->activity_type,
                    'Start date'    => $this->activity->start_date?->format('d M Y'),
                    'End date'      => $this->activity->end_date?->format('d M Y'),
                    'Schedule'      => implode('; ', $this->activity->scheduleLines()),
                    'Venue'         => $this->activity->venue,
                    'Project(s)'    => $this->activity->assignedProjects->pluck('name')->implode(', '),
                ]),
                'dataEntryUrl' => config('activities.notifications.data_entry_url'),
            ]);
    }
}
