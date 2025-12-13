<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Carbon\Carbon;
use Shammaa\LaravelGoogleAnalytics\Services\SnapshotService;
use Shammaa\LaravelGoogleAnalytics\Services\CacheService;

class AnalyticsSnapshotController extends Controller
{
    protected SnapshotService $snapshotService;
    protected CacheService $cacheService;

    public function __construct(SnapshotService $snapshotService, CacheService $cacheService)
    {
        $this->snapshotService = $snapshotService;
        $this->cacheService = $cacheService;
    }

    /**
     * Create hourly snapshot.
     */
    public function createHourly(Request $request): JsonResponse
    {
        if (!config('analytics.storage.enabled', true)) {
            return response()->json([
                'success' => false,
                'message' => 'Analytics storage is disabled. Enable it in config/analytics.php',
            ], 400);
        }

        try {
            $date = $request->input('date');
            $hour = $request->input('hour');

            $dateTime = $date 
                ? Carbon::parse($date)
                : now()->subHour(); // Previous hour

            if ($hour !== null) {
                $dateTime->setTime((int) $hour, 0);
            }

            $this->snapshotService->createHourlySnapshot($dateTime);

            // Clear relevant cache
            $this->cacheService->forget('hourly', 'visitors_today');
            $this->cacheService->forget('hourly', 'page_views_today');

            return response()->json([
                'success' => true,
                'message' => "Hourly snapshot created successfully for {$dateTime->format('Y-m-d H:i')}",
                'data' => [
                    'date' => $dateTime->format('Y-m-d'),
                    'hour' => $dateTime->format('H'),
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => "Invalid input: {$e->getMessage()}",
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Failed to create hourly snapshot: {$e->getMessage()}",
            ], 500);
        }
    }

    /**
     * Create daily snapshot.
     */
    public function createDaily(Request $request): JsonResponse
    {
        if (!config('analytics.storage.enabled', true)) {
            return response()->json([
                'success' => false,
                'message' => 'Analytics storage is disabled. Enable it in config/analytics.php',
            ], 400);
        }

        try {
            $date = $request->input('date', Carbon::yesterday()->format('Y-m-d'));

            // Validate date format
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new \InvalidArgumentException("Invalid date format: {$date}. Expected format: YYYY-MM-DD");
            }

            $this->snapshotService->createDailySnapshot($date);

            // Clear relevant cache
            $this->cacheService->forget('daily', "visitors_{$date}");
            $this->cacheService->forget('daily', "page_views_{$date}");
            $this->cacheService->forget('daily', "sessions_{$date}");
            $this->cacheService->forget('daily', "bounce_rate_{$date}");

            return response()->json([
                'success' => true,
                'message' => "Daily snapshot created successfully for {$date}",
                'data' => [
                    'date' => $date,
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => "Invalid input: {$e->getMessage()}",
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Failed to create daily snapshot: {$e->getMessage()}",
            ], 500);
        }
    }

    /**
     * Create weekly snapshot.
     */
    public function createWeekly(Request $request): JsonResponse
    {
        if (!config('analytics.storage.enabled', true)) {
            return response()->json([
                'success' => false,
                'message' => 'Analytics storage is disabled. Enable it in config/analytics.php',
            ], 400);
        }

        try {
            $weekStart = $request->input('week_start')
                ? Carbon::parse($request->input('week_start'))->startOfWeek()
                : Carbon::now()->subWeek()->startOfWeek(); // Last week

            $this->snapshotService->createWeeklySnapshot($weekStart);

            // Clear relevant cache
            $this->cacheService->clear();

            return response()->json([
                'success' => true,
                'message' => "Weekly snapshot created successfully for week starting {$weekStart->format('Y-m-d')}",
                'data' => [
                    'week_start' => $weekStart->format('Y-m-d'),
                    'week_end' => $weekStart->copy()->endOfWeek()->format('Y-m-d'),
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => "Invalid input: {$e->getMessage()}",
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Failed to create weekly snapshot: {$e->getMessage()}",
            ], 500);
        }
    }

    /**
     * Create monthly snapshot.
     */
    public function createMonthly(Request $request): JsonResponse
    {
        if (!config('analytics.storage.enabled', true)) {
            return response()->json([
                'success' => false,
                'message' => 'Analytics storage is disabled. Enable it in config/analytics.php',
            ], 400);
        }

        try {
            $year = $request->input('year', Carbon::now()->subMonth()->year);
            $month = $request->input('month', Carbon::now()->subMonth()->month);

            if ($year < 2000 || $year > 2100) {
                throw new \InvalidArgumentException("Invalid year: {$year}");
            }

            if ($month < 1 || $month > 12) {
                throw new \InvalidArgumentException("Invalid month: {$month}. Must be between 1 and 12");
            }

            $monthDate = Carbon::createFromDate((int) $year, (int) $month, 1);
            $this->snapshotService->createMonthlySnapshot($monthDate);

            // Clear relevant cache
            $this->cacheService->clear();

            return response()->json([
                'success' => true,
                'message' => "Monthly snapshot created successfully for {$monthDate->format('F Y')}",
                'data' => [
                    'year' => $year,
                    'month' => $month,
                    'month_name' => $monthDate->format('F'),
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => "Invalid input: {$e->getMessage()}",
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Failed to create monthly snapshot: {$e->getMessage()}",
            ], 500);
        }
    }

    /**
     * Create yearly snapshot.
     */
    public function createYearly(Request $request): JsonResponse
    {
        if (!config('analytics.storage.enabled', true)) {
            return response()->json([
                'success' => false,
                'message' => 'Analytics storage is disabled. Enable it in config/analytics.php',
            ], 400);
        }

        try {
            $year = $request->input('year', Carbon::now()->subYear()->year);

            if ($year < 2000 || $year > 2100) {
                throw new \InvalidArgumentException("Invalid year: {$year}");
            }

            $this->snapshotService->createYearlySnapshot((int) $year);

            // Clear relevant cache
            $this->cacheService->clear();

            return response()->json([
                'success' => true,
                'message' => "Yearly snapshot created successfully for year {$year}",
                'data' => [
                    'year' => $year,
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => "Invalid input: {$e->getMessage()}",
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Failed to create yearly snapshot: {$e->getMessage()}",
            ], 500);
        }
    }

    /**
     * Update real-time snapshot.
     */
    public function updateRealtime(): JsonResponse
    {
        if (!config('analytics.realtime.enabled', true)) {
            return response()->json([
                'success' => false,
                'message' => 'Real-time analytics is disabled',
            ], 400);
        }

        try {
            $data = $this->snapshotService->fetchRealtimeData();
            $this->snapshotService->updateRealtimeSnapshot($data);

            // Clear real-time cache
            $this->cacheService->forget('realtime', 'active_users');

            return response()->json([
                'success' => true,
                'message' => 'Real-time snapshot updated successfully',
                'data' => [
                    'active_users' => $data['active_users'] ?? 0,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Failed to update real-time snapshot: {$e->getMessage()}",
            ], 500);
        }
    }

    /**
     * Clear analytics cache.
     */
    public function clearCache(): JsonResponse
    {
        try {
            $this->cacheService->clear();

            return response()->json([
                'success' => true,
                'message' => 'Analytics cache cleared successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Failed to clear cache: {$e->getMessage()}",
            ], 500);
        }
    }

    /**
     * Check workers status (schedule:work and queue:work).
     * 
     * Note: This only checks status - it doesn't start the workers.
     * Workers must be started via Supervisor or terminal.
     */
    public function workersStatus(): JsonResponse
    {
        try {
            $scheduleRunning = false;
            $queueRunning = false;

            // Check if schedule:work is running
            if (function_exists('exec')) {
                $scheduleCheck = @exec('pgrep -f "schedule:work"');
                $scheduleRunning = !empty($scheduleCheck);
            }

            // Check if queue:work is running
            if (function_exists('exec')) {
                $queueCheck = @exec('pgrep -f "queue:work"');
                $queueRunning = !empty($queueCheck);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'schedule_work' => [
                        'running' => $scheduleRunning,
                        'status' => $scheduleRunning ? 'Running ✅' : 'Not Running ❌',
                        'message' => $scheduleRunning 
                            ? 'Scheduler is running' 
                            : 'Scheduler is not running. Please start it via Supervisor or terminal.',
                    ],
                    'queue_work' => [
                        'running' => $queueRunning,
                        'status' => $queueRunning ? 'Running ✅' : 'Not Running ❌',
                        'message' => $queueRunning 
                            ? 'Queue worker is running' 
                            : 'Queue worker is not running. Please start it via Supervisor or terminal.',
                    ],
                    'all_running' => $scheduleRunning && $queueRunning,
                ],
                'message' => $scheduleRunning && $queueRunning 
                    ? 'All workers are running!' 
                    : 'Some workers are not running. Please check Supervisor configuration.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Failed to check workers status: {$e->getMessage()}",
            ], 500);
        }
    }
}

