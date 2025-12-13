<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Shammaa\LaravelGoogleAnalytics\Models\ArticleViewStat;
use Shammaa\LaravelGoogleAnalytics\Services\ArticleViewTracker;

trait HasArticleAnalytics
{
    /**
     * Get view statistics for this model.
     */
    public function viewStats(): MorphMany
    {
        return $this->morphMany(ArticleViewStat::class, 'viewable');
    }

    /**
     * Get total views count.
     */
    public function getTotalViewsAttribute(): int
    {
        return $this->getTotalViews();
    }

    /**
     * Get total views.
     */
    public function getTotalViews(): int
    {
        return app(ArticleViewTracker::class)->getTotalViews($this);
    }

    /**
     * Get views for a specific period.
     */
    public function getViews(?string $period = null): int
    {
        return app(ArticleViewTracker::class)->getViews($this, $period);
    }

    /**
     * Get views for today.
     */
    public function getViewsToday(): int
    {
        return $this->getViews('today');
    }

    /**
     * Get views for this month.
     */
    public function getViewsThisMonth(): int
    {
        return $this->getViews('thisMonth');
    }

    /**
     * Get views for last month.
     */
    public function getViewsLastMonth(): int
    {
        return $this->getViews('lastMonth');
    }

    /**
     * Get views for this year.
     */
    public function getViewsThisYear(): int
    {
        return $this->getViews('thisYear');
    }

    /**
     * Get view statistics for a date range.
     */
    public function getViewStatsForRange(string $start, string $end): \Illuminate\Support\Collection
    {
        return ArticleViewStat::forModel(get_class($this), $this->getKey())
            ->dateRange($start, $end)
            ->orderBy('date')
            ->get();
    }

    /**
     * Get top articles by views.
     */
    public static function topByViews(int $limit = 10, ?string $period = null): \Illuminate\Support\Collection
    {
        $query = ArticleViewStat::where('viewable_type', static::class);

        if ($period === 'today') {
            $query->forDate(now()->toDateString());
        } elseif ($period === 'thisMonth') {
            $query->thisMonth();
        } elseif ($period === 'lastMonth') {
            $query->lastMonth();
        } elseif ($period === 'thisYear') {
            $query->thisYear();
        }

        $topIds = $query->select('viewable_id')
            ->selectRaw('SUM(total_views) as total')
            ->groupBy('viewable_id')
            ->orderByDesc('total')
            ->limit($limit)
            ->pluck('viewable_id');

        return static::whereIn('id', $topIds)
            ->get()
            ->sortByDesc(function ($model) use ($period) {
                return $model->getViews($period);
            })
            ->values();
    }

    /**
     * Track a view for this model.
     */
    public function trackView(\Illuminate\Http\Request $request): bool
    {
        return app(ArticleViewTracker::class)->track($this, $request);
    }
}

