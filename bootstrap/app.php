<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'resolve.blog' => \App\Http\Middleware\ResolveBlog::class,
            'resolve.admin.blog' => \App\Http\Middleware\ResolveAdminBlog::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule): void {
        // Stats rollup — aggregate raw view events into daily stats
        $schedule->command('stats:rollup homenestguide')->hourly()
            ->withoutOverlapping()
            ->runInBackground();

        // Popular scores — rolling 30-day engagement calculation
        $schedule->command('stats:calculate homenestguide --type=popular')->hourly()
            ->withoutOverlapping()
            ->runInBackground();

        // Trending scores — recency-weighted engagement calculation
        $schedule->command('stats:calculate homenestguide --type=trending')->hourly()
            ->withoutOverlapping()
            ->runInBackground();

        // Daily email digest — dispatched jobs queue per subscriber
        $schedule->command('email:digest homenestguide --daily')
            ->dailyAt('08:00')
            ->withoutOverlapping();

        // Weekly email digest
        $schedule->command('email:digest homenestguide --weekly')
            ->weekly()->mondays()->at('09:00')
            ->withoutOverlapping();

        // AI: 7-day planner — generate editorial plan once per week
        $schedule->command('ai:plan homenestguide --days=7')
            ->weekly()->sundays()->at('06:00')
            ->withoutOverlapping();

        // Editorial Engine v2: pipeline (handles discover → research → draft → quality)
        $schedule->command('editorial:pipeline homenestguide --limit=3 --mode=draft')
            ->hourly()
            ->withoutOverlapping()
            ->runInBackground();

        // AI: schedule approved articles for publishing
        $schedule->command('ai:schedule homenestguide --days=1')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->runInBackground();
    })->create();
