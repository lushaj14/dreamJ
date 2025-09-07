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
        Schema::create('ad_events', function (Blueprint $table) {
            $table->id();
            $table->string('type')->index(); // impression, click, close, reward, error, etc.
            $table->string('ad_type')->index(); // banner, native, interstitial, rewarded, house
            $table->string('placement')->index(); // specific placement identifier
            $table->string('provider')->nullable()->index(); // admob, ironsource, etc.
            $table->bigInteger('timestamp')->index(); // original event timestamp
            $table->string('session_id')->index();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('user_ip')->nullable(); // hashed for privacy
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable(); // additional event data
            $table->decimal('revenue', 10, 6)->nullable()->index(); // ad revenue
            $table->decimal('ecpm', 8, 4)->nullable()->index(); // effective CPM
            $table->string('app_version', 20)->nullable();
            $table->string('device_type', 20)->default('mobile');
            $table->timestamp('processed_at')->nullable()->index();
            $table->timestamps();

            // Indexes for common queries
            $table->index(['user_id', 'created_at']);
            $table->index(['type', 'created_at']);
            $table->index(['placement', 'created_at']);
            $table->index(['provider', 'created_at']);
            $table->index(['session_id', 'timestamp']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ad_events');
    }
};