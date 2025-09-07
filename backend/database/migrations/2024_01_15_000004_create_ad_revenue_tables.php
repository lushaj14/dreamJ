<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Daily revenue aggregation
        Schema::create('ad_revenue_daily', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->decimal('total_revenue', 12, 6)->default(0);
            $table->integer('total_impressions')->default(0);
            $table->integer('total_clicks')->default(0);
            $table->decimal('average_ecpm', 8, 4)->default(0);
            $table->decimal('fill_rate', 5, 2)->default(0);
            $table->integer('unique_users')->default(0);
            $table->timestamps();

            $table->index(['date', 'total_revenue']);
        });

        // Revenue by ad provider
        Schema::create('ad_revenue_by_provider', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->index();
            $table->date('date')->index();
            $table->decimal('revenue', 10, 6)->default(0);
            $table->integer('impressions')->default(0);
            $table->integer('clicks')->default(0);
            $table->decimal('ecpm', 8, 4)->default(0);
            $table->decimal('ctr', 5, 2)->default(0);
            $table->decimal('fill_rate', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['provider', 'date']);
            $table->index(['date', 'revenue']);
        });

        // User frequency tracking for capping
        Schema::create('user_ad_frequency', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('placement')->index();
            $table->date('date')->index();
            $table->integer('impression_count')->default(0);
            $table->integer('click_count')->default(0);
            $table->timestamp('last_shown_at')->nullable();
            $table->integer('consecutive_count')->default(0); // for burnout detection
            $table->timestamp('cooldown_until')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'placement', 'date']);
            $table->index(['user_id', 'date']);
            $table->index(['placement', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_ad_frequency');
        Schema::dropIfExists('ad_revenue_by_provider');
        Schema::dropIfExists('ad_revenue_daily');
    }
};