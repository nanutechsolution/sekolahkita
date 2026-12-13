<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto SPP invoices on the 1st of each month; daily overdue/subscription sweep.
Schedule::command('invoices:generate')->monthlyOn(1, '06:00');
Schedule::command('sekolahkita:sweep')->dailyAt('00:30');
Schedule::command('backup:encrypted')->dailyAt('02:00');
Schedule::command('reminders:send-due')->weeklyOn(1, '08:00');
Schedule::command('audit:prune')->monthly();
