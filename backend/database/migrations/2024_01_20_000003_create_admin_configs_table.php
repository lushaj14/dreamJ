<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_configs', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->enum('type', ['string', 'integer', 'boolean', 'array', 'json'])->default('string');
            $table->enum('group', ['ads', 'growth', 'features', 'moderation', 'analytics', 'security', 'compliance'])->default('features');
            $table->text('description')->nullable();
            $table->json('validation_rules')->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_encrypted')->default(false);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index(['key']);
            $table->index(['group']);
            $table->index(['is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_configs');
    }
};