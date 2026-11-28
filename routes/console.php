<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console commands
|--------------------------------------------------------------------------
*/
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
| Only ONE cron line is needed on the server:
| 
*/

// 1. Queue worker: processes waiting SMS jobs (the "database" connection).
//    Starts every minute, empties the queue, then exits before the next tick.
Schedule::command('queue:work database --sleep=2 --max-time=55')
    ->everyMinute()
    ->between('07:00', '23:00')
    ->timezone('Africa/Nairobi')
    ->withoutOverlapping(5)
    ->runInBackground();
// 2. Month-end farmer payouts (M-Pesa B2C).
Schedule::command('payouts:disburse')
    ->lastDayOfMonth('09:00')
    ->timezone('Africa/Nairobi')
    ->withoutOverlapping()
    ->runInBackground();


    Schedule::command('backup:email')
    ->weeklyOn(0, '03:00')          // 0 = Sunday
    ->timezone('Africa/Nairobi')
    ->withoutOverlapping();

    Schedule::command('sms:daily-report')
    ->dailyAt('23:30')
    ->timezone('Africa/Nairobi');