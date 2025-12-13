<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Main table - stores all snapshots
        Schema::create('analytics_snapshots', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['hourly', 'daily', 'weekly', 'monthly', 'yearly', 'top_page', 'realtime'])->index();
            $table->date('period_start')->nullable()->index();
            $table->date('period_end')->nullable()->index();
            $table->string('period_key', 100)->nullable()->index(); // For unique constraints per type
            
            // Common metrics (stored as columns for fast queries)
            $table->integer('visitors')->default(0);
            $table->integer('page_views')->default(0);
            $table->integer('sessions')->default(0);
            $table->integer('active_users')->default(0);
            $table->decimal('bounce_rate', 5, 2)->nullable();
            $table->integer('avg_session_duration')->nullable();
            $table->integer('new_users')->default(0);
            $table->integer('returning_users')->default(0);
            $table->integer('engaged_sessions')->default(0);
            
            // Aggregated metrics (for weekly/monthly/yearly)
            $table->decimal('avg_daily_visitors', 8, 2)->nullable();
            $table->decimal('avg_daily_page_views', 8, 2)->nullable();
            $table->decimal('avg_monthly_visitors', 10, 2)->nullable();
            $table->decimal('avg_monthly_page_views', 10, 2)->nullable();
            $table->decimal('visitors_growth', 5, 2)->nullable();
            $table->decimal('page_views_growth', 5, 2)->nullable();
            
            // Period details (for weekly/monthly/yearly)
            $table->year('year')->nullable()->index();
            $table->tinyInteger('month')->nullable()->index();
            $table->string('month_name', 20)->nullable();
            $table->tinyInteger('week_number')->nullable()->index();
            $table->tinyInteger('hour')->nullable()->index();
            $table->tinyInteger('days_count')->nullable();
            
            // Best/Worst periods
            $table->date('best_period')->nullable();
            $table->integer('best_period_value')->nullable();
            $table->date('worst_period')->nullable();
            $table->integer('worst_period_value')->nullable();
            
            // Top page specific fields
            $table->string('page_path', 500)->nullable()->index();
            $table->string('page_title', 500)->nullable();
            $table->integer('unique_visitors')->default(0);
            $table->integer('avg_time_on_page')->nullable();
            $table->integer('entrances')->default(0);
            $table->integer('exits')->default(0);
            
            // Breakdown data (JSON for flexible structure)
            $table->json('device_breakdown')->nullable();
            $table->json('country_breakdown')->nullable();
            $table->json('browser_breakdown')->nullable();
            $table->json('top_pages')->nullable(); // For realtime
            $table->json('active_users_by_country')->nullable();
            $table->json('active_users_by_device')->nullable();
            $table->json('metrics_data')->nullable(); // Any additional metrics
            
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            
            // Indexes for performance
            $table->index(['type', 'period_start']);
            $table->index(['type', 'period_end']);
            $table->index(['type', 'year', 'month']);
            $table->index(['type', 'year', 'week_number']);
            $table->unique(['type', 'period_key']); // Prevent duplicates
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analytics_snapshots');
        // Drop views
        DB::statement('DROP VIEW IF EXISTS analytics_daily_view');
        DB::statement('DROP VIEW IF EXISTS analytics_hourly_view');
        DB::statement('DROP VIEW IF EXISTS analytics_weekly_view');
        DB::statement('DROP VIEW IF EXISTS analytics_monthly_view');
        DB::statement('DROP VIEW IF EXISTS analytics_yearly_view');
        DB::statement('DROP VIEW IF EXISTS analytics_top_pages_view');
        DB::statement('DROP VIEW IF EXISTS analytics_realtime_view');
    }
};

