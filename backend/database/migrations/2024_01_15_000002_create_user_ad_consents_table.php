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
        Schema::create('user_ad_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->onDelete('cascade');
            $table->boolean('gdpr_consent')->nullable(); // null = not applicable
            $table->boolean('ccpa_consent')->nullable(); // null = not applicable
            $table->enum('att_status', ['not_determined', 'restricted', 'denied', 'authorized'])->nullable();
            $table->text('consent_string')->nullable(); // IAB consent string
            $table->string('version', 10)->default('1.0.0'); // consent version
            $table->json('metadata')->nullable(); // additional consent data
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            // Indexes for analytics
            $table->index(['gdpr_consent', 'created_at']);
            $table->index(['ccpa_consent', 'created_at']);
            $table->index(['att_status', 'created_at']);
            $table->index(['version', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_ad_consents');
    }
};