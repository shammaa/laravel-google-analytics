<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Shammaa\LaravelGoogleAnalytics\Services\SnapshotService;

class SnapshotDailyCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'analytics:snapshot daily {--date=}';

    /**
     * The console command description.
     */
    protected $description = 'Create daily analytics snapshot';

    /**
     * Execute the console command.
     */
    public function handle(SnapshotService $snapshotService): int
    {
        if (!config('analytics.storage.enabled', true)) {
            $this->warn('Analytics storage is disabled. Enable it in config/analytics.php');
            return Command::FAILURE;
        }

        $this->info('Creating daily snapshot...');

        try {
            $date = $this->option('date') 
                ? Carbon::parse($this->option('date'))->format('Y-m-d')
                : Carbon::yesterday()->format('Y-m-d'); // Yesterday

            $this->info("Fetching data for {$date}...");
            $snapshotService->createDailySnapshot($date);

            $this->info("✓ Daily snapshot created successfully for {$date}");

            return Command::SUCCESS;
        } catch (\InvalidArgumentException $e) {
            $this->error("Invalid input: {$e->getMessage()}");
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error("Failed to create daily snapshot: {$e->getMessage()}");
            if ($this->option('verbose')) {
                $this->error($e->getTraceAsString());
            }
            return Command::FAILURE;
        }
    }
}

