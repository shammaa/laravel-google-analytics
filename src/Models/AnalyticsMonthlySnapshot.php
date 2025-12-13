<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model for analytics_monthly_view
 */
class AnalyticsMonthlySnapshot extends Model
{
    protected $table = 'analytics_monthly_view';
    
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'month_name' => 'string',
        'days_count' => 'integer',
        'visitors' => 'integer',
        'page_views' => 'integer',
        'sessions' => 'integer',
        'avg_daily_visitors' => 'decimal:2',
        'avg_daily_page_views' => 'decimal:2',
        'avg_bounce_rate' => 'decimal:2',
        'avg_session_duration' => 'integer',
        'best_day' => 'date',
        'best_day_visitors' => 'integer',
        'worst_day' => 'date',
        'worst_day_visitors' => 'integer',
        'new_users' => 'integer',
        'returning_users' => 'integer',
        'visitors_growth' => 'decimal:2',
        'page_views_growth' => 'decimal:2',
    ];

    /**
     * Scope for specific year.
     */
    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query->where('year', $year);
    }

    /**
     * Scope for specific month.
     */
    public function scopeForMonth(Builder $query, int $month): Builder
    {
        return $query->where('month', $month);
    }

    /**
     * Scope for this month.
     */
    public function scopeThisMonth(Builder $query): Builder
    {
        return $query->where('year', now()->year)
            ->where('month', now()->month);
    }

    /**
     * Scope for last month.
     */
    public function scopeLastMonth(Builder $query): Builder
    {
        $lastMonth = now()->subMonth();
        return $query->where('year', $lastMonth->year)
            ->where('month', $lastMonth->month);
    }

    /**
     * Scope for this year.
     */
    public function scopeThisYear(Builder $query): Builder
    {
        return $query->where('year', now()->year);
    }

    /**
     * Create or update monthly snapshot (using base table).
     */
    public static function createOrUpdate(array $data): void
    {
        $periodKey = $data['year'] . '_' . str_pad((string)$data['month'], 2, '0', STR_PAD_LEFT);
        
        AnalyticsSnapshot::updateOrCreate(
            [
                'type' => 'monthly',
                'period_key' => $periodKey,
            ],
            $data
        );
    }
}
