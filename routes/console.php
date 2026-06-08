<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Grant monthly leave credits to active staff on the first of each month.
Schedule::command('leave:accrue-credits')->monthlyOn(1, '00:30');
