<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider'); // stripe, appstore, googleplay
            $table->string('provider_subscription_id')->unique();
            $table->string('provider_customer_id')->nullable();
            $table->string('plan'); // premium_monthly, premium_yearly
            $table->string('status'); // active, canceled, expired, pending
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3);
            $table->timestamp('current_period_start');
            $table->timestamp('current_period_end');
            $table->timestamp('canceled_at')->nullable();
            $table->json('provider_data')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index(['provider', 'provider_subscription_id']);
            $table->index(['current_period_end']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};