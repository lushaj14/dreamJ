<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('timezone')->default('Europe/Istanbul');
            $table->string('locale')->default('tr');
            $table->json('preferences')->nullable();
            $table->json('profile')->nullable(); // age_range, interests, etc.
            $table->boolean('privacy_consents_given')->default(false);
            $table->timestamp('privacy_consents_at')->nullable();
            $table->boolean('marketing_consents_given')->default(false);
            $table->timestamp('marketing_consents_at')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->string('subscription_status')->default('free');
            $table->timestamp('subscription_ends_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['email']);
            $table->index(['subscription_status']);
            $table->index(['last_active_at']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};