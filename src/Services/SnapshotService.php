<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsSnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsDailySnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsHourlySnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsWeeklySnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsMonthlySnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsYearlySnapshot;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsTopPage;
use Shammaa\LaravelGoogleAnalytics\Models\AnalyticsRealtime;

class SnapshotService
{
    protected GoogleAnalyticsClient $client;
    protected ?string $connection;

    public function __construct(GoogleAnalyticsClient $client, ?string $connection = null)
    {
        $this->client = $client;
        $this->connection = $connection;
    }

    /**
     * Create hourly snapshot.
     */
    public function createHourlySnapshot(Carbon $dateTime): void
    {
        try {
            $date = $dateTime->format('Y-m-d');
            $hour = (int) $dateTime->format('G');

            // Fetch data from Google Analytics (simplified - will be implemented with actual API calls)
            $data = $this->fetchHourlyData($date, $hour);

            $periodKey = $date . '_' . str_pad((string)$hour, 2, '0', STR_PAD_LEFT);
            
            AnalyticsSnapshot::on($this->connection)->updateOrCreate(
                [
                    'type' => 'hourly',
                    'period_key' => $periodKey,
                ],
                [
                    'period_start' => $date,
                    'hour' => $hour,
                    'visitors' => $data['visitors'] ?? 0,
                    'page_views' => $data['page_views'] ?? 0,
                    'active_users' => $data['active_users'] ?? 0,
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to create hourly snapshot', [
                'date' => $date ?? null,
                'hour' => $hour ?? null,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Create daily snapshot.
     */
    public function createDailySnapshot(string $date): void
    {
        try {
            // Validate date format
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new \InvalidArgumentException("Invalid date format: {$date}. Expected format: YYYY-MM-DD");
            }

            $data = $this->fetchDailyData($date);

            AnalyticsSnapshot::on($this->connection)->updateOrCreate(
                [
                    'type' => 'daily',
                    'period_key' => $date,
                ],
                [
                    'period_start' => $date,
                    'period_end' => $date,
                    'visitors' => $data['visitors'] ?? 0,
                    'page_views' => $data['page_views'] ?? 0,
                    'sessions' => $data['sessions'] ?? 0,
                    'bounce_rate' => $data['bounce_rate'] ?? 0,
                    'avg_session_duration' => $data['avg_session_duration'] ?? 0,
                    'new_users' => $data['new_users'] ?? 0,
                    'returning_users' => $data['returning_users'] ?? 0,
                    'engaged_sessions' => $data['engaged_sessions'] ?? 0,
                    'device_breakdown' => $data['devices'] ?? [],
                    'country_breakdown' => $data['countries'] ?? [],
                    'browser_breakdown' => $data['browsers'] ?? [],
                ]
            );

            // Save top pages
            if (isset($data['top_pages']) && is_array($data['top_pages'])) {
                foreach ($data['top_pages'] as $page) {
                    AnalyticsTopPage::on($this->connection)->updateOrCreate(
                        [
                            'date' => $date,
                            'page_path' => $page['path'] ?? '',
                        ],
                        [
                            'page_title' => $page['title'] ?? null,
                            'page_views' => $page['views'] ?? 0,
                            'unique_visitors' => $page['unique_visitors'] ?? 0,
                            'avg_time_on_page' => $page['avg_time'] ?? 0,
                            'bounce_rate' => $page['bounce_rate'] ?? 0,
                            'entrances' => $page['entrances'] ?? 0,
                            'exits' => $page['exits'] ?? 0,
                        ]
                    );
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to create daily snapshot', [
                'date' => $date,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Create weekly snapshot (aggregate from daily).
     */
    public function createWeeklySnapshot(Carbon $weekStart): void
    {
        try {
            $weekEnd = $weekStart->copy()->endOfWeek();
            $weekStartDate = $weekStart->format('Y-m-d');
            $weekEndDate = $weekEnd->format('Y-m-d');

            // Get daily data for the week
            $dailyData = AnalyticsSnapshot::on($this->connection)
                ->where('type', 'daily')
                ->whereBetween('period_start', [$weekStartDate, $weekEndDate])
                ->get();

            if ($dailyData->isEmpty()) {
                Log::warning('No daily data found for weekly snapshot', [
                    'week_start' => $weekStartDate,
                    'week_end' => $weekEndDate,
                ]);
                return;
            }

            // Calculate aggregates
            $weeklyData = [
                'week_start' => $weekStartDate,
                'week_end' => $weekEndDate,
                'year' => $weekStart->year,
                'week_number' => $weekStart->week,
                'visitors' => $dailyData->sum('visitors'),
                'page_views' => $dailyData->sum('page_views'),
                'sessions' => $dailyData->sum('sessions'),
                'avg_bounce_rate' => round($dailyData->avg('bounce_rate'), 2),
                'avg_session_duration' => (int) round($dailyData->avg('avg_session_duration')),
                'new_users' => $dailyData->sum('new_users'),
                'returning_users' => $dailyData->sum('returning_users'),
            ];

            // Compare with previous week
            $previousWeek = AnalyticsSnapshot::on($this->connection)
                ->where('type', 'weekly')
                ->where('period_start', '<', $weekStartDate)
                ->orderByDesc('period_start')
                ->first();

            if ($previousWeek) {
                $weeklyData['visitors_growth'] = $this->calculateGrowth(
                    $weeklyData['visitors'],
                    $previousWeek->visitors
                );
            }

            $periodKey = $weekStartDate . '_' . $weekEndDate;
            
            AnalyticsSnapshot::on($this->connection)->updateOrCreate(
                [
                    'type' => 'weekly',
                    'period_key' => $periodKey,
                ],
                array_merge($weeklyData, [
                    'period_start' => $weekStartDate,
                    'period_end' => $weekEndDate,
                ])
            );
        } catch (\Exception $e) {
            Log::error('Failed to create weekly snapshot', [
                'week_start' => $weekStartDate ?? null,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Create monthly snapshot (aggregate from daily).
     */
    public function createMonthlySnapshot(Carbon $month): void
    {
        try {
            $monthStart = $month->copy()->startOfMonth();
            $monthEnd = $month->copy()->endOfMonth();
            $monthStartDate = $monthStart->format('Y-m-d');
            $monthEndDate = $monthEnd->format('Y-m-d');

            // Get daily data for the month
            $dailyData = AnalyticsDailySnapshot::on($this->connection)
                ->whereBetween('date', [$monthStartDate, $monthEndDate])
                ->get();

            if ($dailyData->isEmpty()) {
                Log::warning('No daily data found for monthly snapshot', [
                    'month' => $month->format('Y-m'),
                ]);
                return;
            }

            $bestDay = $dailyData->sortByDesc('visitors')->first();
            $worstDay = $dailyData->sortBy('visitors')->first();
            
            $bestDayDate = $bestDay ? $bestDay->period_start : null;
            $worstDayDate = $worstDay ? $worstDay->period_start : null;

            $monthlyData = [
                'year' => $month->year,
                'month' => $month->month,
                'month_name' => $month->format('F'),
                'days_count' => $dailyData->count(),
                'visitors' => $dailyData->sum('visitors'),
                'page_views' => $dailyData->sum('page_views'),
                'sessions' => $dailyData->sum('sessions'),
                'avg_daily_visitors' => round($dailyData->avg('visitors'), 2),
                'avg_daily_page_views' => round($dailyData->avg('page_views'), 2),
                'avg_bounce_rate' => round($dailyData->avg('bounce_rate'), 2),
                'avg_session_duration' => (int) round($dailyData->avg('avg_session_duration')),
                'best_period' => $bestDayDate,
                'best_period_value' => $bestDay->visitors ?? 0,
                'worst_period' => $worstDayDate,
                'worst_period_value' => $worstDay->visitors ?? 0,
                'new_users' => $dailyData->sum('new_users'),
                'returning_users' => $dailyData->sum('returning_users'),
            ];

            // Compare with previous month
            $previousMonth = AnalyticsSnapshot::on($this->connection)
                ->where('type', 'monthly')
                ->where('year', $month->year)
                ->where('month', '<', $month->month)
                ->orderByDesc('month')
                ->first();

            if (!$previousMonth) {
                $previousMonth = AnalyticsSnapshot::on($this->connection)
                    ->where('type', 'monthly')
                    ->where('year', $month->year - 1)
                    ->where('month', 12)
                    ->first();
            }

            if ($previousMonth) {
                $monthlyData['visitors_growth'] = $this->calculateGrowth(
                    $monthlyData['visitors'],
                    $previousMonth->visitors
                );
                $monthlyData['page_views_growth'] = $this->calculateGrowth(
                    $monthlyData['page_views'],
                    $previousMonth->page_views
                );
            }

            $periodKey = $monthlyData['year'] . '_' . str_pad((string)$monthlyData['month'], 2, '0', STR_PAD_LEFT);
            
            AnalyticsSnapshot::on($this->connection)->updateOrCreate(
                [
                    'type' => 'monthly',
                    'period_key' => $periodKey,
                ],
                $monthlyData
            );
        } catch (\Exception $e) {
            Log::error('Failed to create monthly snapshot', [
                'month' => $month->format('Y-m') ?? null,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Create yearly snapshot (aggregate from monthly).
     */
    public function createYearlySnapshot(int $year): void
    {
        try {
            // Get monthly data for the year
            $monthlyData = AnalyticsSnapshot::on($this->connection)
                ->where('type', 'monthly')
                ->where('year', $year)
                ->get();

            if ($monthlyData->isEmpty()) {
                Log::warning('No monthly data found for yearly snapshot', [
                    'year' => $year,
                ]);
                return;
            }

            $bestMonth = $monthlyData->sortByDesc('visitors')->first();
            $worstMonth = $monthlyData->sortBy('visitors')->first();

            $yearlyData = [
                'year' => $year,
                'visitors' => $monthlyData->sum('visitors'),
                'page_views' => $monthlyData->sum('page_views'),
                'sessions' => $monthlyData->sum('sessions'),
                'avg_monthly_visitors' => round($monthlyData->avg('visitors'), 2),
                'avg_monthly_page_views' => round($monthlyData->avg('page_views'), 2),
                'bounce_rate' => round($monthlyData->avg('bounce_rate'), 2),
                'avg_session_duration' => (int) round($monthlyData->avg('avg_session_duration')),
                'best_period' => $bestMonth ? Carbon::createFromDate($bestMonth->year, $bestMonth->month, 1) : null,
                'best_period_value' => $bestMonth ? $bestMonth->visitors : 0,
                'worst_period' => $worstMonth ? Carbon::createFromDate($worstMonth->year, $worstMonth->month, 1) : null,
                'worst_period_value' => $worstMonth ? $worstMonth->visitors : 0,
                'new_users' => $monthlyData->sum('new_users'),
                'returning_users' => $monthlyData->sum('returning_users'),
            ];

            // Compare with previous year
            $previousYear = AnalyticsSnapshot::on($this->connection)
                ->where('type', 'yearly')
                ->where('year', $year - 1)
                ->first();

            if ($previousYear) {
                $yearlyData['visitors_growth'] = $this->calculateGrowth(
                    $yearlyData['visitors'],
                    $previousYear->visitors
                );
                $yearlyData['page_views_growth'] = $this->calculateGrowth(
                    $yearlyData['page_views'],
                    $previousYear->page_views
                );
            }

            AnalyticsSnapshot::on($this->connection)->updateOrCreate(
                [
                    'type' => 'yearly',
                    'period_key' => (string) $year,
                ],
                $yearlyData
            );
        } catch (\Exception $e) {
            Log::error('Failed to create yearly snapshot', [
                'year' => $year,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Update real-time snapshot.
     */
    public function updateRealtimeSnapshot(array $data): void
    {
        try {
            AnalyticsSnapshot::on($this->connection)->updateOrCreate(
                [
                    'type' => 'realtime',
                    'period_key' => 'latest',
                ],
                [
                    'active_users' => $data['active_users'] ?? 0,
                    'page_views' => $data['page_views'] ?? 0,
                    'top_pages' => $data['top_pages'] ?? [],
                    'active_users_by_country' => $data['countries'] ?? [],
                    'active_users_by_device' => $data['devices'] ?? [],
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to update real-time snapshot', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Fetch hourly data from Google Analytics API.
     */
    protected function fetchHourlyData(string $date, int $hour): array
    {
        try {
            // Use dateHour dimension for accurate hourly filtering
            $response = $this->client->runReport(
                ['dateHour'], // dimensions - format: YYYYMMDDHH
                ['activeUsers', 'screenPageViews'], // metrics
                $date,
                $date
            );
            
            $visitors = 0;
            $page_views = 0;
            $active_users = 0;
            
            // Filter by hour from dateHour dimension
            $targetDateHour = $date . str_pad((string)$hour, 2, '0', STR_PAD_LEFT);
            $targetDateHourFormatted = str_replace('-', '', $targetDateHour);
            
            if (!empty($response)) {
                foreach ($response as $row) {
                    // Check if this row matches the target hour
                    $dateHour = $row['dimensions'][0] ?? '';
                    if (str_starts_with($dateHour, $targetDateHourFormatted)) {
                        if (isset($row['metrics'][0])) {
                            $active_users = (int) $row['metrics'][0];
                        }
                        if (isset($row['metrics'][1])) {
                            $page_views = (int) $row['metrics'][1];
                        }
                        break; // Found the hour, no need to continue
                    }
                }
            }
            
            return [
                'visitors' => $active_users,
                'page_views' => $page_views,
                'active_users' => $active_users,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to fetch hourly data from Google Analytics', [
                'date' => $date,
                'hour' => $hour,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'visitors' => 0,
                'page_views' => 0,
                'active_users' => 0,
            ];
        }
    }

    /**
     * Fetch daily data from Google Analytics API.
     */
    protected function fetchDailyData(string $date): array
    {
        try {
            // Fetch main metrics
            $response = $this->client->runReport(
                ['date'],
                [
                    'activeUsers',
                    'screenPageViews',
                    'sessions',
                    'bounceRate',
                    'averageSessionDuration',
                    'newUsers',
                    'engagedSessions',
                ],
                $date,
                $date
            );
            
            $data = [
                'visitors' => 0,
                'page_views' => 0,
                'sessions' => 0,
                'bounce_rate' => 0,
                'avg_session_duration' => 0,
                'new_users' => 0,
                'returning_users' => 0,
                'engaged_sessions' => 0,
                'devices' => [],
                'countries' => [],
                'browsers' => [],
                'top_pages' => [],
            ];
            
            if (!empty($response)) {
                $row = $response[0] ?? [];
                if (isset($row['metrics']) && is_array($row['metrics'])) {
                    $metrics = $row['metrics'];
                    // Metrics order: activeUsers, screenPageViews, sessions, bounceRate, averageSessionDuration, newUsers, engagedSessions
                    $data['visitors'] = isset($metrics[0]) ? (int) $metrics[0] : 0;
                    $data['page_views'] = isset($metrics[1]) ? (int) $metrics[1] : 0;
                    $data['sessions'] = isset($metrics[2]) ? (int) $metrics[2] : 0;
                    $data['bounce_rate'] = isset($metrics[3]) ? (float) ((float) $metrics[3] * 100) : 0.0; // Convert to percentage
                    $data['avg_session_duration'] = isset($metrics[4]) ? (int) round((float) $metrics[4]) : 0;
                    $data['new_users'] = isset($metrics[5]) ? (int) $metrics[5] : 0;
                    $data['engaged_sessions'] = isset($metrics[6]) ? (int) $metrics[6] : 0;
                    $data['returning_users'] = max(0, $data['visitors'] - $data['new_users']);
                }
            }
            
            // Fetch device breakdown
            try {
                $deviceResponse = $this->client->runReport(
                    ['deviceCategory'],
                    ['activeUsers'],
                    $date,
                    $date
                );
                
                foreach ($deviceResponse as $row) {
                    if (isset($row['dimensions'][0], $row['metrics'][0])) {
                        $data['devices'][$row['dimensions'][0]] = (int) $row['metrics'][0];
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Failed to fetch device breakdown', ['error' => $e->getMessage()]);
            }
            
            // Fetch country breakdown
            try {
                $countryResponse = $this->client->runReport(
                    ['country'],
                    ['activeUsers'],
                    $date,
                    $date
                );
                
                foreach ($countryResponse as $row) {
                    if (isset($row['dimensions'][0], $row['metrics'][0])) {
                        $data['countries'][$row['dimensions'][0]] = (int) $row['metrics'][0];
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Failed to fetch country breakdown', ['error' => $e->getMessage()]);
            }
            
            // Fetch browser breakdown
            try {
                $browserResponse = $this->client->runReport(
                    ['browser'],
                    ['activeUsers'],
                    $date,
                    $date
                );
                
                foreach ($browserResponse as $row) {
                    if (isset($row['dimensions'][0], $row['metrics'][0])) {
                        $data['browsers'][$row['dimensions'][0]] = (int) $row['metrics'][0];
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Failed to fetch browser breakdown', ['error' => $e->getMessage()]);
            }
            
            // Fetch top pages
            try {
                $pagesResponse = $this->client->runReport(
                    ['pagePath', 'pageTitle'],
                    ['screenPageViews', 'activeUsers', 'averageSessionDuration', 'bounceRate', 'entrances', 'exits'],
                    $date,
                    $date,
                    ['limit' => 50]
                );
                
                foreach ($pagesResponse as $row) {
                    if (isset($row['dimensions'][0])) {
                        $data['top_pages'][] = [
                            'path' => $row['dimensions'][0],
                            'title' => $row['dimensions'][1] ?? null,
                            'views' => (int) ($row['metrics'][0] ?? 0),
                            'unique_visitors' => (int) ($row['metrics'][1] ?? 0),
                            'avg_time' => (int) ($row['metrics'][2] ?? 0),
                            'bounce_rate' => (float) (($row['metrics'][3] ?? 0) * 100),
                            'entrances' => (int) ($row['metrics'][4] ?? 0),
                            'exits' => (int) ($row['metrics'][5] ?? 0),
                        ];
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Failed to fetch top pages', ['error' => $e->getMessage()]);
            }
            
            return $data;
        } catch (\Exception $e) {
            Log::error('Failed to fetch daily data from Google Analytics', [
                'date' => $date,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'visitors' => 0,
                'page_views' => 0,
                'sessions' => 0,
                'bounce_rate' => 0,
                'avg_session_duration' => 0,
                'new_users' => 0,
                'returning_users' => 0,
                'engaged_sessions' => 0,
                'devices' => [],
                'countries' => [],
                'browsers' => [],
                'top_pages' => [],
            ];
        }
    }

    /**
     * Fetch real-time data from Google Analytics API.
     */
    public function fetchRealtimeData(): array
    {
        try {
            $response = $this->client->runRealtimeReport(
                [], // dimensions
                ['activeUsers'] // metrics
            );
            
            $activeUsers = 0;
            if (!empty($response) && isset($response[0]['metrics'][0])) {
                $activeUsers = (int) $response[0]['metrics'][0];
            }
            
            return [
                'active_users' => $activeUsers,
                'page_views' => 0, // Not available in real-time
                'top_pages' => [],
                'countries' => [],
                'devices' => [],
            ];
        } catch (\Exception $e) {
            Log::error('Failed to fetch real-time data from Google Analytics', [
                'error' => $e->getMessage(),
            ]);
            
            return [
                'active_users' => 0,
                'page_views' => 0,
                'top_pages' => [],
                'countries' => [],
                'devices' => [],
            ];
        }
    }

    /**
     * Calculate growth percentage.
     */
    protected function calculateGrowth(float $current, float $previous): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }
}

