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
        Schema::create('user_ad_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->date('date')->index();
            $table->integer('impressions')->default(0);
            $table->integer('clicks')->default(0);
            $table->integer('rewards')->default(0);
            $table->decimal('revenue', 10, 6)->default(0);
            $table->decimal('ctr', 5, 2)->default(0); // click-through rate
            $table->decimal('arpu', 8, 4)->default(0); // average revenue per user
            $table->integer('session_count')->default(0);
            $table->integer('avg_session_duration')->default(0); // seconds
            $table->timestamps();

            // Unique constraint on user and date
            $table->unique(['user_id', 'date']);

            // Indexes for analytics queries
            $table->index(['date', 'revenue']);
            $table->index(['date', 'impressions']);
            $table->index(['user_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_ad_metrics');
    }
};