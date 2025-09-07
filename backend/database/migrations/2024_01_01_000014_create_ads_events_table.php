<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ads_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('event_type'); // impression, click, conversion
            $table->string('ad_unit_id');
            $table->string('ad_network')->nullable(); // admob, facebook, etc.
            $table->string('placement'); // banner, interstitial, rewarded
            $table->decimal('revenue', 10, 4)->nullable();
            $table->string('currency', 3)->nullable();
            $table->json('event_data')->nullable(); // additional event data
            $table->string('session_id')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'event_type']);
            $table->index(['ad_unit_id', 'event_type']);
            $table->index(['created_at']);
            $table->index(['session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ads_events');
    }
};