<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model for analytics_top_pages_view
 */
class AnalyticsTopPage extends Model
{
    protected $table = 'analytics_top_pages_view';
    
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'date' => 'date',
        'page_path' => 'string',
        'page_title' => 'string',
        'page_views' => 'integer',
        'unique_visitors' => 'integer',
        'avg_time_on_page' => 'integer',
        'bounce_rate' => 'decimal:2',
        'entrances' => 'integer',
        'exits' => 'integer',
    ];

    /**
     * Scope for specific date.
     */
    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->where('date', $date);
    }

    /**
     * Scope for date range.
     */
    public function scopeDateRange(Builder $query, string $start, string $end): Builder
    {
        return $query->whereBetween('date', [$start, $end]);
    }

    /**
     * Scope for top pages (ordered by page views).
     */
    public function scopeTop(Builder $query, int $limit = 10): Builder
    {
        return $query->orderByDesc('page_views')->limit($limit);
    }

    /**
     * Create or update top page (using base table).
     */
    public static function createOrUpdate(array $data): void
    {
        $periodKey = $data['date'] . '_' . md5($data['page_path']);
        
        AnalyticsSnapshot::updateOrCreate(
            [
                'type' => 'top_page',
                'period_key' => $periodKey,
            ],
            $data
        );
    }
}
