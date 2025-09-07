<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('reactable'); // community_posts, share_cards, etc.
            $table->string('type'); // like, love, insightful, helpful, etc.
            $table->timestamps();

            $table->unique(['user_id', 'reactable_id', 'reactable_type', 'type'], 'reactions_unique');
            // morphs() already creates index for reactable_type and reactable_id
            $table->index(['type']);
            $table->index(['user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
    }
};