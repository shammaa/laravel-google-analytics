# Laravel Google Analytics

A professional, high-performance Google Analytics integration for Laravel with database storage, automated snapshots, real-time tracking, and advanced analytics.

## Features

- ✅ **Database Storage** - Store analytics data for months/years (not just 30 days!)
- ✅ **Automated Snapshots** - Hourly, Daily, Weekly, Monthly, Yearly snapshots
- ✅ **Real-time Tracking** - Real-time active users with smart caching
- ✅ **Performance Optimized** - All queries from database (100x faster than API calls)
- ✅ **Advanced Analytics** - Comparisons, trends, growth analysis
- ✅ **Article View Tracking** - Track article/page views directly in database with detailed analytics
- ✅ **Zero Configuration** - Works out of the box with sensible defaults
- ✅ **Fully Cached** - Multi-layer caching for maximum performance
- ✅ **Validation & Error Handling** - Comprehensive error handling
- ✅ **Fully Tested** - Unit and integration tests included
- ✅ **Type Safe** - Full type hints and strict types
- ✅ **Logging** - Automatic logging for errors and warnings

## Installation

```bash
composer require shammaa/laravel-google-analytics
```

Publish configuration and migrations:

```bash
php artisan vendor:publish --tag=analytics-config
php artisan vendor:publish --tag=analytics-migrations
php artisan migrate
```

## Configuration

### 1. Get Google Analytics Credentials

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select existing one
3. Enable **Google Analytics Data API**
4. Create **Service Account** credentials
5. Download JSON credentials file
6. Add service account email to your Google Analytics property (Admin → Access Management)

### 2. Configure .env

```env
GOOGLE_ANALYTICS_PROPERTY_ID=G-XXXXXXXXXX
GOOGLE_ANALYTICS_CREDENTIALS_PATH=/path/to/credentials.json

# Or use base64 encoded JSON
GOOGLE_ANALYTICS_CREDENTIALS_JSON=base64_encoded_json_string
```

### 3. Optional: Configure Cache & Snapshots

Edit `config/analytics.php` to customize cache TTL, snapshot schedules, etc.

#### Web Routes Configuration

To enable/disable web routes for manual snapshot creation:

```php
// config/analytics.php
'routes' => [
    'enabled' => true, // Enable web routes
    'prefix' => 'admin/analytics', // Change route prefix
    'middleware' => 'web,auth', // Add protection (e.g., 'web,auth,admin')
    'name_prefix' => 'analytics.', // Route name prefix
],
```

Or via `.env`:

```env
ANALYTICS_ROUTES_ENABLED=true
ANALYTICS_ROUTES_PREFIX=admin/analytics
ANALYTICS_ROUTES_MIDDLEWARE=web,auth
```

## Quick Start

```php
use Shammaa\LaravelGoogleAnalytics\Facades\Analytics;

// Get today's visitors (from database - super fast!)
$visitors = Analytics::today()->visitors(); // ⚡ 0.1ms

// Get this month's page views
$pageViews = Analytics::daily()->thisMonth()->pageViews();

// Get real-time active users
$activeUsers = Analytics::realtime()->activeUsers();

// Get top pages
$topPages = Analytics::topPages(10);

// Get overview
$overview = Analytics::daily()->overview('thisMonth');
```

## Usage Examples

### Basic Metrics

```php
// Today's data (from hourly snapshots)
$today = Analytics::today()->visitors();
$pageViews = Analytics::today()->pageViews();

// This month (from daily snapshots aggregated)
$thisMonth = Analytics::daily()->visitors('thisMonth');
$lastMonth = Analytics::daily()->visitors('lastMonth');

// This year (from monthly snapshots aggregated)
$thisYear = Analytics::yearly()->visitors('thisYear');
```

### Real-time Data

```php
// Active users right now (with timeout & fallback)
$activeUsers = Analytics::realtime()->activeUsers();

// Real-time is cached for 30 seconds by default
// Falls back to cache if API timeout
```

### Top Pages

```php
// Top 10 pages today
$topPages = Analytics::topPages(10, 'today');

// Top 20 pages this month
$topPages = Analytics::topPages(20, 'thisMonth');

// Top pages last month
$topPages = Analytics::topPages(10, 'lastMonth');
```

### Historical Data

```php
// Get last 30 days
$last30Days = Analytics::daily()->lastDays(30)->get();

// Get specific date range
$dateRange = Analytics::daily()->dateRange('2024-01-01', '2024-12-31');

// Get specific month
$november = Analytics::monthly()->forYear(2024)->forMonth(11)->first();
```

### Comparisons

```php
// Compare this month vs last month
$comparison = Analytics::compare('thisMonth', 'lastMonth');
// Returns: ['period1' => [...], 'period2' => [...], 'growth' => ['visitors' => 15.5, ...]]

// Growth percentage
$growth = $comparison['growth']['visitors']; // +15.5%
```

### Overview

```php
// Get all metrics at once
$overview = Analytics::daily()->overview('thisMonth');
// Returns: ['visitors' => 1250, 'page_views' => 3500, 'sessions' => 1800, 'bounce_rate' => 45.5]
```

## Automated Snapshots

Snapshots are created automatically via scheduled commands:

- **Hourly**: Every hour at :00 (e.g., 14:00, 15:00)
- **Daily**: Every day at 00:05 (saves yesterday's data)
- **Weekly**: Every Monday at 00:10 (aggregates from daily)
- **Monthly**: First day of month at 00:15 (aggregates from daily)
- **Yearly**: First day of year at 00:20 (aggregates from monthly)

### Manual Snapshots

#### Via Terminal (Artisan Commands)

```bash
# Create hourly snapshot
php artisan analytics:snapshot hourly

# Create daily snapshot (yesterday)
php artisan analytics:snapshot daily

# Create daily snapshot for specific date
php artisan analytics:snapshot daily --date=2024-01-15

# Create weekly snapshot
php artisan analytics:snapshot weekly

# Create monthly snapshot
php artisan analytics:snapshot monthly --month=11 --year=2024

# Create yearly snapshot
php artisan analytics:snapshot yearly --year=2024
```

#### Via Web Routes (No Terminal Required!) 🎉

The package now includes web routes for manual snapshot creation. No terminal access needed!

**Configuration:**

Routes are enabled by default. You can configure them in `config/analytics.php`:

```php
'routes' => [
    'enabled' => true, // Set to false to disable
    'prefix' => 'admin/analytics', // Route prefix
    'middleware' => 'web,auth', // Protection middleware
],
```

**Available Routes:**

```php
// Create snapshots
POST /admin/analytics/snapshot/hourly
POST /admin/analytics/snapshot/daily
POST /admin/analytics/snapshot/weekly
POST /admin/analytics/snapshot/monthly
POST /admin/analytics/snapshot/yearly

// Update real-time data
POST /admin/analytics/realtime/update

// Clear cache
POST /admin/analytics/cache/clear
```

**Example Usage (JavaScript/Ajax):**

```javascript
// Create daily snapshot
fetch('/admin/analytics/snapshot/daily', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({
        date: '2024-01-15' // Optional, defaults to yesterday
    })
})
.then(response => response.json())
.then(data => {
    console.log(data.message); // "Daily snapshot created successfully..."
});

// Create hourly snapshot with specific date and hour
fetch('/admin/analytics/snapshot/hourly', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({
        date: '2024-01-15',
        hour: 14
    })
});

// Create monthly snapshot
fetch('/admin/analytics/snapshot/monthly', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({
        year: 2024,
        month: 11
    })
});

// Update real-time data
fetch('/admin/analytics/realtime/update', {
    method: 'POST',
    headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    }
});

// Clear cache
fetch('/admin/analytics/cache/clear', {
    method: 'POST',
    headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    }
});
```

**Example Usage (Laravel Blade/Form):**

```blade
<!-- Create Daily Snapshot -->
<form action="{{ route('analytics.snapshot.daily') }}" method="POST">
    @csrf
    <input type="date" name="date" value="{{ date('Y-m-d', strtotime('-1 day')) }}">
    <button type="submit">Create Daily Snapshot</button>
</form>

<!-- Update Real-time -->
<form action="{{ route('analytics.realtime.update') }}" method="POST">
    @csrf
    <button type="submit">Update Real-time Data</button>
</form>
```

**Response Format:**

All routes return JSON responses:

```json
{
    "success": true,
    "message": "Daily snapshot created successfully for 2024-01-15",
    "data": {
        "date": "2024-01-15"
    }
}
```

**Error Response:**

```json
{
    "success": false,
    "message": "Invalid input: Invalid date format..."
}
```

## Dashboard Example

```php
// In Controller
public function dashboard()
{
    return view('dashboard', [
        // Today
        'today' => [
            'visitors' => Analytics::today()->visitors(),
            'page_views' => Analytics::today()->pageViews(),
        ],
        
        // This month
        'thisMonth' => Analytics::daily()->overview('thisMonth'),
        
        // Last month
        'lastMonth' => Analytics::daily()->overview('lastMonth'),
        
        // Growth
        'growth' => Analytics::compare('thisMonth', 'lastMonth')['growth'],
        
        // Top pages
        'topPages' => Analytics::topPages(10, 'thisMonth'),
        
        // Real-time
        'activeUsers' => Analytics::realtime()->activeUsers(),
        
        // Last 7 days (for chart)
        'last7Days' => Analytics::daily()->lastDays(7)->get(),
    ]);
}
```

## Performance

The package is highly optimized:

- **Database Queries**: 0.1-1ms (all data from database)
- **Cache Hit**: Instant (0ms)
- **Real-time API**: 1-2 seconds (with timeout & fallback)
- **100x faster** than fetching from Google Analytics API every time

## Database Structure

The package creates these tables:

### Google Analytics Tables (for Google Analytics integration):
- `analytics_daily_snapshots` - Daily data
- `analytics_hourly_snapshots` - Hourly data (for charts)
- `analytics_weekly_snapshots` - Weekly aggregates
- `analytics_monthly_snapshots` - Monthly aggregates
- `analytics_yearly_snapshots` - Yearly summaries
- `analytics_top_pages` - Top pages per day
- `analytics_realtime` - Real-time snapshot

### Article View Tracking Table:
- `article_view_stats` - Daily aggregated statistics for article views (lightweight - one row per article per day)

## Configuration Options

See `config/analytics.php` for all configuration options:

- Cache TTL (realtime, today, daily, historical)
- Snapshot schedules
- API timeout & retry settings
- Data retention policy
- Real-time settings

## Article View Tracking

Track article/page views directly in your database with detailed analytics. This feature provides accurate, real-time view counts for your articles without relying solely on Google Analytics.

### Setup

1. **Add the trait to your Article model:**

```php
use Shammaa\LaravelGoogleAnalytics\Traits\HasArticleAnalytics;

class Article extends Model
{
    use HasArticleAnalytics;
    
    // Your model code...
}
```

2. **Track views manually (optional):**

```php
// In your controller
public function show(Article $article)
{
    // Track view
    $article->trackView(request());
    
    return view('article.show', compact('article'));
}
```

3. **Or use the middleware for automatic tracking:**

Add the middleware to your routes:

```php
// routes/web.php
Route::middleware(['web', \Shammaa\LaravelGoogleAnalytics\Http\Middleware\TrackArticleView::class])
    ->group(function () {
        Route::get('/articles/{article}', [ArticleController::class, 'show']);
    });
```

### Usage Examples

```php
use App\Models\Article;

// Get total views for an article
$article = Article::find(1);
$totalViews = $article->getTotalViews(); // or $article->total_views

// Get views for specific period
$viewsToday = $article->getViewsToday();
$viewsThisMonth = $article->getViewsThisMonth();
$viewsLastMonth = $article->getViewsLastMonth();
$viewsThisYear = $article->getViewsThisYear();

// Get view statistics for date range
$stats = $article->getViewStatsForRange('2024-01-01', '2024-12-31');

// Get top articles by views
$topArticles = Article::topByViews(10, 'thisMonth');

// Using Analytics facade
use Shammaa\LaravelGoogleAnalytics\Facades\Analytics;

$views = Analytics::articles()->getViews($article, 'thisMonth');
```

### Configuration

Edit `config/analytics.php` or use environment variables:

```env
# Enable/disable article tracking
ANALYTICS_ARTICLE_TRACKING_ENABLED=true

# Prevent duplicate views from same session
ANALYTICS_ARTICLE_TRACKING_PREVENT_DUPLICATES=true

# Track bots
ANALYTICS_ARTICLE_TRACKING_TRACK_BOTS=false
```

**Lightweight Design:**
- ✅ Only aggregated daily statistics are stored (very lightweight)
- ✅ One row per article per day in `article_view_stats` table
- ✅ No individual view records stored (no `article_views` table)
- ✅ Perfect for millions of articles with high traffic
- ✅ Uses cache to prevent duplicate views (lightweight approach)

### Features

- ✅ **Lightweight by Default** - Only stores aggregated daily statistics (one row per article per day)
- ✅ **Real-time Tracking** - Track views immediately in database
- ✅ **Duplicate Prevention** - Prevent duplicate views from same session
- ✅ **Bot Detection** - Automatically detect and optionally exclude bots
- ✅ **Device Tracking** - Track mobile, desktop, and tablet views
- ✅ **Country Tracking** - Track views by country (if GeoIP configured)
- ✅ **Referer Tracking** - Track where visitors came from
- ✅ **Daily Aggregation** - Automatic daily statistics aggregation
- ✅ **Total Views** - Track total views per article (lightweight aggregated data)
- ✅ **Performance Optimized** - Fast queries with proper indexes

### Database Tables

The package creates only one table:

- `article_view_stats` - **Daily aggregated statistics** (lightweight - one row per article per day)

**Lightweight Design:**
- Only `article_view_stats` table is used
- One row per article per day (only if article has views)
- Example: 1 million articles × 365 days = ~365 million rows maximum
- In reality: Only active articles get rows (much smaller)
- Fast queries, minimal storage
- No individual view records stored (uses cache for duplicate prevention)

## Requirements

- PHP >= 8.1
- Laravel >= 9.0
- Google Analytics 4 (GA4) property (optional, for Google Analytics integration)
- Service Account credentials (optional, for Google Analytics integration)
- `jenssegers/agent` package (for device/browser detection) - install with: `composer require jenssegers/agent`


## License

MIT License

## Author

Shadi Shammaa

