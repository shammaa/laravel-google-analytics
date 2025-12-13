<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Shammaa\LaravelGoogleAnalytics\LaravelGoogleAnalyticsServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->artisan('migrate', ['--database' => 'testbench'])->run();
    }

    protected function getPackageProviders($app): array
    {
        return [
            LaravelGoogleAnalyticsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testbench');
        $app['config']->set('database.connections.testbench', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('analytics.property_id', 'G-TEST123456');
        $app['config']->set('analytics.cache.enabled', false);
        $app['config']->set('analytics.storage.enabled', true);
    }
}

