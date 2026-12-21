<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('finance:process-recurring')->dailyAt('00:05');
Schedule::command('telegram:send-reminders')->dailyAt('08:00');
Schedule::command('telegram:send-month-end-digest')->dailyAt('19:00');
