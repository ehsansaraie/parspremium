<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sazito:sync-products')->cron('0 */3 * * *');

Schedule::command('sazito:sync-orders')->everyThreeMinutes();

Schedule::command('orders:process')->everyFiveMinutes();
Schedule::command('todoist:sync-projects')->dailyAt('00:05');
Schedule::command('todoist:sync-operators')->dailyAt('00:10');
