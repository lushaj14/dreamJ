<?php

namespace App\Domain\Growth\Actions;

use App\Domain\Growth\DTOs\ReferralLinkDTO;
use App\Domain\Growth\Models\ReferralLink;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class CreateReferralLinkAction
{
    /**
     * Create a new referral link for a user
     */
    public function execute(ReferralLinkDTO $dto): ReferralLink
    {
        // Check if feature is enabled
        if (!config('growth.referrals.enabled')) {
            throw new \Exception('Referral system is currently disabled');
        }

        // Rate limiting
        $key = "referral_creation:{$dto->user_id}";
        $maxAttempts = config('growth.rate_limits.referral_creation.per_hour', 5);
        
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'referral' => ["Too many referral link creation attempts. Try again in {$seconds} seconds."]
            ]);
        }

        // Check user's existing referral links count
        $user = User::findOrFail($dto->user_id);
        $activeLinksCount = $user->referralLinks()->active()->count();
        $maxReferrals = config('growth.referrals.max_referrals_per_user', 50);

        if ($activeLinksCount >= $maxReferrals) {
            throw new \Exception("User has reached the maximum number of active referral links ({$maxReferrals})");
        }

        // Create the referral link
        $referralLink = ReferralLink::create([
            'user_id' => $dto->user_id,
            'campaign' => $dto->campaign,
            'source' => $dto->source,
            'metadata' => $dto->metadata,
            'is_active' => true,
            'expires_at' => now()->addDays(config('growth.referrals.link_expiry_days', 30)),
            'max_uses' => $dto->max_uses,
        ]);

        // Track the rate limiting attempt
        RateLimiter::hit($key, 3600); // 1 hour

        // Fire event for analytics
        event('growth.referral_link_created', [
            'user_id' => $dto->user_id,
            'referral_link_id' => $referralLink->id,
            'campaign' => $dto->campaign,
            'source' => $dto->source,
        ]);

        return $referralLink;
    }
}