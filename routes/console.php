<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reminders are derived from module data; this scheduled command pushes only new ones.
Schedule::command('reminders:dispatch')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
