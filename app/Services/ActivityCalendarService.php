<?php

namespace App\Services;

use App\Models\Activity;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Log;
use InnoGE\LaravelMsGraphMail\Authentication\ClientSecret;
use InnoGE\LaravelMsGraphMail\Services\MicrosoftGraphApiService;
use RuntimeException;

/**
 * Adds activities to the organization's Outlook calendars through Microsoft
 * Graph, using the Azure app in config('activities.calendar_app').
 *
 * The calendars belong to Microsoft 365 groups, and Graph doesn't let an app
 * write to a group calendar. So the event is created in the organizer mailbox
 * and the group is invited, which puts it on the group's calendar.
 *
 * Which activity type goes to which calendar: config('activities.calendars').
 */
class ActivityCalendarService
{
    /**
     * Calendar settings for an activity type, or null when that type isn't
     * published. Types are stored with their Arabic label
     * ("Course – دورة"), so only the English part is compared.
     */
    public function calendarFor(?string $activityType): ?array
    {
        $type = trim(preg_split('/\s+[–-]\s+/u', (string) $activityType)[0]);

        foreach (config('activities.calendars', []) as $calendar) {
            if (in_array(strtolower($type), array_map('strtolower', $calendar['activity_types']), true)) {
                return $calendar;
            }
        }

        return null;
    }

    /**
     * Add the activity to its calendar, if its type has one. Failures are
     * logged, never thrown, so a calendar outage can't block activity creation.
     *
     * @return string|null name of the calendar that could NOT be updated, null when all is well
     */
    public function publish(Activity $activity): ?string
    {
        $calendar = $this->calendarFor($activity->activity_type);

        if (!$calendar) {
            return null;
        }

        try {
            $this->createEvent($calendar, $activity);

            return null;
        } catch (\Throwable $e) {
            Log::error("Failed to add activity to {$calendar['label']}: " . $e->getMessage(), [
                'activity_id' => $activity->activity_id,
            ]);

            return $calendar['label'];
        }
    }

    private function createEvent(array $calendar, Activity $activity): void
    {
        $organizer = config('activities.calendar_organizer');

        if (empty($calendar['mailbox']) || empty($organizer)) {
            throw new RuntimeException('the calendar or organizer address is empty in .env');
        }

        $invitation = [
            'attendees' => [[
                'type' => 'required',
                'emailAddress' => ['address' => $calendar['mailbox'], 'name' => $calendar['label']],
            ]],
            'responseRequested' => false,
        ];

        foreach ($this->eventPayloads($activity) as $event) {
            $this->graph()
                ->post('/users/' . rawurlencode($organizer) . '/calendar/events', $event + $invitation)
                ->throw();
        }
    }

    /**
     * One event per activity, except multi-day activities: one per day.
     *
     * @return array<int, array>
     */
    private function eventPayloads(Activity $activity): array
    {
        $event = $this->eventPayload($activity);
        $timeZone = config('activities.calendar_timezone');

        if ($activity->schedule_type === 'datetime') {
            $first = $activity->start_date->format('Y-m-d');
            $last = ($activity->end_date ?? $activity->start_date)->format('Y-m-d');
            $event = $this->timed($event, $first, $activity->start_time, $activity->end_time);

            // Same hours every day: a daily series, not one block running overnight
            if ($last > $first) {
                $event['recurrence'] = [
                    'pattern' => ['type' => 'daily', 'interval' => 1],
                    'range' => ['type' => 'endDate', 'startDate' => $first, 'endDate' => $last, 'recurrenceTimeZone' => $timeZone],
                ];
            }

            return [$event];
        }

        if ($activity->schedule_type === 'multi_day') {
            return collect($activity->schedule_days)->values()->map(function ($day, $i) use ($event, $activity, $timeZone) {
                $number = $i + 1;
                $event['subject'] .= " (Day {$number})";
                $event['transactionId'] = $activity->activity_id . '-' . $number;

                if (!empty($day['start_time']) && !empty($day['end_time'])) {
                    return $this->timed($event, $day['date'], $day['start_time'], $day['end_time']);
                }

                $event['start'] = ['dateTime' => $day['date'] . 'T00:00:00', 'timeZone' => $timeZone];
                $event['end'] = ['dateTime' => date('Y-m-d', strtotime($day['date'] . ' +1 day')) . 'T00:00:00', 'timeZone' => $timeZone];

                return $event;
            })->all();
        }

        return [$event];
    }

    private function timed(array $event, string $date, string $startTime, string $endTime): array
    {
        $timeZone = config('activities.calendar_timezone');

        return array_merge($event, [
            'isAllDay' => false,
            'start' => ['dateTime' => $date . 'T' . substr($startTime, 0, 5) . ':00', 'timeZone' => $timeZone],
            'end' => ['dateTime' => $date . 'T' . substr($endTime, 0, 5) . ':00', 'timeZone' => $timeZone],
        ]);
    }

    private function eventPayload(Activity $activity): array
    {
        $timeZone = config('activities.calendar_timezone');
        $start = $activity->start_date;
        $end = $activity->end_date ?? $start;

        $lines = array_filter([
            $activity->activity_title_en,
            $activity->activity_title_ar,
            'Type: ' . $activity->activity_type,
            $activity->external_id ? 'Reference: ' . $activity->external_id : null,
        ]);

        $event = [
            'subject' => $activity->activity_title_en ?: $activity->activity_title_ar,
            'body' => ['contentType' => 'text', 'content' => implode("\n", $lines)],
            // All-day unless the schedule has times (see eventPayloads). All-day events end at midnight AFTER the last day.
            'isAllDay' => true,
            'start' => ['dateTime' => $start->format('Y-m-d\T00:00:00'), 'timeZone' => $timeZone],
            'end' => ['dateTime' => $end->copy()->addDay()->format('Y-m-d\T00:00:00'), 'timeZone' => $timeZone],
            'showAs' => 'free',
            'isReminderOn' => false,
            // Lets Graph ignore a repeated request for the same activity
            'transactionId' => $activity->activity_id,
        ];

        if ($activity->venue) {
            $event['location'] = ['displayName' => $activity->venue];
        }

        return $event;
    }

    /** Authenticated Graph client; token handling is shared with the mail package. */
    private function graph(): PendingRequest
    {
        $config = config('activities.calendar_app');

        if (empty($config['tenant_id']) || empty($config['client_id']) || empty($config['client_secret'])) {
            throw new RuntimeException('the HF_CALENDAR_* / MSGRAPH_* credentials are not set in .env');
        }

        $service = new class($config['tenant_id'], $config['client_id'], new ClientSecret($config['client_secret'])) extends MicrosoftGraphApiService {
            public function client(): PendingRequest
            {
                return $this->getBaseRequest()->timeout(15);
            }
        };

        return $service->client();
    }
}
