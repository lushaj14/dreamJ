<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // openai, anthropic, vertex
            $table->string('model');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->json('config')->nullable(); // provider-specific config
            $table->integer('request_count')->default(0);
            $table->integer('error_count')->default(0);
            $table->decimal('average_response_time', 8, 2)->nullable(); // milliseconds
            $table->decimal('success_rate', 5, 2)->default(100.00); // percentage
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'is_default']);
            $table->index(['success_rate']);
            $table->index(['last_used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_providers');
    }
};