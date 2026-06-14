<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ──────────────────────────────────────────
// Phase 2: Scheduled Tasks
// ──────────────────────────────────────────

// Stats: roll up view events every hour
Schedule::command('stats:rollup homenestguide')->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// Popular scores: recalculate every 6 hours
Schedule::command('stats:calculate homenestguide --type=popular')->everySixHours()
    ->withoutOverlapping()
    ->runInBackground();

// Trending scores: recalculate every hour (needs freshness)
Schedule::command('stats:calculate homenestguide --type=trending')->hourly()
    ->withoutOverlapping()
    ->runInBackground();

// Daily email digest: 9 AM in blog's timezone
Schedule::command('email:digest homenestguide --daily')
    ->dailyAt('09:00')
    ->withoutOverlapping();

// Weekly email digest: Monday 9 AM
Schedule::command('email:digest homenestguide --weekly')
    ->weeklyOn(1, '9:00')
    ->withoutOverlapping();
