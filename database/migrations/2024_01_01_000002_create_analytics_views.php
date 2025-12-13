<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Daily View
        DB::statement("
            CREATE VIEW analytics_daily_view AS
            SELECT 
                id,
                period_start as date,
                visitors,
                page_views,
                sessions,
                bounce_rate,
                avg_session_duration,
                new_users,
                returning_users,
                engaged_sessions,
                device_breakdown,
                country_breakdown,
                browser_breakdown,
                created_at,
                updated_at
            FROM analytics_snapshots
            WHERE type = 'daily'
        ");

        // Hourly View
        DB::statement("
            CREATE VIEW analytics_hourly_view AS
            SELECT 
                id,
                period_start as date,
                hour,
                visitors,
                page_views,
                active_users,
                created_at
            FROM analytics_snapshots
            WHERE type = 'hourly'
        ");

        // Weekly View
        DB::statement("
            CREATE VIEW analytics_weekly_view AS
            SELECT 
                id,
                period_start as week_start,
                period_end as week_end,
                year,
                week_number,
                visitors,
                page_views,
                sessions,
                bounce_rate as avg_bounce_rate,
                avg_session_duration,
                new_users,
                returning_users,
                visitors_growth,
                created_at,
                updated_at
            FROM analytics_snapshots
            WHERE type = 'weekly'
        ");

        // Monthly View
        DB::statement("
            CREATE VIEW analytics_monthly_view AS
            SELECT 
                id,
                year,
                month,
                month_name,
                days_count,
                visitors,
                page_views,
                sessions,
                avg_daily_visitors,
                avg_daily_page_views,
                bounce_rate as avg_bounce_rate,
                avg_session_duration,
                best_period as best_day,
                best_period_value as best_day_visitors,
                worst_period as worst_day,
                worst_period_value as worst_day_visitors,
                new_users,
                returning_users,
                visitors_growth,
                page_views_growth,
                created_at,
                updated_at
            FROM analytics_snapshots
            WHERE type = 'monthly'
        ");

        // Yearly View
        DB::statement("
            CREATE VIEW analytics_yearly_view AS
            SELECT 
                id,
                year,
                visitors as total_visitors,
                page_views as total_page_views,
                sessions as total_sessions,
                avg_monthly_visitors,
                avg_monthly_page_views,
                bounce_rate as avg_bounce_rate,
                avg_session_duration,
                best_period as best_month,
                best_period_value as best_month_visitors,
                worst_period as worst_month,
                worst_period_value as worst_month_visitors,
                new_users as total_new_users,
                returning_users as total_returning_users,
                visitors_growth,
                page_views_growth,
                created_at,
                updated_at
            FROM analytics_snapshots
            WHERE type = 'yearly'
        ");

        // Top Pages View
        DB::statement("
            CREATE VIEW analytics_top_pages_view AS
            SELECT 
                id,
                period_start as date,
                page_path,
                page_title,
                page_views,
                unique_visitors,
                avg_time_on_page,
                bounce_rate,
                entrances,
                exits,
                created_at
            FROM analytics_snapshots
            WHERE type = 'top_page'
        ");

        // Realtime View - Get latest realtime snapshot
        // Note: We can't use LIMIT in some databases' views, so we'll handle ordering in Model
        DB::statement("
            CREATE VIEW analytics_realtime_view AS
            SELECT 
                id,
                active_users,
                page_views as current_page_views,
                top_pages,
                active_users_by_country,
                active_users_by_device,
                updated_at as last_updated_at,
                created_at
            FROM analytics_snapshots
            WHERE type = 'realtime'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS analytics_daily_view');
        DB::statement('DROP VIEW IF EXISTS analytics_hourly_view');
        DB::statement('DROP VIEW IF EXISTS analytics_weekly_view');
        DB::statement('DROP VIEW IF EXISTS analytics_monthly_view');
        DB::statement('DROP VIEW IF EXISTS analytics_yearly_view');
        DB::statement('DROP VIEW IF EXISTS analytics_top_pages_view');
        DB::statement('DROP VIEW IF EXISTS analytics_realtime_view');
    }
};

