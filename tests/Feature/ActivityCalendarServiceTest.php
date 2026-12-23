<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Services\ActivityCalendarService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ActivityCalendarServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'activities.calendar_app' => ['tenant_id' => 't', 'client_id' => 'c', 'client_secret' => 's'],
            'activities.calendars.public_event.mailbox' => 'hf@example.org',
            'activities.calendar_organizer' => 'organizer@example.org',
            'activities.calendars.course.mailbox' => 'training@example.org',
        ]);
        Http::preventStrayRequests();
    }

    private function activity(string $type, ?string $end = '2027-01-12'): Activity
    {
        return (new Activity)->forceFill([
            'activity_id' => 'abc',
            'activity_title_en' => 'Title',
            'activity_title_ar' => 'عنوان',
            'activity_type' => $type,
            'start_date' => '2027-01-10',
            'end_date' => $end,
            'venue' => 'Khan El Franj',
        ]);
    }

    private function fakeGraph(int $status = 201): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'x', 'expires_in' => 3600]),
            'graph.microsoft.com/*' => Http::response(['id' => 'e'], $status),
        ]);
    }

    public function test_public_event_goes_to_hf_calendar_as_all_day_event(): void
    {
        $this->fakeGraph();

        $this->assertNull((new ActivityCalendarService)->publish($this->activity('Public Event – فعالية عامة')));

        Http::assertSent(fn ($r) => str_contains(rawurldecode($r->url()), '/users/organizer@example.org/calendar/events')
            && $r['attendees'][0]['emailAddress']['address'] === 'hf@example.org'
            && $r['isAllDay'] === true
            && $r['start']['dateTime'] === '2027-01-10T00:00:00'
            && $r['end']['dateTime'] === '2027-01-13T00:00:00'
            && $r['location']['displayName'] === 'Khan El Franj');
    }

    public function test_course_goes_to_training_calendar(): void
    {
        $this->fakeGraph();

        $this->assertNull((new ActivityCalendarService)->publish($this->activity('Course – دورة', null)));

        Http::assertSent(fn ($r) => str_contains(rawurldecode($r->url()), '/users/organizer@example.org/calendar/events')
            && count($r['attendees']) === 1
            && $r['attendees'][0]['emailAddress']['address'] === 'training@example.org'
            && $r['end']['dateTime'] === '2027-01-11T00:00:00');
    }

    public function test_common_time_becomes_a_daily_series(): void
    {
        $this->fakeGraph();
        $activity = $this->activity('Course – دورة')->forceFill(['schedule_type' => 'datetime', 'start_time' => '09:00:00', 'end_time' => '13:00:00']);

        $this->assertNull((new ActivityCalendarService)->publish($activity));

        Http::assertSent(fn ($r) => str_contains($r->url(), '/calendar/events')
            && $r['isAllDay'] === false
            && $r['start']['dateTime'] === '2027-01-10T09:00:00'
            && $r['end']['dateTime'] === '2027-01-10T13:00:00'
            && $r['recurrence']['range']['endDate'] === '2027-01-12');
    }

    public function test_multi_day_activity_gets_one_event_per_day(): void
    {
        $this->fakeGraph();
        $activity = $this->activity('Course – دورة')->forceFill(['schedule_type' => 'multi_day', 'schedule_days' => [
            ['date' => '2027-01-10', 'start_time' => '09:00', 'end_time' => '12:00'],
            ['date' => '2027-01-12', 'start_time' => null, 'end_time' => null],
        ]]);

        $this->assertNull((new ActivityCalendarService)->publish($activity));

        $events = Http::recorded(fn ($r) => str_contains($r->url(), '/calendar/events'))->map(fn ($pair) => $pair[0]->data())->values();
        $this->assertSame(['Title (Day 1)', 'Title (Day 2)'], $events->pluck('subject')->all());
        $this->assertSame(['2027-01-10T09:00:00', '2027-01-12T00:00:00'], $events->pluck('start.dateTime')->all());
        $this->assertSame([false, true], $events->pluck('isAllDay')->all());
    }

    public function test_each_type_maps_to_the_right_calendar(): void
    {
        $service = new ActivityCalendarService;

        $this->assertSame('hf@example.org', $service->calendarFor('Public Event – فعالية عامة')['mailbox']);
        $this->assertSame('hf@example.org', $service->calendarFor('Engagement Event - فعالية تفاعلية')['mailbox']);
        $this->assertSame('training@example.org', $service->calendarFor('Course – دورة')['mailbox']);
    }

    public function test_other_types_are_not_published(): void
    {
        Http::fake();

        foreach (['Private Event – فعالية خاصة', 'Training Workshop – ورشة تدريبية', 'Public Campaign - حملة توعوية'] as $type) {
            $this->assertNull((new ActivityCalendarService)->publish($this->activity($type)));
        }

        Http::assertNothingSent();
    }

    public function test_failure_is_reported_not_thrown(): void
    {
        $this->fakeGraph(403);
        $this->assertSame('HF Calendar', (new ActivityCalendarService)->publish($this->activity('Public Event – فعالية عامة')));

        config(['activities.calendars.course.mailbox' => '']);
        $this->assertSame('HF Trainings & Courses calendar', (new ActivityCalendarService)->publish($this->activity('Course – دورة')));
    }
}
