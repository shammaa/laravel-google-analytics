<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model for analytics_daily_view
 */
class AnalyticsDailySnapshot extends Model
{
    protected $table = 'analytics_daily_view';
    
    // View is read-only, prevent inserts/updates
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'date' => 'date',
        'visitors' => 'integer',
        'page_views' => 'integer',
        'sessions' => 'integer',
        'bounce_rate' => 'decimal:2',
        'avg_session_duration' => 'integer',
        'new_users' => 'integer',
        'returning_users' => 'integer',
        'engaged_sessions' => 'integer',
        'device_breakdown' => 'array',
        'country_breakdown' => 'array',
        'browser_breakdown' => 'array',
    ];

    /**
     * Scope for date range.
     */
    public function scopeDateRange(Builder $query, string $start, string $end): Builder
    {
        return $query->whereBetween('date', [$start, $end]);
    }

    /**
     * Scope for specific date.
     */
    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->where('date', $date);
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
        return $query->whereYear('date', now()->subMonth()->year)
            ->whereMonth('date', now()->subMonth()->month);
    }

    /**
     * Scope for this year.
     */
    public function scopeThisYear(Builder $query): Builder
    {
        return $query->whereYear('date', now()->year);
    }

    /**
     * Scope for last N days.
     */
    public function scopeLastDays(Builder $query, int $days): Builder
    {
        return $query->where('date', '>=', now()->subDays($days)->format('Y-m-d'));
    }

    /**
     * Create or update daily snapshot (using base table).
     */
    public static function createOrUpdate(array $data): void
    {
        AnalyticsSnapshot::updateOrCreate(
            [
                'type' => 'daily',
                'period_key' => $data['date'],
            ],
            $data
        );
    }
}
