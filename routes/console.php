<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule Daily Automated Database Backup with 30-Day Retention Pruning
Schedule::command('wcms:backup --prune-days=30')
    ->dailyAt('01:00')
    ->withoutOverlapping();
