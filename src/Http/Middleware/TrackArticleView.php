<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Shammaa\LaravelGoogleAnalytics\Services\ArticleViewTracker;

class TrackArticleView
{
    protected ArticleViewTracker $tracker;

    public function __construct(ArticleViewTracker $tracker)
    {
        $this->tracker = $tracker;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Only track GET requests
        if (!$request->isMethod('GET')) {
            return $response;
        }

        // Check if tracking is enabled
        if (!config('analytics.article_tracking.enabled', true)) {
            return $response;
        }

        // Get the model from route binding
        $model = $this->getModelFromRoute($request);

        if ($model && $this->shouldTrack($model)) {
            $this->tracker->track($model, $request);
        }

        return $response;
    }

    /**
     * Get model from route binding.
     */
    protected function getModelFromRoute(Request $request): ?\Illuminate\Database\Eloquent\Model
    {
        $route = $request->route();

        if (!$route) {
            return null;
        }

        // Try to get model from route parameters
        $parameters = $route->parameters();

        foreach ($parameters as $parameter) {
            if ($parameter instanceof \Illuminate\Database\Eloquent\Model) {
                // Check if model uses HasArticleAnalytics trait
                $traits = class_uses_recursive(get_class($parameter));
                if (in_array(\Shammaa\LaravelGoogleAnalytics\Traits\HasArticleAnalytics::class, $traits)) {
                    return $parameter;
                }
            }
        }

        return null;
    }

    /**
     * Check if model should be tracked.
     */
    protected function shouldTrack(\Illuminate\Database\Eloquent\Model $model): bool
    {
        // You can add custom logic here, e.g., check if article is published
        // For now, track all models that use the trait
        return true;
    }
}

