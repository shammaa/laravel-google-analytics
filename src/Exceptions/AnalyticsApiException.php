<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Exceptions;

use RuntimeException;

class AnalyticsApiException extends RuntimeException
{
    public static function apiError(string $message, ?int $code = null): self
    {
        return new static("Google Analytics API Error: {$message}", $code ?? 0);
    }

    public static function timeout(int $timeout): self
    {
        return new static("Google Analytics API request timed out after {$timeout} seconds.");
    }

    public static function rateLimitExceeded(): self
    {
        return new static("Google Analytics API rate limit exceeded. Please try again later.");
    }
}

