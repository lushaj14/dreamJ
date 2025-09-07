<?php

namespace App\Domain\Growth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    use HasFactory;

    protected $fillable = [
        'referral_link_id',
        'referrer_user_id',
        'referred_user_id',
        'status',
        'activated_at',
        'reward_days_given',
        'referrer_reward_days',
        'device_info',
        'conversion_data',
    ];

    protected $casts = [
        'activated_at' => 'datetime',
        'reward_days_given' => 'integer',
        'referrer_reward_days' => 'integer',
        'device_info' => 'array',
        'conversion_data' => 'array',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_EXPIRED = 'expired';

    /**
     * Get the referral link that generated this referral
     */
    public function referralLink(): BelongsTo
    {
        return $this->belongsTo(ReferralLink::class);
    }

    /**
     * Get the user who made the referral
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_user_id');
    }

    /**
     * Get the user who was referred
     */
    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    /**
     * Check if the referral is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Mark the referral as completed
     */
    public function markAsCompleted(int $rewardDays = null, int $referrerRewardDays = null): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'activated_at' => now(),
            'reward_days_given' => $rewardDays ?? config('growth.referrals.reward_days', 7),
            'referrer_reward_days' => $referrerRewardDays ?? config('growth.referrals.referrer_reward_days', 3),
        ]);
    }

    /**
     * Mark the referral as failed
     */
    public function markAsFailed(string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'conversion_data' => array_merge($this->conversion_data ?? [], [
                'failure_reason' => $reason,
                'failed_at' => now()->toISOString(),
            ]),
        ]);
    }

    /**
     * Scope to get completed referrals only
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope to get pending referrals only
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope to get referrals for a specific referrer
     */
    public function scopeForReferrer($query, int $userId)
    {
        return $query->where('referrer_user_id', $userId);
    }

    /**
     * Scope to get referrals within a date range
     */
    public function scopeWithinDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
}