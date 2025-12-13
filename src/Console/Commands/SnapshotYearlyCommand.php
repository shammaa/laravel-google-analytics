<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Shammaa\LaravelGoogleAnalytics\Services\SnapshotService;

class SnapshotYearlyCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'analytics:snapshot yearly {--year=}';

    /**
     * The console command description.
     */
    protected $description = 'Create yearly analytics snapshot (aggregate from monthly)';

    /**
     * Execute the console command.
     */
    public function handle(SnapshotService $snapshotService): int
    {
        $this->info('Creating yearly snapshot...');

        try {
            $year = $this->option('year') 
                ? (int) $this->option('year')
                : Carbon::now()->subYear()->year; // Last year

            $snapshotService->createYearlySnapshot($year);

            $this->info("Yearly snapshot created successfully for year {$year}");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to create yearly snapshot: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}

