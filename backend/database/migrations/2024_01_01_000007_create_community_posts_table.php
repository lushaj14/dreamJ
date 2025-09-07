<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dream_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->default('discussion'); // discussion, question, interpretation
            $table->string('title');
            $table->text('content');
            $table->json('tags')->nullable();
            $table->string('status')->default('published'); // draft, published, hidden, flagged
            $table->integer('view_count')->default(0);
            $table->integer('like_count')->default(0);
            $table->integer('comment_count')->default(0);
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index(['type', 'status']);
            $table->index(['published_at', 'is_pinned', 'is_featured']);
            $table->index(['like_count']);
            $table->index(['view_count']);
            // $table->index('tags', null, 'gin'); // Requires JSONB column
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_posts');
    }
};