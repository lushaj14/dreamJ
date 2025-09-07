<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dream_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('image_url')->nullable();
            $table->string('template_style')->default('default'); // default, minimal, artistic
            $table->json('card_data'); // generated card content
            $table->string('privacy_level')->default('public'); // public, unlisted
            $table->integer('view_count')->default(0);
            $table->integer('like_count')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['slug']);
            $table->index(['user_id', 'created_at']);
            $table->index(['privacy_level', 'is_featured']);
            $table->index(['view_count']);
            $table->index(['like_count']);
            $table->index(['expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_cards');
    }
};