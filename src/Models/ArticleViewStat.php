<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Builder;

class ArticleViewStat extends Model
{
    protected $table = 'article_view_stats';

    protected $fillable = [
        'viewable_type',
        'viewable_id',
        'date',
        'total_views',
        'mobile_views',
        'desktop_views',
        'tablet_views',
        'bot_views',
        'country_breakdown',
        'referer_breakdown',
    ];

    protected $casts = [
        'date' => 'date',
        'total_views' => 'integer',
        'mobile_views' => 'integer',
        'desktop_views' => 'integer',
        'tablet_views' => 'integer',
        'bot_views' => 'integer',
        'country_breakdown' => 'array',
        'referer_breakdown' => 'array',
    ];

    /**
     * Get the parent viewable model.
     */
    public function viewable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope for specific date.
     */
    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('date', $date);
    }

    /**
     * Scope for date range.
     */
    public function scopeDateRange(Builder $query, string $start, string $end): Builder
    {
        return $query->whereBetween('date', [$start, $end]);
    }

    /**
     * Scope for specific model.
     */
    public function scopeForModel(Builder $query, string $type, int $id): Builder
    {
        return $query->where('viewable_type', $type)
            ->where('viewable_id', $id);
    }

    /**
     * Scope for this month.
     */
    public function scopeThisMonth(Builder $query): Builder
    {
        return $query->whereYear('date', now()->year)
            ->whereMonth('date', now()->month);
    }

    /**
     * Scope for last month.
     */
    public function scopeLastMonth(Builder $query): Builder
    {
        $lastMonth = now()->subMonth();
        return $query->whereYear('date', $lastMonth->year)
            ->whereMonth('date', $lastMonth->month);
    }

    /**
     * Scope for this year.
     */
    public function scopeThisYear(Builder $query): Builder
    {
        return $query->whereYear('date', now()->year);
    }
}

