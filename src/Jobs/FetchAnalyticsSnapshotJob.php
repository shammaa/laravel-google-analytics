<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Shammaa\LaravelGoogleAnalytics\Services\SnapshotService;

class FetchAnalyticsSnapshotJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $type;
    protected ?string $date;
    protected ?int $hour;
    protected ?int $month;
    protected ?int $year;

    /**
     * Create a new job instance.
     */
    public function __construct(
        string $type,
        ?string $date = null,
        ?int $hour = null,
        ?int $month = null,
        ?int $year = null
    ) {
        $this->type = $type;
        $this->date = $date;
        $this->hour = $hour;
        $this->month = $month;
        $this->year = $year;
    }

    /**
     * Execute the job.
     */
    public function handle(SnapshotService $snapshotService): void
    {
        switch ($this->type) {
            case 'hourly':
                // For hourly, use current time or provided date/hour
                $dateTime = $this->date && $this->hour !== null
                    ? Carbon::parse($this->date)->setHour($this->hour)
                    : now();
                $snapshotService->createHourlySnapshot($dateTime);
                break;
            case 'daily':
                $date = $this->date ?? now()->subDay()->format('Y-m-d');
                $snapshotService->createDailySnapshot($date);
                break;
            case 'weekly':
                $weekStart = $this->date ? Carbon::parse($this->date) : now()->startOfWeek();
                $snapshotService->createWeeklySnapshot($weekStart);
                break;
            case 'monthly':
                $month = $this->month && $this->year
                    ? Carbon::create($this->year, $this->month, 1)
                    : now()->startOfMonth();
                $snapshotService->createMonthlySnapshot($month);
                break;
            case 'yearly':
                $year = $this->year ?? now()->year;
                $snapshotService->createYearlySnapshot($year);
                break;
        }
    }
}

