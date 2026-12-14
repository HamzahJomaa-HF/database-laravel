<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Message from a Super Admin to a data focal point, sent from the
 * Focal Points & Participants page. Can list the focal point's activities
 * that still have no participants imported.
 */
class FocalPointReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $body,
        public string $recipientName,
        public string $senderName,
        public Collection $pendingActivities,
        public array $summary = [],
    ) {
    }

    public function build()
    {
        // Sender comes from the server .env (see config/activities.php → notifications)
        $from = config('activities.notifications.from_address');
        if ($from) {
            $this->from($from, config('activities.notifications.from_name'));
        }

        return $this
            ->subject($this->subjectLine)
            ->view('emails.focal-point-reminder')
            ->with([
                'body'              => $this->body,
                'recipientName'     => $this->recipientName,
                'senderName'        => $this->senderName,
                'pendingActivities' => $this->pendingActivities,
                'summary'           => $this->summary,
                'importUrl'         => route('activity-users.import.form'),
            ]);
    }
}
