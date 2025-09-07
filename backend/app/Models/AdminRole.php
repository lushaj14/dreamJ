<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminRole extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'permissions',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get users with this role
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_admin_roles')
                    ->withPivot('assigned_at', 'assigned_by')
                    ->withTimestamps();
    }

    /**
     * Get audit logs for this role
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'resource_id')
                    ->where('resource_type', static::class);
    }

    /**
     * Check if role has specific permission
     */
    public function hasPermission(string $permission): bool
    {
        if (in_array('*', $this->permissions ?? [])) {
            return true;
        }

        return in_array($permission, $this->permissions ?? []);
    }

    /**
     * Check if role can perform action on resource
     */
    public function can(string $action, string $resource): bool
    {
        $permission = "{$resource}.{$action}";
        return $this->hasPermission($permission);
    }

    /**
     * Get all available permissions
     */
    public static function getAvailablePermissions(): array
    {
        return [
            // User Management
            'users.view' => 'View users',
            'users.create' => 'Create users',
            'users.edit' => 'Edit users',
            'users.delete' => 'Delete users',
            'users.ban' => 'Ban/unban users',
            'users.impersonate' => 'Impersonate users',

            // Role Management
            'roles.view' => 'View roles',
            'roles.create' => 'Create roles',
            'roles.edit' => 'Edit roles',
            'roles.delete' => 'Delete roles',
            'roles.assign' => 'Assign roles to users',

            // Community Moderation
            'community.moderate' => 'Moderate community posts',
            'community.view_reports' => 'View community reports',
            'community.ban_users' => 'Ban users from community',
            'community.delete_posts' => 'Delete community posts',

            // Ads Management
            'ads.configure' => 'Configure ad placements',
            'ads.view_analytics' => 'View ad analytics',
            'ads.manage_providers' => 'Manage ad providers',

            // Growth & Analytics
            'growth.configure' => 'Configure growth settings',
            'analytics.view' => 'View analytics dashboards',
            'analytics.export' => 'Export analytics data',

            // System Management
            'system.settings' => 'Manage system settings',
            'system.maintenance' => 'Toggle maintenance mode',
            'system.feature_flags' => 'Manage feature flags',

            // Audit & Compliance
            'audit.view' => 'View audit logs',
            'audit.export' => 'Export audit logs',
            'compliance.export_data' => 'Export user data (GDPR)',
            'compliance.delete_data' => 'Delete user data (GDPR)',
        ];
    }

    /**
     * Scope query to active roles
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}