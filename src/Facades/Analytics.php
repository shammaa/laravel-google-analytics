<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Shammaa\LaravelGoogleAnalytics\Services\AnalyticsService today()
 * @method static \Shammaa\LaravelGoogleAnalytics\Services\AnalyticsService daily()
 * @method static \Shammaa\LaravelGoogleAnalytics\Services\AnalyticsService hourly()
 * @method static \Shammaa\LaravelGoogleAnalytics\Services\AnalyticsService monthly()
 * @method static \Shammaa\LaravelGoogleAnalytics\Services\AnalyticsService yearly()
 * @method static \Shammaa\LaravelGoogleAnalytics\Services\AnalyticsService realtime()
 * @method static mixed visitors(?string $period = null)
 * @method static mixed pageViews(?string $period = null)
 * @method static mixed sessions(?string $period = null)
 * @method static mixed bounceRate(?string $period = null)
 * @method static array topPages(int $limit = 10, ?string $period = null)
 * @method static int articleViews(string $pagePath, ?string $period = null)
 * @method static array getAllPagesViews(array $pagePaths = [], ?string $period = null)
 * @method static array topReferrers(int $limit = 10, ?string $period = null)
 * @method static array deviceTypes(?string $period = null)
 * @method static array topCountries(int $limit = 10, ?string $period = null)
 * @method static array topBrowsers(int $limit = 10, ?string $period = null)
 * @method static int activeUsers()
 * @method static array overview(?string $period = null)
 *
 * @see \Shammaa\LaravelGoogleAnalytics\Services\AnalyticsService
 */
class Analytics extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return \Shammaa\LaravelGoogleAnalytics\Services\AnalyticsService::class;
    }
}

