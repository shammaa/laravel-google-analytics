<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Shammaa\LaravelGoogleAnalytics\Services\SnapshotService;

class SnapshotHourlyCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'analytics:snapshot hourly {--date=} {--hour=}';

    /**
     * The console command description.
     */
    protected $description = 'Create hourly analytics snapshot';

    /**
     * Execute the console command.
     */
    public function handle(SnapshotService $snapshotService): int
    {
        $this->info('Creating hourly snapshot...');

        try {
            $dateTime = $this->getDateTime();
            $snapshotService->createHourlySnapshot($dateTime);

            $this->info("Hourly snapshot created successfully for {$dateTime->format('Y-m-d H:i')}");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to create hourly snapshot: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }

    /**
     * Get date time for snapshot.
     */
    protected function getDateTime(): Carbon
    {
        if ($date = $this->option('date')) {
            $dateTime = Carbon::parse($date);
        } else {
            $dateTime = now()->subHour(); // Previous hour
        }

        if ($hour = $this->option('hour')) {
            $dateTime->setTime((int) $hour, 0);
        }

        return $dateTime;
    }
}

