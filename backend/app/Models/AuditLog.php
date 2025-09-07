<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'resource_type',
        'resource_id',
        'resource_data',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'session_id',
        'context',
        'severity',
        'tags',
    ];

    protected $casts = [
        'resource_data' => 'array',
        'old_values' => 'array',
        'new_values' => 'array',
        'context' => 'array',
        'tags' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Action types
    public const ACTION_CREATED = 'created';
    public const ACTION_UPDATED = 'updated';
    public const ACTION_DELETED = 'deleted';
    public const ACTION_VIEWED = 'viewed';
    public const ACTION_LOGGED_IN = 'logged_in';
    public const ACTION_LOGGED_OUT = 'logged_out';
    public const ACTION_BANNED = 'banned';
    public const ACTION_UNBANNED = 'unbanned';
    public const ACTION_APPROVED = 'approved';
    public const ACTION_REJECTED = 'rejected';
    public const ACTION_EXPORTED = 'exported';
    public const ACTION_IMPORTED = 'imported';

    // Severity levels
    public const SEVERITY_LOW = 'low';
    public const SEVERITY_MEDIUM = 'medium';
    public const SEVERITY_HIGH = 'high';
    public const SEVERITY_CRITICAL = 'critical';

    /**
     * Get the user who performed the action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the resource that was acted upon (polymorphic)
     */
    public function resource()
    {
        return $this->morphTo();
    }

    /**
     * Log an admin action
     */
    public static function logAction(
        string $action,
        ?Model $resource = null,
        ?array $context = null,
        string $severity = self::SEVERITY_LOW,
        ?array $tags = null
    ): self {
        $user = auth()->user();
        $request = request();

        return self::create([
            'user_id' => $user?->id,
            'action' => $action,
            'resource_type' => $resource ? get_class($resource) : null,
            'resource_id' => $resource?->id,
            'resource_data' => $resource ? $resource->toArray() : null,
            'old_values' => $resource?->getOriginal(),
            'new_values' => $resource?->getChanges(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'session_id' => session()->getId(),
            'context' => $context,
            'severity' => $severity,
            'tags' => $tags,
        ]);
    }

    /**
     * Log user management action
     */
    public static function logUserAction(string $action, User $targetUser, ?array $context = null): self
    {
        $context = array_merge($context ?? [], [
            'target_user_id' => $targetUser->id,
            'target_user_email' => $targetUser->email,
        ]);

        return self::logAction($action, $targetUser, $context, self::SEVERITY_MEDIUM, ['user_management']);
    }

    /**
     * Log community moderation action
     */
    public static function logModerationAction(string $action, Model $resource, ?array $context = null): self
    {
        return self::logAction($action, $resource, $context, self::SEVERITY_MEDIUM, ['moderation']);
    }

    /**
     * Log system configuration change
     */
    public static function logSystemAction(string $action, ?array $context = null): self
    {
        return self::logAction($action, null, $context, self::SEVERITY_HIGH, ['system']);
    }

    /**
     * Log compliance action (GDPR/KVKV)
     */
    public static function logComplianceAction(string $action, ?User $targetUser = null, ?array $context = null): self
    {
        if ($targetUser) {
            $context = array_merge($context ?? [], [
                'target_user_id' => $targetUser->id,
                'target_user_email' => $targetUser->email,
            ]);
        }

        return self::logAction($action, $targetUser, $context, self::SEVERITY_CRITICAL, ['compliance', 'gdpr']);
    }

    /**
     * Get human-readable action description
     */
    public function getActionDescriptionAttribute(): string
    {
        $user = $this->user ? $this->user->name : 'System';
        $resource = $this->resource_type ? class_basename($this->resource_type) : 'System';

        return match ($this->action) {
            self::ACTION_CREATED => "{$user} created {$resource} #{$this->resource_id}",
            self::ACTION_UPDATED => "{$user} updated {$resource} #{$this->resource_id}",
            self::ACTION_DELETED => "{$user} deleted {$resource} #{$this->resource_id}",
            self::ACTION_VIEWED => "{$user} viewed {$resource} #{$this->resource_id}",
            self::ACTION_LOGGED_IN => "{$user} logged in",
            self::ACTION_LOGGED_OUT => "{$user} logged out",
            self::ACTION_BANNED => "{$user} banned user #{$this->context['target_user_id'] ?? 'unknown'}",
            self::ACTION_UNBANNED => "{$user} unbanned user #{$this->context['target_user_id'] ?? 'unknown'}",
            self::ACTION_APPROVED => "{$user} approved {$resource} #{$this->resource_id}",
            self::ACTION_REJECTED => "{$user} rejected {$resource} #{$this->resource_id}",
            self::ACTION_EXPORTED => "{$user} exported {$resource} data",
            self::ACTION_IMPORTED => "{$user} imported {$resource} data",
            default => "{$user} performed {$this->action} on {$resource}",
        };
    }

    /**
     * Scope query to specific action
     */
    public function scopeAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope query to specific resource type
     */
    public function scopeResourceType($query, string $resourceType)
    {
        return $query->where('resource_type', $resourceType);
    }

    /**
     * Scope query to specific severity
     */
    public function scopeSeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    /**
     * Scope query to specific user
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope query to date range
     */
    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }
}