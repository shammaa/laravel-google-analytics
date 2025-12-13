<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model for analytics_realtime_view
 */
class AnalyticsRealtime extends Model
{
    protected $table = 'analytics_realtime_view';
    
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'active_users' => 'integer',
        'current_page_views' => 'integer',
        'top_pages' => 'array',
        'active_users_by_country' => 'array',
        'active_users_by_device' => 'array',
        'last_updated_at' => 'datetime',
    ];

    /**
     * Get the latest real-time data.
     */
    public static function latest(): ?self
    {
        return static::orderByDesc('last_updated_at')->first();
    }

    /**
     * Update real-time snapshot (using base table).
     */
    public static function updateSnapshot(array $data): void
    {
        AnalyticsSnapshot::updateOrCreate(
            [
                'type' => 'realtime',
                'period_key' => 'latest',
            ],
            $data
        );
    }
}
