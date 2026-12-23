<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Runs by itself through the server's cron (installed by .github/workflows/main.yml)
Schedule::command('activities:send-data-reminders')
    ->dailyAt(config('activities.data_reminder.time'))
    ->timezone(config('activities.data_reminder.timezone'))
    ->withoutOverlapping();
