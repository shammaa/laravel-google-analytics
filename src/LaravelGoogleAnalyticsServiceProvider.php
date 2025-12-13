<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Route;
use Shammaa\LaravelGoogleAnalytics\Services\AnalyticsService;
use Shammaa\LaravelGoogleAnalytics\Services\GoogleAnalyticsClient;
use Shammaa\LaravelGoogleAnalytics\Services\SnapshotService;
use Shammaa\LaravelGoogleAnalytics\Services\CacheService;
use Shammaa\LaravelGoogleAnalytics\Services\ArticleViewTracker;

class LaravelGoogleAnalyticsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/analytics.php',
            'analytics'
        );

        // Register Google Analytics Client
        $this->app->singleton(GoogleAnalyticsClient::class, function ($app) {
            return new GoogleAnalyticsClient(
                config('analytics.property_id'),
                config('analytics.credentials_path'),
                config('analytics.credentials_json')
            );
        });

        // Register Cache Service
        $this->app->singleton(CacheService::class, function ($app) {
            return new CacheService(
                $app['cache']->store(config('analytics.cache.store')),
                config('analytics.cache.ttl')
            );
        });

        // Register Snapshot Service
        $this->app->singleton(SnapshotService::class, function ($app) {
            return new SnapshotService(
                $app->make(GoogleAnalyticsClient::class),
                config('analytics.storage.connection')
            );
        });

        // Register Analytics Service (Main Service)
        $this->app->singleton(AnalyticsService::class, function ($app) {
            return new AnalyticsService(
                $app->make(GoogleAnalyticsClient::class),
                $app->make(CacheService::class),
                $app->make(SnapshotService::class)
            );
        });

        // Register Article View Tracker
        $this->app->singleton(ArticleViewTracker::class, function ($app) {
            return new ArticleViewTracker(
                config('analytics.article_tracking', [])
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/../config/analytics.php' => config_path('analytics.php'),
        ], 'analytics-config');

        // Publish migrations
        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'analytics-migrations');

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Shammaa\LaravelGoogleAnalytics\Console\Commands\SnapshotHourlyCommand::class,
                \Shammaa\LaravelGoogleAnalytics\Console\Commands\SnapshotDailyCommand::class,
                \Shammaa\LaravelGoogleAnalytics\Console\Commands\SnapshotWeeklyCommand::class,
                \Shammaa\LaravelGoogleAnalytics\Console\Commands\SnapshotMonthlyCommand::class,
                \Shammaa\LaravelGoogleAnalytics\Console\Commands\SnapshotYearlyCommand::class,
            ]);
        }

        // Register scheduled commands
        $this->registerScheduledCommands();

        // Register web routes
        $this->registerRoutes();
    }

    /**
     * Register scheduled snapshot commands.
     */
    protected function registerScheduledCommands(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        // Only register schedule if storage is enabled
        if (!config('analytics.storage.enabled', true)) {
            return;
        }

        $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);

        // Hourly snapshot
        if (config('analytics.snapshots.hourly.enabled', true)) {
            $schedule->command('analytics:snapshot hourly')
                ->hourly()
                ->withoutOverlapping()
                ->runInBackground()
                ->onOneServer();
        }

        // Daily snapshot
        if (config('analytics.snapshots.daily.enabled', true)) {
            $schedule->command('analytics:snapshot daily')
                ->dailyAt(config('analytics.snapshots.daily.time', '00:05'))
                ->withoutOverlapping()
                ->onOneServer();
        }

        // Weekly snapshot
        if (config('analytics.snapshots.weekly.enabled', true)) {
            $schedule->command('analytics:snapshot weekly')
                ->weeklyOn(
                    config('analytics.snapshots.weekly.day', 1),
                    config('analytics.snapshots.weekly.time', '00:10')
                )
                ->withoutOverlapping()
                ->onOneServer();
        }

        // Monthly snapshot
        if (config('analytics.snapshots.monthly.enabled', true)) {
            $schedule->command('analytics:snapshot monthly')
                ->monthlyOn(
                    config('analytics.snapshots.monthly.day', 1),
                    config('analytics.snapshots.monthly.time', '00:15')
                )
                ->withoutOverlapping()
                ->onOneServer();
        }

        // Yearly snapshot
        if (config('analytics.snapshots.yearly.enabled', true)) {
            $schedule->command('analytics:snapshot yearly')
                ->yearly()
                ->withoutOverlapping()
                ->onOneServer();
        }
    }

    /**
     * Register web routes for snapshot management.
     */
    protected function registerRoutes(): void
    {
        if (!config('analytics.routes.enabled', true)) {
            return;
        }

        $prefix = config('analytics.routes.prefix', 'admin/analytics');
        $middleware = config('analytics.routes.middleware', 'web,auth');
        $namePrefix = config('analytics.routes.name_prefix', 'analytics.');

        // Convert middleware string to array if needed
        if (is_string($middleware)) {
            $middleware = array_filter(array_map('trim', explode(',', $middleware)));
        }

        Route::middleware($middleware)
            ->prefix($prefix)
            ->name($namePrefix)
            ->group(function () {
                // Snapshot creation routes
                Route::post('/snapshot/hourly', [\Shammaa\LaravelGoogleAnalytics\Http\Controllers\AnalyticsSnapshotController::class, 'createHourly'])
                    ->name('snapshot.hourly');

                Route::post('/snapshot/daily', [\Shammaa\LaravelGoogleAnalytics\Http\Controllers\AnalyticsSnapshotController::class, 'createDaily'])
                    ->name('snapshot.daily');

                Route::post('/snapshot/weekly', [\Shammaa\LaravelGoogleAnalytics\Http\Controllers\AnalyticsSnapshotController::class, 'createWeekly'])
                    ->name('snapshot.weekly');

                Route::post('/snapshot/monthly', [\Shammaa\LaravelGoogleAnalytics\Http\Controllers\AnalyticsSnapshotController::class, 'createMonthly'])
                    ->name('snapshot.monthly');

                Route::post('/snapshot/yearly', [\Shammaa\LaravelGoogleAnalytics\Http\Controllers\AnalyticsSnapshotController::class, 'createYearly'])
                    ->name('snapshot.yearly');

                // Real-time update
                Route::post('/realtime/update', [\Shammaa\LaravelGoogleAnalytics\Http\Controllers\AnalyticsSnapshotController::class, 'updateRealtime'])
                    ->name('realtime.update');

                // Cache management
                Route::post('/cache/clear', [\Shammaa\LaravelGoogleAnalytics\Http\Controllers\AnalyticsSnapshotController::class, 'clearCache'])
                    ->name('cache.clear');
            });
    }
}

