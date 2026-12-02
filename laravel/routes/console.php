<?php

use App\Console\Commands\ProcessScheduledPosts;
use App\Console\Commands\YouTubeDailySync;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('posts:process-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('youtube:sync-daily')->dailyAt('03:00')->withoutOverlapping();