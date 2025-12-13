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
        // Create aggregated daily views table (lightweight - only aggregated data)
        Schema::create('article_view_stats', function (Blueprint $table) {
            $table->id();
            $table->string('viewable_type');
            $table->unsignedBigInteger('viewable_id');
            $table->date('date')->index();
            $table->integer('total_views')->default(0);
            $table->integer('mobile_views')->default(0);
            $table->integer('desktop_views')->default(0);
            $table->integer('tablet_views')->default(0);
            $table->integer('bot_views')->default(0);
            $table->json('country_breakdown')->nullable(); // {country_code: count}
            $table->json('referer_breakdown')->nullable(); // {domain: count}
            $table->timestamps();

            // Indexes
            $table->index(['viewable_type', 'viewable_id', 'date']);
            $table->index(['viewable_type', 'viewable_id']);
            $table->index('date');
            
            // Unique constraint
            $table->unique(['viewable_type', 'viewable_id', 'date'], 'unique_article_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('article_view_stats');
    }
};

