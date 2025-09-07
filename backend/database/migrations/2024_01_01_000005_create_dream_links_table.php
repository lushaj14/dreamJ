<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dream_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dream_id')->constrained()->cascadeOnDelete();
            $table->foreignId('linked_dream_id')->constrained('dreams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('similarity_score', 5, 4); // 0.0000-1.0000
            $table->string('similarity_type'); // semantic, symbolic, thematic, temporal
            $table->json('similarity_details')->nullable(); // specific matching elements
            $table->string('link_reason')->nullable(); // why these dreams are linked
            $table->boolean('is_verified')->default(false); // user confirmed the link
            $table->timestamps();

            $table->index(['dream_id', 'similarity_score']);
            $table->index(['user_id', 'similarity_score']);
            $table->index(['similarity_type']);
            $table->unique(['dream_id', 'linked_dream_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dream_links');
    }
};