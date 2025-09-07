<?php

namespace App\Domain\Growth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ABTestParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'experiment',
        'variant',
        'assigned_at',
        'cohort',
        'metadata',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get the user who participates in this A/B test
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all conversions for this participant
     */
    public function conversions(): HasMany
    {
        return $this->hasMany(ABTestConversion::class);
    }

    /**
     * Scope to get participants for a specific experiment
     */
    public function scopeForExperiment($query, string $experiment)
    {
        return $query->where('experiment', $experiment);
    }

    /**
     * Scope to get participants for a specific variant
     */
    public function scopeForVariant($query, string $variant)
    {
        return $query->where('variant', $variant);
    }

    /**
     * Scope to get participants from a specific cohort
     */
    public function scopeFromCohort($query, string $cohort)
    {
        return $query->where('cohort', $cohort);
    }

    /**
     * Scope to get participants assigned within a date range
     */
    public function scopeAssignedBetween($query, $startDate, $endDate)
    {
        return $query->whereBetween('assigned_at', [$startDate, $endDate]);
    }

    /**
     * Check if participant has converted for a specific event
     */
    public function hasConvertedFor(string $eventType): bool
    {
        return $this->conversions()
            ->where('event_type', $eventType)
            ->exists();
    }

    /**
     * Get days since assignment
     */
    public function getDaysSinceAssignmentAttribute(): int
    {
        return now()->diffInDays($this->assigned_at);
    }

    /**
     * Get conversion events for this participant
     */
    public function getConversionEventsAttribute(): array
    {
        return $this->conversions()
            ->select('event_type', 'occurred_at', 'value')
            ->orderBy('occurred_at')
            ->get()
            ->toArray();
    }
}