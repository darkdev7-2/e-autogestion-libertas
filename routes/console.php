<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('reminders:check-expiries')
    ->dailyAt('00:15')
    ->timezone(config('libertas.timezone_display', 'Africa/Porto-Novo'));

Schedule::command('reminders:process')
    ->dailyAt('09:00')
    ->timezone(config('libertas.timezone_display', 'Africa/Porto-Novo'));

Schedule::command('payments:check-pending')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->timezone(config('libertas.timezone_display', 'Africa/Porto-Novo'));

Schedule::command('app:send-weekly-report')->weeklyOn(1, '08:00');
