<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automated Security, Privacy & Patient Reminder Schedules
Schedule::command('maxcare:enforce-retention')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('maxcare:backup --retention=30')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('maxcare:backup-verify')->weeklyOn(0, '03:45')->withoutOverlapping();
Schedule::command('maxcare:send-reminders')->dailyAt('09:00')->withoutOverlapping();
