<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class AnalyticsSnapshot extends Model
{
    protected $table = 'analytics_snapshots';

    protected $fillable = [
        'type',
        'period_start',
        'period_end',
        'period_key',
        'visitors',
        'page_views',
        'sessions',
        'active_users',
        'bounce_rate',
        'avg_session_duration',
        'new_users',
        'returning_users',
        'engaged_sessions',
        'avg_daily_visitors',
        'avg_daily_page_views',
        'avg_monthly_visitors',
        'avg_monthly_page_views',
        'visitors_growth',
        'page_views_growth',
        'year',
        'month',
        'month_name',
        'week_number',
        'hour',
        'days_count',
        'best_period',
        'best_period_value',
        'worst_period',
        'worst_period_value',
        'page_path',
        'page_title',
        'unique_visitors',
        'avg_time_on_page',
        'entrances',
        'exits',
        'device_breakdown',
        'country_breakdown',
        'browser_breakdown',
        'top_pages',
        'active_users_by_country',
        'active_users_by_device',
        'metrics_data',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'visitors' => 'integer',
        'page_views' => 'integer',
        'sessions' => 'integer',
        'active_users' => 'integer',
        'bounce_rate' => 'decimal:2',
        'avg_session_duration' => 'integer',
        'new_users' => 'integer',
        'returning_users' => 'integer',
        'engaged_sessions' => 'integer',
        'avg_daily_visitors' => 'decimal:2',
        'avg_daily_page_views' => 'decimal:2',
        'avg_monthly_visitors' => 'decimal:2',
        'avg_monthly_page_views' => 'decimal:2',
        'visitors_growth' => 'decimal:2',
        'page_views_growth' => 'decimal:2',
        'year' => 'integer',
        'month' => 'integer',
        'week_number' => 'integer',
        'hour' => 'integer',
        'days_count' => 'integer',
        'best_period' => 'date',
        'best_period_value' => 'integer',
        'worst_period' => 'date',
        'worst_period_value' => 'integer',
        'unique_visitors' => 'integer',
        'avg_time_on_page' => 'integer',
        'entrances' => 'integer',
        'exits' => 'integer',
        'device_breakdown' => 'array',
        'country_breakdown' => 'array',
        'browser_breakdown' => 'array',
        'top_pages' => 'array',
        'active_users_by_country' => 'array',
        'active_users_by_device' => 'array',
        'metrics_data' => 'array',
    ];

    /**
     * Scope for type.
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for daily.
     */
    public function scopeDaily(Builder $query): Builder
    {
        return $query->where('type', 'daily');
    }

    /**
     * Scope for hourly.
     */
    public function scopeHourly(Builder $query): Builder
    {
        return $query->where('type', 'hourly');
    }

    /**
     * Scope for weekly.
     */
    public function scopeWeekly(Builder $query): Builder
    {
        return $query->where('type', 'weekly');
    }

    /**
     * Scope for monthly.
     */
    public function scopeMonthly(Builder $query): Builder
    {
        return $query->where('type', 'monthly');
    }

    /**
     * Scope for yearly.
     */
    public function scopeYearly(Builder $query): Builder
    {
        return $query->where('type', 'yearly');
    }

    /**
     * Scope for top pages.
     */
    public function scopeTopPages(Builder $query): Builder
    {
        return $query->where('type', 'top_page');
    }

    /**
     * Scope for realtime.
     */
    public function scopeRealtime(Builder $query): Builder
    {
        return $query->where('type', 'realtime');
    }

    /**
     * Scope for date range.
     */
    public function scopeDateRange(Builder $query, string $start, string $end): Builder
    {
        return $query->whereBetween('period_start', [$start, $end]);
    }

    /**
     * Scope for specific date.
     */
    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->where('period_start', $date);
    }

    /**
     * Scope for this month.
     */
    public function scopeThisMonth(Builder $query): Builder
    {
        return $query->whereYear('period_start', now()->year)
            ->whereMonth('period_start', now()->month);
    }

    /**
     * Scope for last month.
     */
    public function scopeLastMonth(Builder $query): Builder
    {
        return $query->whereYear('period_start', now()->subMonth()->year)
            ->whereMonth('period_start', now()->subMonth()->month);
    }

    /**
     * Scope for this year.
     */
    public function scopeThisYear(Builder $query): Builder
    {
        return $query->where('year', now()->year);
    }

    /**
     * Scope for last N days.
     */
    public function scopeLastDays(Builder $query, int $days): Builder
    {
        return $query->where('period_start', '>=', now()->subDays($days)->format('Y-m-d'));
    }
}

