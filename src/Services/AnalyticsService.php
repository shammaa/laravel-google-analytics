<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsDailySnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsHourlySnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsMonthlySnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsYearlySnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsTopPage;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsRealtime;

class AnalyticsService
{
    protected GoogleAnalyticsClient $client;
    protected CacheService $cache;
    protected SnapshotService $snapshotService;
    protected ?string $period = null;
    protected ?string $source = null; // 'daily', 'hourly', 'monthly', 'yearly'

    public function __construct(
        GoogleAnalyticsClient $client,
        CacheService $cache,
        SnapshotService $snapshotService
    ) {
        $this->client = $client;
        $this->cache = $cache;
        $this->snapshotService = $snapshotService;
    }

    /**
     * Set period context (today, daily, hourly, monthly, yearly).
     */
    public function today(): self
    {
        $this->period = 'today';
        $this->source = 'hourly';
        return $this;
    }

    /**
     * Set daily context.
     */
    public function daily(): self
    {
        $this->period = null;
        $this->source = 'daily';
        return $this;
    }

    /**
     * Set hourly context.
     */
    public function hourly(): self
    {
        $this->period = null;
        $this->source = 'hourly';
        return $this;
    }

    /**
     * Set monthly context.
     */
    public function monthly(): self
    {
        $this->period = null;
        $this->source = 'monthly';
        return $this;
    }

    /**
     * Set yearly context.
     */
    public function yearly(): self
    {
        $this->period = null;
        $this->source = 'yearly';
        return $this;
    }

    /**
     * Set real-time context.
     */
    public function realtime(): self
    {
        $this->period = 'realtime';
        $this->source = 'realtime';
        return $this;
    }

    /**
     * Get visitors count.
     */
    public function visitors(?string $period = null): int
    {
        $period = $period ?? $this->period;

        if ($this->source === 'daily') {
            return $this->getVisitorsFromDaily($period);
        } elseif ($this->source === 'hourly') {
            return $this->getVisitorsFromHourly($period);
        } elseif ($this->source === 'monthly') {
            return $this->getVisitorsFromMonthly($period);
        } elseif ($this->source === 'yearly') {
            return $this->getVisitorsFromYearly($period);
        } elseif ($this->source === 'realtime') {
            return $this->getActiveUsers();
        }

        return 0;
    }

    /**
     * Get page views count.
     */
    public function pageViews(?string $period = null): int
    {
        $period = $period ?? $this->period;

        if ($this->source === 'daily') {
            return $this->getPageViewsFromDaily($period);
        } elseif ($this->source === 'hourly') {
            return $this->getPageViewsFromHourly($period);
        } elseif ($this->source === 'monthly') {
            return $this->getPageViewsFromMonthly($period);
        } elseif ($this->source === 'yearly') {
            return $this->getPageViewsFromYearly($period);
        }

        return 0;
    }

    /**
     * Get sessions count.
     */
    public function sessions(?string $period = null): int
    {
        $period = $period ?? $this->period;

        if ($this->source === 'daily') {
            return $this->getSessionsFromDaily($period);
        } elseif ($this->source === 'monthly') {
            return $this->getSessionsFromMonthly($period);
        } elseif ($this->source === 'yearly') {
            return $this->getSessionsFromYearly($period);
        }

        return 0;
    }

    /**
     * Get bounce rate.
     */
    public function bounceRate(?string $period = null): float
    {
        $period = $period ?? $this->period;

        if ($this->source === 'daily') {
            return $this->getBounceRateFromDaily($period);
        } elseif ($this->source === 'monthly') {
            return $this->getBounceRateFromMonthly($period);
        }

        return 0.0;
    }

    /**
     * Get active users (real-time).
     */
    public function activeUsers(): int
    {
        if (!config('analytics.realtime.enabled', true)) {
            return 0;
        }

        return $this->cache->remember('realtime', 'active_users', function () {
            try {
                // Try to fetch fresh data first
                if (config('analytics.realtime.timeout', 2) > 0) {
                    $realtimeData = $this->snapshotService->fetchRealtimeData();
                    if (isset($realtimeData['active_users']) && $realtimeData['active_users'] > 0) {
                        // Update snapshot in background (don't wait)
                        $this->snapshotService->updateRealtimeSnapshot($realtimeData);
                        return $realtimeData['active_users'];
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Failed to fetch real-time data, using cached value', [
                    'error' => $e->getMessage(),
                ]);
            }

            // Fallback to cached database value
            $realtime = AnalyticsRealtime::latest();
            return $realtime ? $realtime->active_users : 0;
        }, $this->cache->getTtl('realtime'));
    }

    /**
     * Get top pages.
     */
    public function topPages(int $limit = 10, ?string $period = null): array
    {
        $period = $period ?? $this->period;

        return $this->cache->remember('pages', "top_{$limit}_{$period}", function () use ($limit, $period) {
            $query = AnalyticsTopPage::query();

            if ($period === 'today') {
                $query->forDate(today()->format('Y-m-d'));
            } elseif ($period === 'thisMonth') {
                $query->whereYear('date', now()->year)
                    ->whereMonth('date', now()->month);
            } elseif ($period === 'lastMonth') {
                $lastMonth = now()->subMonth();
                $query->whereYear('date', $lastMonth->year)
                    ->whereMonth('date', $lastMonth->month);
            } elseif ($period === 'thisYear') {
                $query->whereYear('date', now()->year);
            }

            return $query->top($limit)->get()->map(function ($page) {
                return [
                    'path' => $page->page_path,
                    'title' => $page->page_title,
                    'views' => $page->page_views,
                    'unique_visitors' => $page->unique_visitors,
                    'avg_time' => $page->avg_time_on_page,
                    'bounce_rate' => $page->bounce_rate,
                ];
            })->toArray();
        }, $this->cache->getTtl('historical'));
    }

    /**
     * Get overview (all metrics).
     */
    public function overview(?string $period = null): array
    {
        $period = $period ?? $this->period;

        return [
            'visitors' => $this->visitors($period),
            'page_views' => $this->pageViews($period),
            'sessions' => $this->sessions($period),
            'bounce_rate' => $this->bounceRate($period),
        ];
    }

    /**
     * Get visitors from daily snapshots.
     */
    protected function getVisitorsFromDaily(?string $period): int
    {
        return $this->cache->remember('daily', "visitors_{$period}", function () use ($period) {
            $query = AnalyticsDailySnapshot::query();

            if ($period === 'today') {
                $query->forDate(today()->format('Y-m-d'));
                return $query->first()?->visitors ?? 0;
            } elseif ($period === 'thisMonth') {
                return $query->thisMonth()->sum('visitors');
            } elseif ($period === 'lastMonth') {
                return $query->lastMonth()->sum('visitors');
            } elseif ($period === 'thisYear') {
                return $query->thisYear()->sum('visitors');
            }

            return 0;
        }, $this->cache->getTtl('daily'));
    }

    /**
     * Get page views from daily snapshots.
     */
    protected function getPageViewsFromDaily(?string $period): int
    {
        return $this->cache->remember('daily', "page_views_{$period}", function () use ($period) {
            $query = AnalyticsDailySnapshot::query();

            if ($period === 'today') {
                $query->forDate(today()->format('Y-m-d'));
                return $query->first()?->page_views ?? 0;
            } elseif ($period === 'thisMonth') {
                return $query->thisMonth()->sum('page_views');
            } elseif ($period === 'lastMonth') {
                return $query->lastMonth()->sum('page_views');
            } elseif ($period === 'thisYear') {
                return $query->thisYear()->sum('page_views');
            }

            return 0;
        }, $this->cache->getTtl('daily'));
    }

    /**
     * Get sessions from daily snapshots.
     */
    protected function getSessionsFromDaily(?string $period): int
    {
        return $this->cache->remember('daily', "sessions_{$period}", function () use ($period) {
            $query = AnalyticsDailySnapshot::query();

            if ($period === 'today') {
                $query->forDate(today()->format('Y-m-d'));
                return $query->first()?->sessions ?? 0;
            } elseif ($period === 'thisMonth') {
                return $query->thisMonth()->sum('sessions');
            } elseif ($period === 'lastMonth') {
                return $query->lastMonth()->sum('sessions');
            } elseif ($period === 'thisYear') {
                return $query->thisYear()->sum('sessions');
            }

            return 0;
        }, $this->cache->getTtl('daily'));
    }

    /**
     * Get bounce rate from daily snapshots.
     */
    protected function getBounceRateFromDaily(?string $period): float
    {
        return $this->cache->remember('daily', "bounce_rate_{$period}", function () use ($period) {
            $query = AnalyticsDailySnapshot::query();

            if ($period === 'today') {
                $query->forDate(today()->format('Y-m-d'));
                return (float) ($query->first()?->bounce_rate ?? 0);
            } elseif ($period === 'thisMonth') {
                return (float) round($query->thisMonth()->avg('bounce_rate'), 2);
            } elseif ($period === 'lastMonth') {
                return (float) round($query->lastMonth()->avg('bounce_rate'), 2);
            }

            return 0.0;
        }, $this->cache->getTtl('daily'));
    }

    /**
     * Get visitors from hourly snapshots.
     */
    protected function getVisitorsFromHourly(?string $period): int
    {
        if ($period === 'today') {
            return AnalyticsHourlySnapshot::where('date', today())
                ->sum('visitors');
        }

        return 0;
    }

    /**
     * Get page views from hourly snapshots.
     */
    protected function getPageViewsFromHourly(?string $period): int
    {
        if ($period === 'today') {
            return AnalyticsHourlySnapshot::where('date', today())
                ->sum('page_views');
        }

        return 0;
    }

    /**
     * Get visitors from monthly snapshots.
     */
    protected function getVisitorsFromMonthly(?string $period): int
    {
        if ($period === 'thisMonth') {
            $snapshot = AnalyticsMonthlySnapshot::thisMonth()->first();
            return $snapshot ? $snapshot->visitors : 0;
        } elseif ($period === 'lastMonth') {
            $snapshot = AnalyticsMonthlySnapshot::lastMonth()->first();
            return $snapshot ? $snapshot->visitors : 0;
        } elseif ($period === 'thisYear') {
            return AnalyticsMonthlySnapshot::thisYear()->sum('visitors');
        }

        return 0;
    }

    /**
     * Get page views from monthly snapshots.
     */
    protected function getPageViewsFromMonthly(?string $period): int
    {
        if ($period === 'thisMonth') {
            $snapshot = AnalyticsMonthlySnapshot::thisMonth()->first();
            return $snapshot ? $snapshot->page_views : 0;
        } elseif ($period === 'lastMonth') {
            $snapshot = AnalyticsMonthlySnapshot::lastMonth()->first();
            return $snapshot ? $snapshot->page_views : 0;
        } elseif ($period === 'thisYear') {
            return AnalyticsMonthlySnapshot::thisYear()->sum('page_views');
        }

        return 0;
    }

    /**
     * Get sessions from monthly snapshots.
     */
    protected function getSessionsFromMonthly(?string $period): int
    {
        if ($period === 'thisMonth') {
            $snapshot = AnalyticsMonthlySnapshot::thisMonth()->first();
            return $snapshot ? $snapshot->sessions : 0;
        } elseif ($period === 'lastMonth') {
            $snapshot = AnalyticsMonthlySnapshot::lastMonth()->first();
            return $snapshot ? $snapshot->sessions : 0;
        } elseif ($period === 'thisYear') {
            return AnalyticsMonthlySnapshot::thisYear()->sum('sessions');
        }

        return 0;
    }

    /**
     * Get bounce rate from monthly snapshots.
     */
    protected function getBounceRateFromMonthly(?string $period): float
    {
        if ($period === 'thisMonth') {
            $snapshot = AnalyticsMonthlySnapshot::thisMonth()->first();
            return (float) ($snapshot ? $snapshot->avg_bounce_rate : 0);
        } elseif ($period === 'lastMonth') {
            $snapshot = AnalyticsMonthlySnapshot::lastMonth()->first();
            return (float) ($snapshot ? $snapshot->avg_bounce_rate : 0);
        }

        return 0.0;
    }

    /**
     * Get visitors from yearly snapshots.
     */
    protected function getVisitorsFromYearly(?string $period): int
    {
        if ($period === 'thisYear') {
            $snapshot = AnalyticsYearlySnapshot::thisYear()->first();
            return $snapshot ? $snapshot->total_visitors : 0;
        }

        return 0;
    }

    /**
     * Get page views from yearly snapshots.
     */
    protected function getPageViewsFromYearly(?string $period): int
    {
        if ($period === 'thisYear') {
            $snapshot = AnalyticsYearlySnapshot::thisYear()->first();
            return $snapshot ? $snapshot->total_page_views : 0;
        }

        return 0;
    }

    /**
     * Get sessions from yearly snapshots.
     */
    protected function getSessionsFromYearly(?string $period): int
    {
        if ($period === 'thisYear') {
            $snapshot = AnalyticsYearlySnapshot::thisYear()->first();
            return $snapshot ? $snapshot->total_sessions : 0;
        }

        return 0;
    }

    /**
     * Get data for specific date range.
     */
    public function dateRange(string $start, string $end): Collection
    {
        return AnalyticsDailySnapshot::dateRange($start, $end)->get();
    }

    /**
     * Get last N days.
     */
    public function lastDays(int $days): Collection
    {
        return AnalyticsDailySnapshot::lastDays($days)->get();
    }

    /**
     * Compare two periods.
     */
    public function compare(string $period1, string $period2): array
    {
        $data1 = $this->overview($period1);
        $data2 = $this->overview($period2);

        return [
            'period1' => $data1,
            'period2' => $data2,
            'growth' => [
                'visitors' => $this->calculateGrowth($data1['visitors'], $data2['visitors']),
                'page_views' => $this->calculateGrowth($data1['page_views'], $data2['page_views']),
                'sessions' => $this->calculateGrowth($data1['sessions'], $data2['sessions']),
            ],
        ];
    }

    /**
     * Calculate growth percentage.
     */
    protected function calculateGrowth(float $current, float $previous): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }

    /**
     * Get article analytics service.
     */
    public function articles(): \Shammaa\LaravelGoogleAnalytics\Services\ArticleViewTracker
    {
        return app(\Shammaa\LaravelGoogleAnalytics\Services\ArticleViewTracker::class);
    }
}

