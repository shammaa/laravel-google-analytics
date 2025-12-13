<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model for analytics_weekly_view
 */
class AnalyticsWeeklySnapshot extends Model
{
    protected $table = 'analytics_weekly_view';
    
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'week_start' => 'date',
        'week_end' => 'date',
        'year' => 'integer',
        'week_number' => 'integer',
        'visitors' => 'integer',
        'page_views' => 'integer',
        'sessions' => 'integer',
        'avg_bounce_rate' => 'decimal:2',
        'avg_session_duration' => 'integer',
        'new_users' => 'integer',
        'returning_users' => 'integer',
        'visitors_growth' => 'decimal:2',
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
     * Create or update weekly snapshot (using base table).
     */
    public static function createOrUpdate(array $data): void
    {
        $periodKey = $data['week_start'] . '_' . $data['week_end'];
        
        AnalyticsSnapshot::updateOrCreate(
            [
                'type' => 'weekly',
                'period_key' => $periodKey,
            ],
            $data
        );
    }
}
