<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Always-notify emails
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of email addresses that get notified every time a
    | new activity is created, regardless of which focal points were
    | selected on the form. Set via ACTIVITY_ALWAYS_NOTIFY_EMAILS in .env.
    |
    */

    'always_notify_emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ACTIVITY_ALWAYS_NOTIFY_EMAILS', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Detailed operational support recipients
    |--------------------------------------------------------------------------
    |
    | Ticking any option in a group (config/support_options.php) emails that
    | group's recipients. The options under 'support_special_emails' also email
    | their own dedicated recipient(s). Comma-separated, set in .env.
    |
    */

    'support_group_emails' => [
        'dmesc' => env('SUPPORT_EMAIL_DMESC', ''),
        'logproc' => env('SUPPORT_EMAIL_LOGPROC', ''),
        'comms' => env('SUPPORT_EMAIL_COMMS', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | President involved recipients
    |--------------------------------------------------------------------------
    |
    | Emailed when "President Involved" is ticked on an activity.
    | Comma-separated, set in .env.
    |
    */

    'president_involved_emails' => env('PRESIDENT_INVOLVED_EMAILS', ''),

    /*
    |--------------------------------------------------------------------------
    | Venue recipients
    |--------------------------------------------------------------------------
    |
    | When an activity's venue contains the 'match' text, the matching
    | recipient(s) are emailed (first match wins). Comma-separated, set in .env.
    | Venues not listed here send no email.
    |
    */

    'venue_emails' => [
        ['match' => 'HF Beirut Office', 'emails' => env('VENUE_EMAIL_BEIRUT_OFFICE', '')],
        ['match' => 'National State Academy', 'emails' => env('VENUE_EMAIL_NATIONAL_STATE_ACADEMY', '')],
        ['match' => 'Khan El Franj', 'emails' => env('VENUE_EMAIL_KHAN_EL_FRANJ', '')],
        ['match' => 'Outreach & Leadership', 'emails' => env('VENUE_EMAIL_OUTREACH_LEADERSHIP', '')],
        ['match' => 'Taamir Ein El Hilweh', 'emails' => env('VENUE_EMAIL_TAAMIR_EIN_EL_HILWEH', '')],
        ['match' => 'Vocational & Technical Training Center', 'emails' => env('VENUE_EMAIL_VOCATIONAL_TRAINING', '')],
        ['match' => 'Cisco Academy', 'emails' => env('VENUE_EMAIL_CISCO_ACADEMY', '')],
        ['match' => 'Hariri Social & Medical Center', 'emails' => env('VENUE_EMAIL_SOCIAL_MEDICAL_CENTER', '')],
    ],

    'support_special_emails' => [
        'logproc__live_streaming' => env('SUPPORT_EMAIL_TECHNICAL', ''),
        'logproc__hardware_needed' => env('SUPPORT_EMAIL_TECHNICAL', ''),
        'logproc__wifi_access' => env('SUPPORT_EMAIL_TECHNICAL', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification sender (focal point reminder emails)
    |--------------------------------------------------------------------------
    |
    | Read from the server's .env. Online this is the Microsoft Graph sender
    | (Azure app "HF Activity Notifications"), which may ONLY send as
    | no-reply@hariri-foundation.org. Each key falls back to the standard
    | MAIL_* value, so nothing extra is needed if those are already set.
    |
    |   NOTIFICATION_MAILER        e.g. microsoft-graph   (falls back to MAIL_MAILER)
    |   NOTIFICATION_FROM_ADDRESS  e.g. no-reply@hariri-foundation.org (falls back to MAIL_FROM_ADDRESS)
    |   NOTIFICATION_FROM_NAME     display name            (falls back to MAIL_FROM_NAME)
    |   FOCAL_POINT_REMINDER_CC    comma-separated, pre-filled in the CC box
    |
    */

    'notifications' => [
        'mailer'       => env('NOTIFICATION_MAILER', env('MAIL_MAILER', 'log')),
        'from_address' => env('NOTIFICATION_FROM_ADDRESS', env('MAIL_FROM_ADDRESS')),
        'from_name'    => env('NOTIFICATION_FROM_NAME', env('MAIL_FROM_NAME', env('APP_NAME'))),
        'reminder_cc'  => env('FOCAL_POINT_REMINDER_CC', ''),
        // Page opened by the "Enter participant data" button in the data reminder email
        'data_entry_url' => env('DATA_ENTRY_URL', 'https://nova.hariri-foundation.com/activity-users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Daily data reminder (activities:send-data-reminders)
    |--------------------------------------------------------------------------
    |
    | Only activities that ended on or after start_date are reminded, so old
    | activities don't flood the focal points.
    |
    */

    'data_reminder' => [
        'start_date' => env('DATA_REMINDER_START_DATE', '2026-12-23'),
        'time'       => '09:00',
        'timezone'   => 'Asia/Beirut',
    ],

    /*
    |--------------------------------------------------------------------------
    | Outlook calendars
    |--------------------------------------------------------------------------
    |
    | A newly created activity of a listed type (English part of the label) is
    | added to the matching calendar through Microsoft Graph (MSGRAPH_* app).
    | The calendars belong to Microsoft 365 groups, which an app can't write to,
    | so the event is created in the organizer mailbox and the group is invited.
    | The app needs Calendars.ReadWrite on the organizer mailbox only.
    |
    */

    'calendar_organizer' => env('HF_CALENDAR_ORGANIZER', 'no-reply@hariri-foundation.org'),

    // Azure app that creates the events; each empty value falls back to the email app (MSGRAPH_*)
    'calendar_app' => [
        'tenant_id' => env('HF_CALENDAR_TENANT_ID') ?: env('MSGRAPH_TENANT_ID'),
        'client_id' => env('HF_CALENDAR_CLIENT_ID') ?: env('MSGRAPH_CLIENT_ID'),
        'client_secret' => env('HF_CALENDAR_CLIENT_SECRET') ?: env('MSGRAPH_CLIENT_SECRET'),
    ],

    'calendars' => [
        'public_event' => [
            'activity_types' => ['Public Event', 'Engagement Event'],
            'label' => 'HF Calendar',
            'mailbox' => env('HF_CALENDAR_MAILBOX', 'haririfoundationcalendar@hariri-foundation.org'),
        ],
        'course' => [
            'activity_types' => ['Course'],
            'label' => 'HF Trainings & Courses calendar',
            'mailbox' => env('HF_TRAINING_CALENDAR_MAILBOX', 'hftrainingscourses@hariri-foundation.org'),
        ],
    ],

    // Windows time zone name for Beirut
    'calendar_timezone' => 'Middle East Standard Time',

];
