<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model for analytics_yearly_view
 */
class AnalyticsYearlySnapshot extends Model
{
    protected $table = 'analytics_yearly_view';
    
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'year' => 'integer',
        'total_visitors' => 'integer',
        'total_page_views' => 'integer',
        'total_sessions' => 'integer',
        'avg_monthly_visitors' => 'decimal:2',
        'avg_monthly_page_views' => 'decimal:2',
        'avg_bounce_rate' => 'decimal:2',
        'avg_session_duration' => 'integer',
        'best_month' => 'date',
        'best_month_visitors' => 'integer',
        'worst_month' => 'date',
        'worst_month_visitors' => 'integer',
        'total_new_users' => 'integer',
        'total_returning_users' => 'integer',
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
     * Scope for this year.
     */
    public function scopeThisYear(Builder $query): Builder
    {
        return $query->where('year', now()->year);
    }

    /**
     * Create or update yearly snapshot (using base table).
     */
    public static function createOrUpdate(array $data): void
    {
        AnalyticsSnapshot::updateOrCreate(
            [
                'type' => 'yearly',
                'period_key' => (string) $data['year'],
            ],
            $data
        );
    }
}
