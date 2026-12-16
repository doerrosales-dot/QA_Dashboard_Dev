<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('qa:dispatch-due-schedules')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->name('qa-dispatch-due-schedules');
