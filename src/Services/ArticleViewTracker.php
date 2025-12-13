<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Jenssegers\Agent\Agent;
use Shammaa\LaravelGoogleAnalytics\Models\ArticleViewStat;

class ArticleViewTracker
{
    protected array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Track a view for an article/model.
     */
    public function track(Model $model, Request $request): bool
    {
        try {
            // Check if tracking is enabled
            if (!config('analytics.article_tracking.enabled', true)) {
                return false;
            }

            // Get session ID
            $sessionId = $this->getSessionId($request);

            // Prevent duplicates: Check if this session already viewed today
            // We use a simple cache key to track sessions (lightweight approach)
            if (config('analytics.article_tracking.prevent_duplicates', true)) {
                $cacheKey = "article_view:{$model->getKey()}:{$sessionId}:" . now()->toDateString();
                
                if (cache()->has($cacheKey)) {
                    return false; // Already viewed today by this session
                }
                
                // Set cache for 24 hours (until end of day)
                cache()->put($cacheKey, true, now()->endOfDay());
            }

            // Detect bot
            $agent = new Agent();
            $agent->setUserAgent($request->userAgent());
            $isBot = $agent->isRobot();

            // Skip bots if configured
            if ($isBot && !config('analytics.article_tracking.track_bots', false)) {
                return false;
            }

            // Get device type
            $deviceType = $this->getDeviceType($agent);

            // Get country (if available)
            $country = $this->getCountry($request);

            // Get referer
            $referer = $request->header('referer');

            // Update daily stats directly (lightweight - only aggregated data, single row per article per day)
            $this->updateDailyStats($model, $deviceType, $isBot, $referer, $country);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to track article view', [
                'model' => get_class($model),
                'id' => $model->getKey(),
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Update daily aggregated stats (lightweight - only aggregated data).
     */
    protected function updateDailyStats(
        Model $model,
        ?string $deviceType,
        bool $isBot,
        ?string $referer,
        ?string $country
    ): void {
        $date = now()->toDateString();

        // Use raw query for maximum performance (single query, atomic increment)
        DB::transaction(function () use ($model, $date, $deviceType, $isBot, $referer, $country) {
            // Get or create stat record
            $stat = ArticleViewStat::firstOrNew([
                'viewable_type' => get_class($model),
                'viewable_id' => $model->getKey(),
                'date' => $date,
            ], [
                'total_views' => 0,
                'mobile_views' => 0,
                'desktop_views' => 0,
                'tablet_views' => 0,
                'bot_views' => 0,
            ]);

            // Increment total views
            $stat->increment('total_views');

            if ($isBot) {
                $stat->increment('bot_views');
            }

            // Device breakdown
            if ($deviceType && !$isBot) {
                switch ($deviceType) {
                    case 'mobile':
                        $stat->increment('mobile_views');
                        break;
                    case 'desktop':
                        $stat->increment('desktop_views');
                        break;
                    case 'tablet':
                        $stat->increment('tablet_views');
                        break;
                }
            }

            // Country breakdown (lightweight - only if country available)
            if ($country && !$isBot) {
                $countryBreakdown = $stat->country_breakdown ?? [];
                $countryBreakdown[$country] = ($countryBreakdown[$country] ?? 0) + 1;
                $stat->country_breakdown = $countryBreakdown;
            }

            // Referer breakdown (lightweight)
            if ($referer && !$isBot) {
                $refererDomain = parse_url($referer, PHP_URL_HOST);
                if ($refererDomain) {
                    $refererBreakdown = $stat->referer_breakdown ?? [];
                    $refererBreakdown[$refererDomain] = ($refererBreakdown[$refererDomain] ?? 0) + 1;
                    $stat->referer_breakdown = $refererBreakdown;
                }
            }

            $stat->save();
        });
    }

    /**
     * Get session ID from request.
     */
    protected function getSessionId(Request $request): string
    {
        // Try to get from session
        if ($request->hasSession()) {
            return $request->session()->getId();
        }

        // Fallback to IP + User Agent hash
        return md5($request->ip() . $request->userAgent());
    }

    /**
     * Get device type from agent.
     */
    protected function getDeviceType(Agent $agent): ?string
    {
        if ($agent->isMobile()) {
            return 'mobile';
        } elseif ($agent->isTablet()) {
            return 'tablet';
        } else {
            return 'desktop';
        }
    }

    /**
     * Get country from request (if available via GeoIP or similar).
     */
    protected function getCountry(Request $request): ?string
    {
        // You can integrate with GeoIP services here
        // For now, return null
        return null;
    }

    /**
     * Get total views for a model.
     */
    public function getTotalViews(Model $model): int
    {
        return ArticleViewStat::forModel(get_class($model), $model->getKey())
            ->sum('total_views');
    }

    /**
     * Get views for a specific period.
     */
    public function getViews(Model $model, ?string $period = null): int
    {
        $query = ArticleViewStat::forModel(get_class($model), $model->getKey());

        if ($period === 'today') {
            $query->forDate(now()->toDateString());
        } elseif ($period === 'thisMonth') {
            $query->thisMonth();
        } elseif ($period === 'lastMonth') {
            $query->lastMonth();
        } elseif ($period === 'thisYear') {
            $query->thisYear();
        }

        return (int) $query->sum('total_views');
    }

}

