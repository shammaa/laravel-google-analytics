<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model for analytics_hourly_view
 */
class AnalyticsHourlySnapshot extends Model
{
    protected $table = 'analytics_hourly_view';
    
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'date' => 'date',
        'hour' => 'integer',
        'visitors' => 'integer',
        'page_views' => 'integer',
        'active_users' => 'integer',
    ];

    /**
     * Scope for today.
     */
    public function scopeToday(Builder $query): Builder
    {
        return $query->where('date', today());
    }

    /**
     * Scope for specific date.
     */
    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->where('date', $date);
    }

    /**
     * Get data grouped by hour.
     */
    public function scopeGroupedByHour(Builder $query): Builder
    {
        return $query->orderBy('hour');
    }

    /**
     * Create or update hourly snapshot (using base table).
     */
    public static function createOrUpdate(array $data): void
    {
        $periodKey = $data['date'] . '_' . str_pad((string)$data['hour'], 2, '0', STR_PAD_LEFT);
        
        AnalyticsSnapshot::updateOrCreate(
            [
                'type' => 'hourly',
                'period_key' => $periodKey,
            ],
            $data
        );
    }
}
