# Laravel Google Analytics

A professional, high-performance Google Analytics integration for Laravel with on-demand fetching, real-time tracking, and advanced analytics.

## Features

- ✅ **On-Demand Fetching** - Fetch data directly from Google Analytics API when requested (no scheduling needed!)
- ✅ **Real-time Data** - Always get fresh data from Google Analytics (no stale database records)
- ✅ **Smart Caching** - Intelligent caching to reduce API calls while keeping data fresh
- ✅ **Real-time Tracking** - Real-time active users with smart caching
- ✅ **Zero Configuration** - Works out of the box with sensible defaults
- ✅ **No Scheduler Needed** - No cron jobs, no queue workers, no scheduling complexity
- ✅ **Advanced Analytics** - Comparisons, trends, growth analysis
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

### How It Works (On-Demand Fetching)

The package uses **on-demand fetching** - data is fetched directly from Google Analytics API when you request it!

#### 🎯 The Pattern:

1. **Request Data** → You call `Analytics::visitors('today')`
2. **Check Cache** → Package checks if data is cached
3. **Fetch from API** → If not cached (or expired), fetch fresh data from Google Analytics API
4. **Cache & Return** → Cache the result and return it to you

#### 📝 How It Works:

**No Scheduling Needed!**

When you request analytics data:

```php
use Shammaa\LaravelGoogleAnalytics\Facades\Analytics;

// This fetches data directly from Google Analytics API (if not cached)
$visitors = Analytics::daily()->visitors('today');
$pageViews = Analytics::daily()->pageViews('thisMonth');
```

**What happens:**
1. Package checks cache for this data
2. If cached and fresh → returns cached data (fast!)
3. If not cached or expired → fetches from Google Analytics API
4. Caches the result for next time
5. Returns the data

**Benefits:**
- ✅ **Always Fresh** - Data comes directly from Google Analytics (no stale database records)
- ✅ **No Scheduling** - No cron jobs, no queue workers, no complexity
- ✅ **Smart Caching** - Reduces API calls while keeping data fresh
- ✅ **Simple** - Just request data, it works!

### 📊 Complete Flow:

```
1. You request data → Analytics::visitors('today')
2. Check cache → Is it cached and fresh?
3. If yes → Return cached data (fast!)
4. If no → Fetch from Google Analytics API
5. Cache result → Store in cache for next time
6. Return data → Return fresh data to you
```

**Result:** Simple, fresh, and no scheduling complexity! 🚀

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
```

### 3. Optional: Configure Cache

Edit `config/analytics.php` to customize cache TTL (how long to cache data before fetching fresh from API).

#### Web Routes Configuration

To enable/disable web routes:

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

// Get today's visitors (fetched from Google Analytics API - always fresh!)
$visitors = Analytics::today()->visitors();

// Get this month's page views
$pageViews = Analytics::daily()->pageViews('thisMonth');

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
// Today's data (fetched from Google Analytics API)
$today = Analytics::today()->visitors();
$pageViews = Analytics::today()->pageViews();

// This month (fetched from Google Analytics API)
$thisMonth = Analytics::daily()->visitors('thisMonth');
$lastMonth = Analytics::daily()->visitors('lastMonth');

// This year (fetched from Google Analytics API)
$thisYear = Analytics::daily()->visitors('thisYear');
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
// Top 10 pages today (fetched from Google Analytics API)
$topPages = Analytics::topPages(10, 'today');

// Top 20 pages this month (fetched from Google Analytics API)
$topPages = Analytics::topPages(20, 'thisMonth');

// Top pages last month (fetched from Google Analytics API)
$topPages = Analytics::topPages(10, 'lastMonth');
```

### Article/Page Views

Get views for a specific article or page:

```php
// Get views for a specific article path
$articleViews = Analytics::daily()->articleViews('/articles/my-article-slug', 'thisMonth');

// Get views for today
$todayViews = Analytics::today()->articleViews('/articles/my-article-slug');

// Get views for last month
$lastMonthViews = Analytics::daily()->articleViews('/articles/my-article-slug', 'lastMonth');

// Example: Get views for an article in your controller
public function show(Article $article)
{
    $views = Analytics::daily()->articleViews($article->path, 'thisMonth');
    
    return view('article.show', [
        'article' => $article,
        'views' => $views,
    ]);
}
```

**Note:** All data is fetched directly from Google Analytics API (not from database). The `pagePath` must match exactly the path in Google Analytics (e.g., `/articles/my-article-slug`).

### Get Views for All Articles (DataTable Example)

Get views for all articles and display them in a DataTable:

#### Controller (Optimized - Single API Call)

```php
// app/Http/Controllers/ArticleController.php
use Shammaa\LaravelGoogleAnalytics\Facades\Analytics;
use App\Models\Article;

public function index()
{
    $articles = Article::all();
    
    // Get all article paths
    $articlePaths = $articles->pluck('path')->toArray();
    
    // Fetch all views in ONE API call (much faster!)
    $allViewsThisMonth = Analytics::daily()->getAllPagesViews($articlePaths, 'thisMonth');
    $allViewsToday = Analytics::today()->getAllPagesViews($articlePaths);
    $allViewsLastMonth = Analytics::daily()->getAllPagesViews($articlePaths, 'lastMonth');
    
    // Map articles with views
    $articlesWithViews = $articles->map(function ($article) use ($allViewsThisMonth, $allViewsToday, $allViewsLastMonth) {
        return [
            'id' => $article->id,
            'title' => $article->title,
            'slug' => $article->slug,
            'path' => $article->path, // e.g., '/articles/my-article-slug'
            'views_this_month' => $allViewsThisMonth[$article->path] ?? 0,
            'views_today' => $allViewsToday[$article->path] ?? 0,
            'views_last_month' => $allViewsLastMonth[$article->path] ?? 0,
            'created_at' => $article->created_at,
        ];
    });
    
    return view('articles.index', [
        'articles' => $articlesWithViews,
    ]);
}
```

**Performance Comparison:**

```
❌ Slow Method (Multiple API Calls):
- 1000 articles = 1000 API calls
- Time: ~1000-2000 seconds (16-33 minutes!)
- Cost: Very high

✅ Optimized Method (Single API Call):
- 1000 articles = 3 API calls (one per period)
- Time: ~3-6 seconds
- Cost: Very low
```

#### Controller (Alternative - Individual Calls with Cache)

If you prefer individual calls (they're cached, so still fast after first load):

```php
public function index()
{
    $articles = Article::all();
    
    // Get views for each article (cached individually)
    $articlesWithViews = $articles->map(function ($article) {
        return [
            'id' => $article->id,
            'title' => $article->title,
            'slug' => $article->slug,
            'path' => $article->path,
            'views_this_month' => Analytics::daily()->articleViews($article->path, 'thisMonth'),
            'views_today' => Analytics::today()->articleViews($article->path),
            'views_last_month' => Analytics::daily()->articleViews($article->path, 'lastMonth'),
            'created_at' => $article->created_at,
        ];
    });
    
    return view('articles.index', [
        'articles' => $articlesWithViews,
    ]);
}
```

**Note:** Individual calls are cached, so:
- First load: May take time (fetches from API)
- Subsequent loads: Very fast (from cache)
- Best for: Small number of articles (< 100)

#### Blade Template with DataTable

```blade
{{-- resources/views/articles/index.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Articles</h1>
    
    <table id="articles-table" class="table table-striped table-bordered">
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Views (This Month)</th>
                <th>Views (Today)</th>
                <th>Views (Last Month)</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($articles as $article)
                <tr>
                    <td>{{ $article['id'] }}</td>
                    <td>{{ $article['title'] }}</td>
                    <td>
                        <strong class="text-primary">{{ number_format($article['views_this_month']) }}</strong>
                    </td>
                    <td>
                        <span class="text-success">{{ number_format($article['views_today']) }}</span>
                    </td>
                    <td>
                        <span class="text-muted">{{ number_format($article['views_last_month']) }}</span>
                    </td>
                    <td>{{ $article['created_at']->format('Y-m-d') }}</td>
                    <td>
                        <a href="{{ route('articles.show', $article['slug']) }}" class="btn btn-sm btn-primary">
                            View
                        </a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- DataTable Script --}}
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

<script>
    $(document).ready(function() {
        $('#articles-table').DataTable({
            order: [[2, 'desc']], // Sort by Views (This Month) descending
            pageLength: 25,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ articles per page",
                info: "Showing _START_ to _END_ of _TOTAL_ articles",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    });
</script>
@endsection
```

### Performance Optimization for Large Numbers of Articles

**Problem:** If you have 1000+ articles, calling `articleViews()` for each one would make 1000+ API calls (very slow!).

**Solution:** Use `getAllPagesViews()` to fetch all views in a single API call:

```php
// Get all article paths
$articlePaths = $articles->pluck('path')->toArray();

// Fetch ALL views in ONE API call (much faster!)
$allViews = Analytics::daily()->getAllPagesViews($articlePaths, 'thisMonth');

// Result: ['/articles/article-1' => 150, '/articles/article-2' => 230, ...]
```

**Performance Comparison:**

| Method | Articles | API Calls | Time | Best For |
|--------|----------|-----------|------|----------|
| `articleViews()` (individual) | 100 | 100 | ~100-200s | < 50 articles |
| `getAllPagesViews()` (batch) | 1000 | 1 | ~1-2s | Any number |

**Recommendation:**
- **< 50 articles**: Use `articleViews()` (simpler, cached)
- **50+ articles**: Use `getAllPagesViews()` (much faster!)

#### Alternative: Load Views via AJAX (Lazy Loading)

For even better performance, you can load views via AJAX after the table loads:

```blade
{{-- resources/views/articles/index.blade.php --}}
<table id="articles-table" class="table table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Views (This Month)</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($articles as $article)
            <tr data-article-path="{{ $article->path }}">
                <td>{{ $article->id }}</td>
                <td>{{ $article->title }}</td>
                <td class="views-cell">
                    <span class="spinner-border spinner-border-sm" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </span>
                </td>
                <td>
                    <a href="{{ route('articles.show', $article->slug) }}" class="btn btn-sm btn-primary">
                        View
                    </a>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<script>
$(document).ready(function() {
    // Initialize DataTable
    var table = $('#articles-table').DataTable();
    
    // Load views via AJAX for each article
    $('#articles-table tbody tr').each(function() {
        var $row = $(this);
        var path = $row.data('article-path');
        var $viewsCell = $row.find('.views-cell');
        
        // Fetch views from your API endpoint
        $.ajax({
            url: '/api/articles/views',
            method: 'POST',
            data: {
                path: path,
                period: 'thisMonth',
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                $viewsCell.html('<strong class="text-primary">' + 
                    parseInt(response.views).toLocaleString() + '</strong>');
            },
            error: function() {
                $viewsCell.html('<span class="text-muted">N/A</span>');
            }
        });
    });
});
</script>
```

#### API Route for AJAX Loading

```php
// routes/api.php
Route::post('/articles/views', function (Request $request) {
    $path = $request->input('path');
    $period = $request->input('period', 'thisMonth');
    
    $views = \Shammaa\LaravelGoogleAnalytics\Facades\Analytics::daily()
        ->articleViews($path, $period);
    
    return response()->json([
        'views' => $views,
    ]);
})->middleware('auth:sanctum'); // Or your preferred auth middleware
```

### Historical Data

```php
// Get last 30 days
$last30Days = Analytics::daily()->lastDays(30)->get();

// Get specific date range
$dateRange = Analytics::daily()->dateRange('2024-01-01', '2024-12-31');
```

### Overview

```php
// Get all metrics at once
$overview = Analytics::daily()->overview('thisMonth');
// Returns: ['visitors' => 1250, 'page_views' => 3500, 'sessions' => 1800, 'bounce_rate' => 45.5]
```

## Performance & Caching

**Don't worry! The system is very fast!** ⚡

### How Cache Works:

```
First Request:
┌─────────────────────────────────────┐
│ Analytics::visitors('today')        │
│ ↓                                    │
│ Check Cache → Not Found             │
│ ↓                                    │
│ Fetch from Google Analytics API      │
│ (may take 1-2 seconds)              │
│ ↓                                    │
│ Save to Cache (Redis/Memcached)    │
│ ↓                                    │
│ Return Data                          │
└─────────────────────────────────────┘

Subsequent Requests (within Cache TTL):
┌─────────────────────────────────────┐
│ Analytics::visitors('today')        │
│ ↓                                    │
│ Check Cache → Found! ✅              │
│ ↓                                    │
│ Return from Cache                    │
│ (very fast! < 1ms)                   │
└─────────────────────────────────────┘
```

### Cache TTL (Time To Live)

Configure how long to cache data before fetching fresh from Google Analytics API:

```php
// config/analytics.php
'cache' => [
    'enabled' => true,  // Enable/disable cache
    'store' => 'redis', // Cache driver (redis, memcached, file, etc.)
    'ttl' => [
        'realtime' => 30,    // 30 seconds (real-time data changes quickly)
        'today' => 300,       // 5 minutes (today's data updates frequently)
        'daily' => 3600,      // 1 hour (daily data is stable)
        'hourly' => 1800,     // 30 minutes
        'monthly' => 86400,   // 24 hours (monthly data rarely changes)
        'yearly' => 604800,   // 7 days (yearly data very stable)
    ],
],
```

### Performance Examples:

```php
// First request (no cache) - may take 1-2 seconds
$visitors = Analytics::visitors('today'); // ⏱️ ~1.5 seconds

// Second request (from cache) - very fast!
$visitors = Analytics::visitors('today'); // ⚡ ~0.001 seconds (< 1ms)

// After 5 minutes (cache expired) - fetches fresh data
$visitors = Analytics::visitors('today'); // ⏱️ ~1.5 seconds (then cached again)
```

### Performance Tips:

1. **Cache Driver Options** (choose what suits you):
   ```php
   // config/analytics.php
   'cache' => [
       'store' => 'default', // Uses Laravel's default cache driver
   ],
   ```
   
   **Available Laravel Cache Drivers:**
   - `file` - File-based (always works, no setup needed)
   - `database` - Database (fast)
   - `array` - In-memory (for testing only)
   - `redis` - Redis (fastest, requires Redis installation)
   - `memcached` - Memcached (very fast, requires Memcached installation)
   
   **Note:** If you don't specify `store`, it will use the default cache driver from `config/cache.php`
   
   **Example:**
   ```php
   // config/cache.php (Laravel default)
   'default' => env('CACHE_DRIVER', 'file'),
   
   // config/analytics.php
   'cache' => [
       'store' => 'default', // Will use 'file' if CACHE_DRIVER=file
   ],
   ```

2. **Increase Cache TTL** for stable data (to improve performance):
   ```php
   'ttl' => [
       'daily' => 7200,      // 2 hours instead of 1 hour
       'monthly' => 172800,   // 2 days instead of 1 day
   ],
   ```

3. **Cache is automatic** - no need to write additional code!

### Real-World Performance:

- **First request**: ~1-2 seconds (fetch from Google Analytics API)
- **Cached requests**: < 1ms (from Redis/Memcached/File)
- **Cache hit rate**: ~95%+ (most requests come from cache)

**Result:** The system is very fast! ⚡

## Web Routes

The package includes web routes for manual operations:

**Available Routes:**

```php
// Update real-time data
POST /admin/analytics/realtime/update

// Clear cache
POST /admin/analytics/cache/clear

// Check workers status (if needed)
GET /admin/analytics/workers/status
```

**Example Usage (JavaScript/Ajax):**

```javascript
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

## Dashboard Example

### Controller

```php
// app/Http/Controllers/DashboardController.php
use Shammaa\LaravelGoogleAnalytics\Facades\Analytics;

public function dashboard()
{
    return view('dashboard', [
        // Today (fetched from Google Analytics API)
        'today' => [
            'visitors' => Analytics::today()->visitors(),
            'page_views' => Analytics::today()->pageViews(),
        ],
        
        // This month (fetched from Google Analytics API)
        'thisMonth' => Analytics::daily()->overview('thisMonth'),
        
        // Last month (fetched from Google Analytics API)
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

### Blade Template Examples

#### 1. Display Basic Numbers (Cards)

```blade
{{-- resources/views/dashboard.blade.php --}}
<div class="row">
    <!-- Visitors Today -->
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Visitors Today</h5>
                <h2 class="mb-0">{{ number_format($today['visitors']) }}</h2>
                <small class="text-muted">From Google Analytics</small>
            </div>
        </div>
    </div>

    <!-- Page Views Today -->
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Page Views Today</h5>
                <h2 class="mb-0">{{ number_format($today['page_views']) }}</h2>
                <small class="text-muted">From Google Analytics</small>
            </div>
        </div>
    </div>

    <!-- This Month Visitors -->
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Visitors This Month</h5>
                <h2 class="mb-0">{{ number_format($thisMonth['visitors']) }}</h2>
                <small class="text-muted">From Google Analytics</small>
            </div>
        </div>
    </div>

    <!-- Active Users (Real-time) -->
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Active Users Now</h5>
                <h2 class="mb-0 text-success">{{ number_format($activeUsers) }}</h2>
                <small class="text-muted">Real-time</small>
            </div>
        </div>
    </div>
</div>
```

#### 2. Display Growth

```blade
{{-- Growth Comparison --}}
<div class="card mt-4">
    <div class="card-header">
        <h5>Growth Comparison</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6>This Month</h6>
                <p class="mb-1">
                    <strong>Visitors:</strong> {{ number_format($thisMonth['visitors']) }}
                </p>
                <p class="mb-1">
                    <strong>Page Views:</strong> {{ number_format($thisMonth['page_views']) }}
                </p>
                <p class="mb-1">
                    <strong>Sessions:</strong> {{ number_format($thisMonth['sessions']) }}
                </p>
            </div>
            <div class="col-md-6">
                <h6>Last Month</h6>
                <p class="mb-1">
                    <strong>Visitors:</strong> {{ number_format($lastMonth['visitors']) }}
                </p>
                <p class="mb-1">
                    <strong>Page Views:</strong> {{ number_format($lastMonth['page_views']) }}
                </p>
                <p class="mb-1">
                    <strong>Sessions:</strong> {{ number_format($lastMonth['sessions']) }}
                </p>
            </div>
        </div>
        
        @if(isset($growth))
            <hr>
            <h6>Growth Rate:</h6>
            <p class="mb-1">
                <strong>Visitors:</strong> 
                <span class="{{ $growth['visitors'] >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $growth['visitors'] >= 0 ? '+' : '' }}{{ number_format($growth['visitors'], 2) }}%
                </span>
            </p>
            <p class="mb-1">
                <strong>Page Views:</strong> 
                <span class="{{ $growth['page_views'] >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $growth['page_views'] >= 0 ? '+' : '' }}{{ number_format($growth['page_views'], 2) }}%
                </span>
            </p>
        @endif
    </div>
</div>
```

#### 3. Display Top Pages

```blade
{{-- Top Pages --}}
<div class="card mt-4">
    <div class="card-header">
        <h5>Top Pages (This Month)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Page</th>
                        <th>Title</th>
                        <th>Views</th>
                        <th>Unique Visitors</th>
                        <th>Avg Time</th>
                        <th>Bounce Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topPages as $index => $page)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <code>{{ $page['path'] }}</code>
                            </td>
                            <td>{{ $page['title'] ?? '-' }}</td>
                            <td>
                                <strong>{{ number_format($page['views']) }}</strong>
                            </td>
                            <td>{{ number_format($page['unique_visitors']) }}</td>
                            <td>{{ gmdate('H:i:s', $page['avg_time']) }}</td>
                            <td>
                                <span class="badge {{ $page['bounce_rate'] < 50 ? 'bg-success' : ($page['bounce_rate'] < 70 ? 'bg-warning' : 'bg-danger') }}">
                                    {{ number_format($page['bounce_rate'], 1) }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">No data available</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
```

#### 4. Display Article Views

```blade
{{-- resources/views/articles/show.blade.php --}}
<div class="card">
    <div class="card-header">
        <h5>Article Statistics</h5>
    </div>
    <div class="card-body">
        @php
            $articleViews = \Shammaa\LaravelGoogleAnalytics\Facades\Analytics::daily()
                ->articleViews($article->path, 'thisMonth');
        @endphp
        
        <div class="row">
            <div class="col-md-4">
                <h6>Views This Month</h6>
                <h3 class="text-primary">{{ number_format($articleViews) }}</h3>
            </div>
            <div class="col-md-4">
                <h6>Views Today</h6>
                <h3 class="text-success">
                    {{ number_format(\Shammaa\LaravelGoogleAnalytics\Facades\Analytics::today()
                        ->articleViews($article->path)) }}
                </h3>
            </div>
            <div class="col-md-4">
                <h6>Views Last Month</h6>
                <h3 class="text-muted">
                    {{ number_format(\Shammaa\LaravelGoogleAnalytics\Facades\Analytics::daily()
                        ->articleViews($article->path, 'lastMonth')) }}
                </h3>
            </div>
        </div>
    </div>
</div>
```

#### 5. Helper Function for Number Formatting

```php
{{-- In app/helpers.php or in ServiceProvider --}}
if (!function_exists('formatNumber')) {
    function formatNumber($number): string
    {
        if ($number >= 1000000) {
            return number_format($number / 1000000, 1) . 'M';
        } elseif ($number >= 1000) {
            return number_format($number / 1000, 1) . 'K';
        }
        return number_format($number);
    }
}
```

```blade
{{-- Using Helper --}}
<h2>{{ formatNumber($today['visitors']) }}</h2>
{{-- Output: 1.5K or 2.3M --}}
```

#### 6. Complete Example - Dashboard

```blade
{{-- resources/views/dashboard.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="mb-4">Dashboard - Google Analytics</h1>
    
    {{-- Cards --}}
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Visitors Today</h5>
                    <h2 class="text-primary">{{ number_format($today['visitors']) }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Page Views Today</h5>
                    <h2 class="text-info">{{ number_format($today['page_views']) }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Visitors This Month</h5>
                    <h2 class="text-success">{{ number_format($thisMonth['visitors']) }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Active Now</h5>
                    <h2 class="text-warning">{{ number_format($activeUsers) }}</h2>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Pages Table --}}
    @include('analytics.partials.top-pages', ['topPages' => $topPages])
    
    {{-- Growth Comparison --}}
    @include('analytics.partials.growth', [
        'thisMonth' => $thisMonth,
        'lastMonth' => $lastMonth,
        'growth' => $growth
    ])
</div>
@endsection
```

## Getting Data from Google Analytics API

**All data is fetched directly from Google Analytics API when requested** - no database queries needed!

### Available Methods

All methods fetch data directly from Google Analytics API:

```php
// Visitors
$visitors = Analytics::daily()->visitors('today');
$visitors = Analytics::daily()->visitors('thisMonth');

// Page Views
$pageViews = Analytics::daily()->pageViews('today');
$pageViews = Analytics::daily()->pageViews('thisMonth');

// Sessions
$sessions = Analytics::daily()->sessions('thisMonth');

// Bounce Rate
$bounceRate = Analytics::daily()->bounceRate('thisMonth');

// Top Pages
$topPages = Analytics::topPages(10, 'thisMonth');

// Article/Page Views
$articleViews = Analytics::daily()->articleViews('/articles/my-article', 'thisMonth');

// Real-time Active Users
$activeUsers = Analytics::realtime()->activeUsers();

// Overview (all metrics)
$overview = Analytics::daily()->overview('thisMonth');
```

### How It Works

1. **Request Data** → You call any method (e.g., `Analytics::visitors('today')`)
2. **Check Cache** → Package checks if data is cached
3. **Fetch from API** → If not cached (or expired), fetches fresh data from Google Analytics API
4. **Cache & Return** → Caches the result and returns it to you

**All data comes directly from Google Analytics API - no database needed!**

## Database Structure

The package creates these tables (for optional historical storage only):

- `analytics_daily_snapshots` - Daily data (optional, for historical storage)
- `analytics_hourly_snapshots` - Hourly data (optional, for charts)
- `analytics_weekly_snapshots` - Weekly aggregates (optional)
- `analytics_monthly_snapshots` - Monthly aggregates (optional)
- `analytics_yearly_snapshots` - Yearly summaries (optional)
- `analytics_top_pages` - Top pages (optional)
- `analytics_realtime` - Real-time snapshot (optional)

**Important:** Data is fetched directly from Google Analytics API when requested. Database tables are **optional** for historical storage only. You don't need to use them - all methods fetch fresh data from Google Analytics API!

## Requirements

- PHP >= 8.1
- Laravel >= 9.0
- Google Analytics 4 (GA4) property
- Service Account credentials

## License

MIT License

## Author

Shadi Shammaa
