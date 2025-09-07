<?php

namespace App\Domain\Growth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ReferralLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'code',
        'campaign',
        'source',
        'metadata',
        'is_active',
        'expires_at',
        'max_uses',
        'used_count',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
        'max_uses' => 'integer',
        'used_count' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->code)) {
                $model->code = $model->generateUniqueCode();
            }
            
            if (empty($model->expires_at)) {
                $model->expires_at = now()->addDays(config('growth.referrals.link_expiry_days', 30));
            }
        });
    }

    /**
     * Get the user who owns this referral link
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all referrals created through this link
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }

    /**
     * Get successful referrals (where new user met activation criteria)
     */
    public function successfulReferrals(): HasMany
    {
        return $this->referrals()->where('status', 'completed');
    }

    /**
     * Generate a unique referral code
     */
    private function generateUniqueCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    /**
     * Check if the referral link is still valid
     */
    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->max_uses && $this->used_count >= $this->max_uses) {
            return false;
        }

        return true;
    }

    /**
     * Increment the usage count
     */
    public function incrementUsage(): void
    {
        $this->increment('used_count');
    }

    /**
     * Get the full referral URL
     */
    public function getFullUrlAttribute(): string
    {
        $baseUrl = config('app.frontend_url', config('app.url'));
        return "{$baseUrl}/referral/{$this->code}";
    }

    /**
     * Scope to get active links only
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                    ->where(function ($q) {
                        $q->whereNull('expires_at')
                          ->orWhere('expires_at', '>', now());
                    })
                    ->where(function ($q) {
                        $q->whereNull('max_uses')
                          ->orWhereRaw('used_count < max_uses');
                    });
    }

    /**
     * Scope to get links by campaign
     */
    public function scopeByCampaign($query, string $campaign)
    {
        return $query->where('campaign', $campaign);
    }
}