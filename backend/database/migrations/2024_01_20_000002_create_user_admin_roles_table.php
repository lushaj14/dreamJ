<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_admin_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_role_id')->constrained()->cascadeOnDelete();
            $table->timestamp('assigned_at');
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'admin_role_id']);
            $table->index(['user_id']);
            $table->index(['admin_role_id']);
            $table->index(['assigned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_admin_roles');
    }
};