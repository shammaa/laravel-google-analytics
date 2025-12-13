<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Google Analytics Property ID
    |--------------------------------------------------------------------------
    |
    | Your Google Analytics 4 (GA4) Property ID.
    | Format: G-XXXXXXXXXX or numeric ID
    |
    */

    'property_id' => env('GOOGLE_ANALYTICS_PROPERTY_ID'),

    /*
    |--------------------------------------------------------------------------
    | Service Account Credentials
    |--------------------------------------------------------------------------
    |
    | Path to your Google Service Account JSON credentials file.
    | You can also use base64 encoded JSON string.
    |
    */

    'credentials_path' => env('GOOGLE_ANALYTICS_CREDENTIALS_PATH'),
    'credentials_json' => env('GOOGLE_ANALYTICS_CREDENTIALS_JSON'),

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Cache settings for analytics data to improve performance.
    |
    */

    'cache' => [
        'enabled' => env('ANALYTICS_CACHE_ENABLED', true),
        'store' => env('ANALYTICS_CACHE_STORE', 'default'),
        'ttl' => [
            'realtime' => env('ANALYTICS_CACHE_REALTIME_TTL', 30), // 30 seconds
            'today' => env('ANALYTICS_CACHE_TODAY_TTL', 300), // 5 minutes
            'hourly' => env('ANALYTICS_CACHE_HOURLY_TTL', 300), // 5 minutes
            'daily' => env('ANALYTICS_CACHE_DAILY_TTL', 3600), // 1 hour
            'historical' => env('ANALYTICS_CACHE_HISTORICAL_TTL', 86400), // 24 hours
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Real-time Configuration
    |--------------------------------------------------------------------------
    |
    | Real-time analytics settings.
    |
    */

    'realtime' => [
        'enabled' => env('ANALYTICS_REALTIME_ENABLED', true),
        'timeout' => env('ANALYTICS_REALTIME_TIMEOUT', 2), // seconds
        'fallback_to_cache' => env('ANALYTICS_REALTIME_FALLBACK', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Enable database storage for historical data and automated snapshots.
    |
    */

    'storage' => [
        'enabled' => env('ANALYTICS_STORAGE_ENABLED', true),
        'connection' => env('ANALYTICS_STORAGE_CONNECTION', null), // null = default
    ],

    /*
    |--------------------------------------------------------------------------
    | Scheduled Snapshots Configuration
    |--------------------------------------------------------------------------
    |
    | Automated snapshot schedules. Snapshots are fetched from Google Analytics
    | and stored in database using Laravel Queue for better performance.
    |
    | The scheduler uses Laravel's Task Scheduler + Queue pattern:
    | - Scheduler only triggers jobs (lightweight)
    | - Heavy work (API calls) runs in background queue
    | - No need for multiple cron jobs - just one scheduler
    |
    */

    'snapshots' => [
        /*
        |--------------------------------------------------------------------------
        | Fetch Interval (Minutes)
        |--------------------------------------------------------------------------
        |
        | How often to fetch data from Google Analytics API.
        | Default: 15 minutes (every quarter hour)
        | 
        | Simply change this number to control how often data is fetched:
        | - 15 = Every 15 minutes (quarterly) ✅ Default
        | - 30 = Every 30 minutes (half-hourly)
        | - 60 = Every hour
        | - 5 = Every 5 minutes (more frequent, higher API usage)
        | - Any number you want!
        |
        | The scheduler will automatically use this value.
        |
        */
        'fetch_interval' => env('ANALYTICS_FETCH_INTERVAL', 15), // minutes
        
        /*
        |--------------------------------------------------------------------------
        | Use Queue for Fetching
        |--------------------------------------------------------------------------
        |
        | Whether to use Laravel Queue for fetching data from Google Analytics.
        | Recommended: true (prevents blocking your application)
        |
        */
        'use_queue' => env('ANALYTICS_USE_QUEUE', true),
        
        /*
        |--------------------------------------------------------------------------
        | Queue Name
        |--------------------------------------------------------------------------
        |
        | The queue name to use for analytics jobs.
        | Default: 'default'
        |
        */
        'queue_name' => env('ANALYTICS_QUEUE_NAME', 'default'),
        
        'hourly' => [
            'enabled' => env('ANALYTICS_SNAPSHOT_HOURLY', true),
            'time' => ':00', // Every hour at :00
        ],
        'daily' => [
            'enabled' => env('ANALYTICS_SNAPSHOT_DAILY', true),
            'time' => '00:05', // 5 minutes after midnight
        ],
        'weekly' => [
            'enabled' => env('ANALYTICS_SNAPSHOT_WEEKLY', true),
            'day' => 1, // Monday
            'time' => '00:10',
        ],
        'monthly' => [
            'enabled' => env('ANALYTICS_SNAPSHOT_MONTHLY', true),
            'day' => 1, // First day of month
            'time' => '00:15',
        ],
        'yearly' => [
            'enabled' => env('ANALYTICS_SNAPSHOT_YEARLY', true),
            'month' => 1, // January
            'day' => 1,
            'time' => '00:20',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    |
    | Google Analytics API settings.
    |
    */

    'api' => [
        'timeout' => env('ANALYTICS_API_TIMEOUT', 10),
        'retry_attempts' => env('ANALYTICS_API_RETRY', 3),
        'rate_limit' => [
            'enabled' => env('ANALYTICS_RATE_LIMIT_ENABLED', true),
            'per_second' => env('ANALYTICS_RATE_LIMIT_PER_SECOND', 10),
            'per_day' => env('ANALYTICS_RATE_LIMIT_PER_DAY', 10000),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Retention Policy
    |--------------------------------------------------------------------------
    |
    | How long to keep detailed data before aggregating or deleting.
    |
    */

    'retention' => [
        'detailed_days' => env('ANALYTICS_RETENTION_DAYS', 730), // 2 years
        'monthly_months' => env('ANALYTICS_RETENTION_MONTHLY', 60), // 5 years
        'yearly_years' => env('ANALYTICS_RETENTION_YEARLY', 10), // 10 years
    ],

    /*
    |--------------------------------------------------------------------------
    | Web Routes Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for web-based snapshot management routes.
    |
    */

    'routes' => [
        'enabled' => env('ANALYTICS_ROUTES_ENABLED', true),
        'prefix' => env('ANALYTICS_ROUTES_PREFIX', 'admin/analytics'),
        'middleware' => env('ANALYTICS_ROUTES_MIDDLEWARE', 'web,auth'),
        'name_prefix' => 'analytics.',
    ],

];

