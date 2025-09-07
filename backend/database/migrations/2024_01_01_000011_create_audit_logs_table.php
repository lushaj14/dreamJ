<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_type')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event'); // created, updated, deleted, viewed, etc.
            $table->morphs('auditable'); // the model being audited
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('url')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('context')->nullable(); // additional context data
            $table->timestamps();

            // morphs() already creates index for auditable_type and auditable_id
            $table->index(['user_id', 'event']);
            $table->index(['event']);
            $table->index(['created_at']);
            $table->index(['ip_address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};