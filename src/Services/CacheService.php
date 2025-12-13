<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;

class CacheService
{
    protected CacheRepository $cache;
    protected array $ttl;

    public function __construct(CacheRepository $cache, array $ttl)
    {
        $this->cache = $cache;
        $this->ttl = $ttl;
    }

    /**
     * Get cache key.
     */
    protected function getKey(string $type, string $key): string
    {
        return "analytics:{$type}:{$key}";
    }

    /**
     * Get from cache or execute callback.
     */
    public function remember(string $type, string $key, callable $callback, ?int $ttl = null): mixed
    {
        if (!config('analytics.cache.enabled', true)) {
            return $callback();
        }

        $cacheKey = $this->getKey($type, $key);
        $ttl = $ttl ?? ($this->ttl[$type] ?? 3600);

        return $this->cache->remember($cacheKey, $ttl, $callback);
    }

    /**
     * Forget cache.
     */
    public function forget(string $type, string $key): bool
    {
        return $this->cache->forget($this->getKey($type, $key));
    }

    /**
     * Clear all analytics cache.
     */
    public function clear(): bool
    {
        return $this->cache->flush();
    }

    /**
     * Get TTL for type.
     */
    public function getTtl(string $type): int
    {
        return (int) ($this->ttl[$type] ?? 3600);
    }
}

