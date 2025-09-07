<?php

namespace App\Domain\Growth\Actions;

use App\Domain\Growth\Models\ReferralLink;
use App\Domain\Growth\Models\Referral;
use App\Models\User;
use App\Jobs\Growth\AwardReferralRewardsJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessReferralAction
{
    /**
     * Process a referral when a new user signs up with a referral code
     */
    public function execute(array $data): array
    {
        try {
            return DB::transaction(function () use ($data) {
                $referralCode = $data['referral_code'];
                $newUserId = $data['new_user_id'];
                $deviceInfo = $data['device_info'] ?? [];

                // Find the referral link
                $referralLink = ReferralLink::where('code', $referralCode)
                    ->active()
                    ->first();

                if (!$referralLink) {
                    return [
                        'success' => false,
                        'message' => 'Invalid or expired referral code',
                    ];
                }

                // Check if the link is still valid
                if (!$referralLink->isValid()) {
                    return [
                        'success' => false,
                        'message' => 'Referral link has expired or reached usage limit',
                    ];
                }

                // Prevent self-referral
                if ($referralLink->user_id === $newUserId) {
                    return [
                        'success' => false,
                        'message' => 'Cannot use your own referral code',
                    ];
                }

                // Check if this user has already been referred
                $existingReferral = Referral::where('referred_user_id', $newUserId)->first();
                if ($existingReferral) {
                    return [
                        'success' => false,
                        'message' => 'User has already been referred',
                    ];
                }

                // Create the referral record
                $referral = Referral::create([
                    'referral_link_id' => $referralLink->id,
                    'referrer_user_id' => $referralLink->user_id,
                    'referred_user_id' => $newUserId,
                    'status' => Referral::STATUS_PENDING,
                    'device_info' => $deviceInfo,
                ]);

                // Increment link usage
                $referralLink->incrementUsage();

                // Get reward configuration
                $rewardDays = config('growth.referrals.reward_days', 7);
                $referrerRewardDays = config('growth.referrals.referrer_reward_days', 3);

                // Award immediate rewards (you can adjust this logic)
                // For now, we'll award immediately, but you might want to wait for activation
                $this->awardImmediateRewards($referral, $rewardDays, $referrerRewardDays);

                // Schedule activation check job for later
                AwardReferralRewardsJob::dispatch($referral->id)
                    ->delay(now()->addDays(config('growth.referrals.minimum_activity_days', 3)));

                // Log the successful referral
                Log::info('Referral processed successfully', [
                    'referral_id' => $referral->id,
                    'referrer_user_id' => $referralLink->user_id,
                    'referred_user_id' => $newUserId,
                    'referral_code' => $referralCode,
                ]);

                // Fire analytics event
                event('growth.referral_processed', [
                    'referral_id' => $referral->id,
                    'referrer_user_id' => $referralLink->user_id,
                    'referred_user_id' => $newUserId,
                    'campaign' => $referralLink->campaign,
                    'source' => $referralLink->source,
                ]);

                return [
                    'success' => true,
                    'referral_id' => $referral->id,
                    'reward_days' => $rewardDays,
                    'referrer_reward_days' => $referrerRewardDays,
                    'message' => 'Referral processed successfully',
                ];
            });

        } catch (\Exception $e) {
            Log::error('Failed to process referral', [
                'referral_code' => $data['referral_code'] ?? null,
                'new_user_id' => $data['new_user_id'] ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'An error occurred while processing the referral',
            ];
        }
    }

    /**
     * Award immediate rewards to both referrer and referred user
     */
    private function awardImmediateRewards(Referral $referral, int $rewardDays, int $referrerRewardDays): void
    {
        try {
            // Award premium days to the referred user
            $referredUser = $referral->referredUser;
            if ($referredUser && $rewardDays > 0) {
                $this->awardPremiumDays($referredUser, $rewardDays, 'referral_reward');
            }

            // Award premium days to the referrer
            $referrer = $referral->referrer;
            if ($referrer && $referrerRewardDays > 0) {
                $this->awardPremiumDays($referrer, $referrerRewardDays, 'referral_bonus');
            }

            // Mark referral as completed
            $referral->markAsCompleted($rewardDays, $referrerRewardDays);

        } catch (\Exception $e) {
            Log::error('Failed to award referral rewards', [
                'referral_id' => $referral->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Award premium days to a user
     */
    private function awardPremiumDays(User $user, int $days, string $reason): void
    {
        // This should integrate with your existing subscription/premium system
        // For now, we'll create a simple premium days tracking
        
        $currentPremiumUntil = $user->premium_until ?? now();
        $newPremiumUntil = max($currentPremiumUntil, now())->addDays($days);
        
        $user->update([
            'premium_until' => $newPremiumUntil,
            'premium_source' => $reason,
        ]);

        // Log the reward
        Log::info('Premium days awarded', [
            'user_id' => $user->id,
            'days_awarded' => $days,
            'reason' => $reason,
            'premium_until' => $newPremiumUntil->toISOString(),
        ]);

        // Fire analytics event
        event('growth.premium_days_awarded', [
            'user_id' => $user->id,
            'days_awarded' => $days,
            'reason' => $reason,
            'premium_until' => $newPremiumUntil,
        ]);
    }
}