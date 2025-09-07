<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dreams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('content');
            $table->string('mood_before')->nullable(); // happy, sad, anxious, etc.
            $table->string('mood_after')->nullable();
            $table->integer('sleep_quality')->nullable(); // 1-10 scale
            $table->json('tags')->nullable(); // user-defined tags
            $table->boolean('is_lucid')->default(false);
            $table->boolean('is_nightmare')->default(false);
            $table->boolean('is_recurring')->default(false);
            $table->timestamp('recorded_at');
            $table->date('dream_date');
            $table->string('privacy_level')->default('private'); // private, shared, public
            $table->boolean('analysis_requested')->default(false);
            $table->boolean('analysis_completed')->default(false);
            $table->timestamp('analysis_requested_at')->nullable();
            $table->timestamp('analysis_completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'recorded_at']);
            $table->index(['user_id', 'dream_date']);
            $table->index(['privacy_level']);
            $table->index(['analysis_requested', 'analysis_completed']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dreams');
    }
};