<?php

namespace App\Domain\Growth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ABTestConversion extends Model
{
    use HasFactory;

    protected $fillable = [
        'ab_test_participant_id',
        'event_type',
        'value',
        'occurred_at',
        'metadata',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'occurred_at' => 'datetime',
        'metadata' => 'array',
    ];

    // Common conversion event types
    const EVENT_SIGNUP = 'signup';
    const EVENT_FIRST_DREAM = 'first_dream';
    const EVENT_PREMIUM_TRIAL = 'premium_trial';
    const EVENT_PREMIUM_SUBSCRIPTION = 'premium_subscription';
    const EVENT_REFERRAL_CLICK = 'referral_click';
    const EVENT_REFERRAL_SIGNUP = 'referral_signup';
    const EVENT_AD_CLICK = 'ad_click';
    const EVENT_SHARE = 'share';
    const EVENT_COMMUNITY_POST = 'community_post';
    const EVENT_RETENTION_D7 = 'retention_d7';
    const EVENT_RETENTION_D30 = 'retention_d30';

    /**
     * Get the A/B test participant for this conversion
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(ABTestParticipant::class, 'ab_test_participant_id');
    }

    /**
     * Scope to get conversions for a specific event type
     */
    public function scopeForEvent($query, string $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    /**
     * Scope to get conversions within a date range
     */
    public function scopeOccurredBetween($query, $startDate, $endDate)
    {
        return $query->whereBetween('occurred_at', [$startDate, $endDate]);
    }

    /**
     * Scope to get conversions with value above threshold
     */
    public function scopeWithValueAbove($query, float $threshold)
    {
        return $query->where('value', '>', $threshold);
    }

    /**
     * Get days since participant assignment to conversion
     */
    public function getDaysToConversionAttribute(): int
    {
        return $this->occurred_at->diffInDays($this->participant->assigned_at);
    }

    /**
     * Check if this is a high-value conversion
     */
    public function isHighValue(float $threshold = 10.0): bool
    {
        return $this->value && $this->value >= $threshold;
    }
}