<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // yearly, monthly, weekly, trends
            $table->string('period'); // 2024, 2024-01, 2024-W01, custom
            $table->json('data'); // computed insights data
            $table->json('metadata')->nullable(); // computation metadata
            $table->timestamp('computed_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'type', 'period']);
            $table->index(['user_id', 'type']);
            $table->index(['computed_at']);
            $table->index(['expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insights');
    }
};