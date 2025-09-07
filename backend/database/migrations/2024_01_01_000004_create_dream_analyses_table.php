<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Enable pgvector extension (commented out - install pgvector first)
        // DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

        Schema::create('dream_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dream_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ai_provider'); // openai, anthropic, vertex
            $table->string('ai_model')->nullable();
            $table->text('summary');
            $table->json('emotions'); // array of emotions with scores
            $table->json('symbols'); // array of symbols with interpretations
            $table->json('themes'); // array of themes
            $table->json('probability_map'); // confidence scores for different interpretations
            $table->json('cautions')->nullable(); // potential psychological concerns
            $table->json('suggestions')->nullable(); // recommendations
            // $table->vector('embedding', 1536)->nullable(); // OpenAI ada-002 dimensions - pgvector required
            $table->json('embedding')->nullable(); // Temporarily use JSON until pgvector is installed
            $table->decimal('confidence_score', 3, 2)->nullable(); // 0.00-1.00
            $table->integer('processing_time_ms')->nullable();
            $table->json('raw_response')->nullable(); // full AI response for debugging
            $table->timestamps();

            $table->index(['dream_id']);
            $table->index(['user_id', 'created_at']);
            $table->index(['ai_provider']);
            $table->index(['confidence_score']);
            
            // GIN index for JSONB fields (commented out - requires JSONB columns)
            // $table->index('emotions', null, 'gin');
            // $table->index('symbols', null, 'gin');
            // $table->index('themes', null, 'gin');
            
            // Vector index for similarity search (commented out - requires pgvector)
            // DB::statement('CREATE INDEX dream_analyses_embedding_idx ON dream_analyses USING ivfflat (embedding vector_cosine_ops) WITH (lists = 100)');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dream_analyses');
    }
};