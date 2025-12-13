<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Exceptions;

use RuntimeException;

class InvalidCredentialsException extends RuntimeException
{
    public static function notFound(): self
    {
        return new static('Google Analytics credentials not found. Please provide credentials_path or credentials_json in config.');
    }

    public static function invalidFormat(): self
    {
        return new static('Invalid Google Analytics credentials format. Please check your credentials file.');
    }
}

