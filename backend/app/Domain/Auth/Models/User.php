<?php

namespace App\Domain\Auth\Models;

use App\Domain\Analysis\Models\DreamAnalysis;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Community\Models\CommunityPost;
use App\Domain\Dreams\Models\Dream;
use App\Domain\Insights\Models\Insight;
use App\Models\AdminRole;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, LogsActivity;

    protected $fillable = [
        'name',
        'email',
        'password',
        'timezone',
        'locale',
        'preferences',
        'profile',
        'privacy_consents_given',
        'privacy_consents_at',
        'marketing_consents_given',
        'marketing_consents_at',
        'last_active_at',
        'subscription_status',
        'subscription_ends_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'preferences' => 'array',
        'profile' => 'array',
        'privacy_consents_given' => 'boolean',
        'privacy_consents_at' => 'datetime',
        'marketing_consents_given' => 'boolean',
        'marketing_consents_at' => 'datetime',
        'last_active_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
    ];

    // Relationships
    public function dreams(): HasMany
    {
        return $this->hasMany(Dream::class);
    }

    public function dreamAnalyses(): HasMany
    {
        return $this->hasMany(DreamAnalysis::class);
    }

    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', 'active')
            ->orderBy('current_period_end', 'desc');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function insights(): HasMany
    {
        return $this->hasMany(Insight::class);
    }

    public function adminRoles(): BelongsToMany
    {
        return $this->belongsToMany(AdminRole::class, 'user_admin_roles')
                    ->withPivot('assigned_at', 'assigned_by')
                    ->withTimestamps();
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    // Scopes
    public function scopePremium($query)
    {
        return $query->where('subscription_status', 'premium');
    }

    public function scopeFree($query)
    {
        return $query->where('subscription_status', 'free');
    }

    public function scopeActive($query)
    {
        return $query->where('last_active_at', '>=', now()->subDays(30));
    }

    public function scopeAdmins($query)
    {
        return $query->whereHas('adminRoles');
    }

    // Methods
    public function isPremium(): bool
    {
        return $this->subscription_status === 'premium' 
            && ($this->subscription_ends_at === null || $this->subscription_ends_at->isFuture());
    }

    public function isFree(): bool
    {
        return !$this->isPremium();
    }

    public function hasGivenPrivacyConsent(): bool
    {
        return $this->privacy_consents_given;
    }

    public function hasGivenMarketingConsent(): bool
    {
        return $this->marketing_consents_given;
    }

    public function updateLastActiveAt(): void
    {
        $this->update(['last_active_at' => now()]);
    }

    public function getPreference(string $key, $default = null)
    {
        return data_get($this->preferences, $key, $default);
    }

    public function setPreference(string $key, $value): void
    {
        $preferences = $this->preferences ?? [];
        data_set($preferences, $key, $value);
        $this->update(['preferences' => $preferences]);
    }

    public function getProfileAttribute(): ?array
    {
        return isset($this->attributes['profile']) && $this->attributes['profile'] ? json_decode($this->attributes['profile'], true) : null;
    }

    public function getTimezoneAttribute(): string
    {
        return $this->attributes['timezone'] ?? 'Europe/Istanbul';
    }

    public function getLocaleAttribute(): string
    {
        return $this->attributes['locale'] ?? 'tr';
    }

    // Admin Role Methods
    public function isAdmin(): bool
    {
        return $this->adminRoles()->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->adminRoles()->where('slug', 'super_admin')->exists();
    }

    public function hasAdminRole(string $roleSlug): bool
    {
        return $this->adminRoles()->where('slug', $roleSlug)->exists();
    }

    public function hasAdminPermission(string $permission): bool
    {
        return $this->adminRoles()
                    ->where('is_active', true)
                    ->get()
                    ->some(function (AdminRole $role) use ($permission) {
                        return $role->hasPermission($permission);
                    });
    }

    public function canAdminAction(string $action, string $resource): bool
    {
        $permission = "{$resource}.{$action}";
        return $this->hasAdminPermission($permission);
    }

    public function assignAdminRole(string $roleSlug, ?int $assignedBy = null): bool
    {
        $role = AdminRole::where('slug', $roleSlug)->where('is_active', true)->first();
        
        if (!$role) {
            return false;
        }

        if ($this->hasAdminRole($roleSlug)) {
            return true;
        }

        $this->adminRoles()->attach($role->id, [
            'assigned_at' => now(),
            'assigned_by' => $assignedBy ?? auth()->id(),
        ]);

        // Log role assignment
        AuditLog::logUserAction('admin_role_assigned', $this, [
            'role_slug' => $roleSlug,
            'role_name' => $role->name,
            'assigned_by' => $assignedBy,
        ]);

        return true;
    }

    public function removeAdminRole(string $roleSlug): bool
    {
        $role = AdminRole::where('slug', $roleSlug)->first();
        
        if (!$role || !$this->hasAdminRole($roleSlug)) {
            return false;
        }

        $this->adminRoles()->detach($role->id);

        // Log role removal
        AuditLog::logUserAction('admin_role_removed', $this, [
            'role_slug' => $roleSlug,
            'role_name' => $role->name,
        ]);

        return true;
    }

    public function getAdminRoleNames(): array
    {
        return $this->adminRoles->pluck('name')->toArray();
    }

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->dontLogIfAttributesChangedOnly(['last_active_at']);
    }
}