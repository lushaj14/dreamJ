<?php

namespace App\Domain\Dreams\Models;

use App\Domain\Analysis\Models\DreamAnalysis;
use App\Domain\Auth\Models\User;
use App\Domain\Community\Models\CommunityPost;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Dream extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'user_id',
        'content',
        'mood_before',
        'mood_after',
        'sleep_quality',
        'tags',
        'is_lucid',
        'is_nightmare',
        'is_recurring',
        'recorded_at',
        'dream_date',
        'privacy_level',
        'analysis_requested',
        'analysis_completed',
        'analysis_requested_at',
        'analysis_completed_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_lucid' => 'boolean',
        'is_nightmare' => 'boolean',
        'is_recurring' => 'boolean',
        'analysis_requested' => 'boolean',
        'analysis_completed' => 'boolean',
        'recorded_at' => 'datetime',
        'dream_date' => 'date',
        'analysis_requested_at' => 'datetime',
        'analysis_completed_at' => 'datetime',
    ];

    protected $dates = [
        'recorded_at',
        'dream_date',
        'analysis_requested_at',
        'analysis_completed_at',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function analysis(): HasOne
    {
        return $this->hasOne(DreamAnalysis::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(DreamLink::class);
    }

    public function linkedDreams(): HasMany
    {
        return $this->hasMany(DreamLink::class, 'linked_dream_id');
    }

    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    // Scopes
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopePublic($query)
    {
        return $query->where('privacy_level', 'public');
    }

    public function scopeShared($query)
    {
        return $query->whereIn('privacy_level', ['shared', 'public']);
    }

    public function scopeAnalyzed($query)
    {
        return $query->where('analysis_completed', true);
    }

    public function scopePendingAnalysis($query)
    {
        return $query->where('analysis_requested', true)
                    ->where('analysis_completed', false);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('dream_date', [$startDate, $endDate]);
    }

    // Methods
    public function markAnalysisRequested(): void
    {
        $this->update([
            'analysis_requested' => true,
            'analysis_requested_at' => now(),
        ]);
    }

    public function markAnalysisCompleted(): void
    {
        $this->update([
            'analysis_completed' => true,
            'analysis_completed_at' => now(),
        ]);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function canBeViewedBy(?User $user): bool
    {
        if ($this->privacy_level === 'public') {
            return true;
        }

        if ($this->privacy_level === 'shared' && $user) {
            return true;
        }

        return $user && $this->isOwnedBy($user);
    }

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}