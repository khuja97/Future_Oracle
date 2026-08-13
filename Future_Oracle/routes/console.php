<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Наши фоновые задачи Future Oracle
Schedule::command('sync:balldontlie')->dailyAt('04:00');
Schedule::command('predictions:generate')->dailyAt('05:00');
Schedule::command('predictions:evaluate')->dailyAt('06:00');
Schedule::command('sync:odds')->hourly();
