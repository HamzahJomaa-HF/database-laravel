<?php

namespace App\Mail;

use App\Models\Activity;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ActivityCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Activity $activity;
    public string $submittedBy;
    public string $editUrl;

    public function __construct(Activity $activity, string $submittedBy, string $editUrl)
    {
        $this->activity = $activity;
        $this->submittedBy = $submittedBy;
        $this->editUrl = $editUrl;
    }

    public function build()
    {
        $title = $this->activity->activity_title_en ?: $this->activity->activity_title_ar;

        return $this->subject('New Activity Submitted - ' . $title)
            ->view('emails.activity-created')
            ->with([
                'title' => $title,
                'submittedBy' => $this->submittedBy,
                'editUrl' => $this->editUrl,
                'activity' => $this->activity,
            ]);
    }
}
