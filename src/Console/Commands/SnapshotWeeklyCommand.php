<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Shammaa\LaravelGoogleAnalytics\Services\SnapshotService;

class SnapshotWeeklyCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'analytics:snapshot weekly {--week-start=}';

    /**
     * The console command description.
     */
    protected $description = 'Create weekly analytics snapshot (aggregate from daily)';

    /**
     * Execute the console command.
     */
    public function handle(SnapshotService $snapshotService): int
    {
        $this->info('Creating weekly snapshot...');

        try {
            $weekStart = $this->option('week-start')
                ? Carbon::parse($this->option('week-start'))->startOfWeek()
                : Carbon::now()->subWeek()->startOfWeek(); // Last week

            $snapshotService->createWeeklySnapshot($weekStart);

            $this->info("Weekly snapshot created successfully for week starting {$weekStart->format('Y-m-d')}");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to create weekly snapshot: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}

