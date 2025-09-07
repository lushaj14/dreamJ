<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            // Rename columns to match AuditLog model
            $table->renameColumn('event', 'action');
            $table->renameColumn('auditable_type', 'resource_type');
            $table->renameColumn('auditable_id', 'resource_id');
            
            // Add new columns
            $table->json('resource_data')->nullable()->after('resource_id');
            $table->string('session_id')->nullable()->after('user_agent');
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('low')->after('context');
            $table->json('tags')->nullable()->after('severity');
            
            // Drop url column as it's not needed for admin audit
            $table->dropColumn('url');
            $table->dropColumn('user_type');
            
            // Add new indexes
            $table->index(['action']);
            $table->index(['severity']);
            $table->index(['session_id']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            // Reverse the changes
            $table->renameColumn('action', 'event');
            $table->renameColumn('resource_type', 'auditable_type');
            $table->renameColumn('resource_id', 'auditable_id');
            
            $table->dropColumn(['resource_data', 'session_id', 'severity', 'tags']);
            $table->text('url')->nullable();
            $table->string('user_type')->nullable();
            
            $table->dropIndex(['action']);
            $table->dropIndex(['severity']);
            $table->dropIndex(['session_id']);
        });
    }
};