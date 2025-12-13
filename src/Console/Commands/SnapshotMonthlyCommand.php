<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Shammaa\LaravelGoogleAnalytics\Services\SnapshotService;

class SnapshotMonthlyCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'analytics:snapshot monthly {--month=} {--year=}';

    /**
     * The console command description.
     */
    protected $description = 'Create monthly analytics snapshot (aggregate from daily)';

    /**
     * Execute the console command.
     */
    public function handle(SnapshotService $snapshotService): int
    {
        $this->info('Creating monthly snapshot...');

        try {
            $year = $this->option('year') ? (int) $this->option('year') : Carbon::now()->subMonth()->year;
            $month = $this->option('month') ? (int) $this->option('month') : Carbon::now()->subMonth()->month;

            $monthDate = Carbon::createFromDate($year, $month, 1);
            $snapshotService->createMonthlySnapshot($monthDate);

            $this->info("Monthly snapshot created successfully for {$monthDate->format('F Y')}");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to create monthly snapshot: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}

