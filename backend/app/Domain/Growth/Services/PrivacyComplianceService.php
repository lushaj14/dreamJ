<?php

namespace App\Domain\Growth\Services;

use App\Models\User;
use App\Domain\Growth\Models\ReferralLink;
use App\Domain\Growth\Models\Referral;
use App\Domain\Growth\Models\UserStreak;
use App\Domain\Growth\Models\UserBadge;
use App\Domain\Growth\Models\ABTestParticipant;
use App\Domain\Growth\Models\ABTestConversion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;

class PrivacyComplianceService
{
    /**
     * Process user consent for growth features
     */
    public function processUserConsent(User $user, array $consents): array
    {
        $consentData = [
            'user_id' => $user->id,
            'push_notifications' => $consents['push_notifications'] ?? false,
            'email_campaigns' => $consents['email_campaigns'] ?? false,
            'personalized_recommendations' => $consents['personalized_recommendations'] ?? false,
            'behavioral_tracking' => $consents['behavioral_tracking'] ?? false,
            'referral_tracking' => $consents['referral_tracking'] ?? true, // Default true for core functionality
            'analytics_tracking' => $consents['analytics_tracking'] ?? false,
            'consented_at' => now(),
            'consent_version' => config('growth.privacy.consent_version', '1.0'),
            'ip_address_hash' => hash('sha256', request()->ip() ?? ''),
            'user_agent_hash' => hash('sha256', request()->userAgent() ?? ''),
        ];

        // Store consent in privacy-compliant way
        DB::table('user_consents')->updateOrInsert(
            ['user_id' => $user->id],
            $consentData
        );

        // Update user preferences
        $user->update([
            'push_notifications_enabled' => $consents['push_notifications'] ?? false,
            'email_notifications_enabled' => $consents['email_campaigns'] ?? false,
            'growth_notifications_enabled' => $consents['push_notifications'] ?? false,
            'analytics_tracking_enabled' => $consents['analytics_tracking'] ?? false,
        ]);

        Log::info('User consent processed', [
            'user_id' => $user->id,
            'consents' => array_keys(array_filter($consents)),
        ]);

        return [
            'success' => true,
            'consents_recorded' => array_keys(array_filter($consents)),
            'privacy_level' => $this->calculatePrivacyLevel($consents),
        ];
    }

    /**
     * Export all user data for GDPR compliance
     */
    public function exportUserData(User $user): array
    {
        try {
            $userData = [
                'user_profile' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'created_at' => $user->created_at->toISOString(),
                    'timezone' => $user->timezone,
                    'last_login_at' => $user->last_login_at?->toISOString(),
                ],
                'growth_data' => [
                    'referrals' => $this->exportReferralData($user),
                    'gamification' => $this->exportGamificationData($user),
                    'ab_tests' => $this->exportABTestData($user),
                    'notifications' => $this->exportNotificationData($user),
                ],
                'privacy_settings' => $this->exportPrivacySettings($user),
                'export_metadata' => [
                    'exported_at' => now()->toISOString(),
                    'export_version' => '1.0',
                    'data_retention_policy' => 'https://dreamjournal.com/privacy-policy',
                ],
            ];

            Log::info('User data exported', ['user_id' => $user->id]);

            return $userData;

        } catch (\Exception $e) {
            Log::error('Failed to export user data', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Delete user data for GDPR compliance
     */
    public function deleteUserData(User $user, array $options = []): array
    {
        $softDelete = $options['soft_delete'] ?? true;
        $anonymizeData = $options['anonymize'] ?? true;
        
        try {
            DB::transaction(function () use ($user, $softDelete, $anonymizeData) {
                if ($softDelete && $anonymizeData) {
                    // Anonymize instead of hard delete to maintain data integrity
                    $this->anonymizeUserData($user);
                } else {
                    // Hard delete all growth-related data
                    $this->hardDeleteUserData($user);
                }

                // Update user record
                if ($softDelete) {
                    $user->update([
                        'name' => 'Deleted User',
                        'email' => 'deleted_' . $user->id . '@anonymized.local',
                        'deleted_at' => now(),
                    ]);
                } else {
                    $user->forceDelete();
                }
            });

            $deletionRecord = [
                'user_id' => $user->id,
                'deletion_type' => $softDelete ? 'soft_delete_anonymize' : 'hard_delete',
                'requested_at' => now()->toISOString(),
                'completed_at' => now()->toISOString(),
                'data_categories_deleted' => [
                    'referral_data',
                    'gamification_data',
                    'ab_test_data',
                    'notification_preferences',
                    'analytics_data',
                ],
            ];

            // Store deletion record (for compliance audit)
            DB::table('user_deletion_log')->insert($deletionRecord);

            Log::info('User data deleted/anonymized', [
                'user_id' => $user->id,
                'type' => $softDelete ? 'anonymized' : 'hard_deleted',
            ]);

            return [
                'success' => true,
                'deletion_type' => $softDelete ? 'anonymized' : 'hard_deleted',
                'completed_at' => now()->toISOString(),
            ];

        } catch (\Exception $e) {
            Log::error('Failed to delete user data', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Export referral data
     */
    private function exportReferralData(User $user): array
    {
        $referralLinks = ReferralLink::where('user_id', $user->id)->get();
        $referrals = Referral::where('referrer_user_id', $user->id)
            ->orWhere('referred_user_id', $user->id)
            ->get();

        return [
            'referral_links' => $referralLinks->map(function ($link) {
                return [
                    'code' => $link->code,
                    'campaign' => $link->campaign,
                    'source' => $link->source,
                    'created_at' => $link->created_at->toISOString(),
                    'used_count' => $link->used_count,
                    'is_active' => $link->is_active,
                ];
            }),
            'referrals_made' => $referrals->where('referrer_user_id', $user->id)->map(function ($referral) {
                return [
                    'status' => $referral->status,
                    'activated_at' => $referral->activated_at?->toISOString(),
                    'reward_days_earned' => $referral->referrer_reward_days,
                    'created_at' => $referral->created_at->toISOString(),
                ];
            }),
            'referrals_received' => $referrals->where('referred_user_id', $user->id)->map(function ($referral) {
                return [
                    'status' => $referral->status,
                    'activated_at' => $referral->activated_at?->toISOString(),
                    'reward_days_received' => $referral->reward_days_given,
                    'created_at' => $referral->created_at->toISOString(),
                ];
            }),
        ];
    }

    /**
     * Export gamification data
     */
    private function exportGamificationData(User $user): array
    {
        $streaks = UserStreak::where('user_id', $user->id)->get();
        $badges = UserBadge::where('user_id', $user->id)->get();

        return [
            'streaks' => $streaks->map(function ($streak) {
                return [
                    'type' => $streak->streak_type,
                    'current_streak' => $streak->current_streak,
                    'longest_streak' => $streak->longest_streak,
                    'last_activity_date' => $streak->last_activity_date?->toDateString(),
                    'started_at' => $streak->started_at?->toISOString(),
                    'is_active' => $streak->is_active,
                ];
            }),
            'badges' => $badges->map(function ($badge) {
                return [
                    'type' => $badge->badge_type,
                    'level' => $badge->badge_level,
                    'earned_at' => $badge->earned_at->toISOString(),
                    'display_name' => $badge->display_info['name'] ?? null,
                ];
            }),
        ];
    }

    /**
     * Export A/B test data
     */
    private function exportABTestData(User $user): array
    {
        $participants = ABTestParticipant::where('user_id', $user->id)
            ->with('conversions')
            ->get();

        return $participants->map(function ($participant) {
            return [
                'experiment' => $participant->experiment,
                'variant' => $participant->variant,
                'assigned_at' => $participant->assigned_at->toISOString(),
                'cohort' => $participant->cohort,
                'conversions' => $participant->conversions->map(function ($conversion) {
                    return [
                        'event_type' => $conversion->event_type,
                        'occurred_at' => $conversion->occurred_at->toISOString(),
                        'value' => $conversion->value,
                    ];
                }),
            ];
        });
    }

    /**
     * Export notification data
     */
    private function exportNotificationData(User $user): array
    {
        return [
            'preferences' => [
                'push_notifications_enabled' => $user->push_notifications_enabled,
                'email_notifications_enabled' => $user->email_notifications_enabled,
                'growth_notifications_enabled' => $user->growth_notifications_enabled,
            ],
            'recent_notifications' => DB::table('notifications')
                ->where('notifiable_id', $user->id)
                ->where('notifiable_type', get_class($user))
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get()
                ->map(function ($notification) {
                    return [
                        'type' => $notification->type,
                        'data' => json_decode($notification->data, true),
                        'read_at' => $notification->read_at,
                        'created_at' => $notification->created_at,
                    ];
                }),
        ];
    }

    /**
     * Export privacy settings
     */
    private function exportPrivacySettings(User $user): array
    {
        $consent = DB::table('user_consents')
            ->where('user_id', $user->id)
            ->first();

        return [
            'consents' => $consent ? [
                'push_notifications' => $consent->push_notifications ?? false,
                'email_campaigns' => $consent->email_campaigns ?? false,
                'personalized_recommendations' => $consent->personalized_recommendations ?? false,
                'behavioral_tracking' => $consent->behavioral_tracking ?? false,
                'analytics_tracking' => $consent->analytics_tracking ?? false,
                'consented_at' => $consent->consented_at,
                'consent_version' => $consent->consent_version,
            ] : null,
            'data_retention_settings' => [
                'auto_delete_after_days' => config('growth.privacy.data_retention_days'),
                'anonymize_after_days' => config('growth.privacy.anonymize_after_days'),
            ],
        ];
    }

    /**
     * Anonymize user data while preserving system integrity
     */
    private function anonymizeUserData(User $user): void
    {
        // Anonymize referral links
        ReferralLink::where('user_id', $user->id)->update([
            'metadata' => [],
        ]);

        // Anonymize referral records
        Referral::where('referrer_user_id', $user->id)
            ->orWhere('referred_user_id', $user->id)
            ->update([
                'device_info' => [],
                'conversion_data' => [],
            ]);

        // Anonymize A/B test data
        ABTestParticipant::where('user_id', $user->id)->update([
            'metadata' => [],
        ]);

        // Clear notification data
        DB::table('notifications')
            ->where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user))
            ->delete();

        // Clear consent data
        DB::table('user_consents')->where('user_id', $user->id)->delete();
    }

    /**
     * Hard delete all user data
     */
    private function hardDeleteUserData(User $user): void
    {
        // Delete referral data
        $referralLinks = ReferralLink::where('user_id', $user->id)->get();
        foreach ($referralLinks as $link) {
            Referral::where('referral_link_id', $link->id)->delete();
            $link->delete();
        }

        Referral::where('referrer_user_id', $user->id)
            ->orWhere('referred_user_id', $user->id)
            ->delete();

        // Delete gamification data
        UserStreak::where('user_id', $user->id)->delete();
        UserBadge::where('user_id', $user->id)->delete();

        // Delete A/B test data
        $participants = ABTestParticipant::where('user_id', $user->id)->get();
        foreach ($participants as $participant) {
            ABTestConversion::where('ab_test_participant_id', $participant->id)->delete();
            $participant->delete();
        }

        // Delete notifications
        DB::table('notifications')
            ->where('notifiable_id', $user->id)
            ->where('notifiable_type', get_class($user))
            ->delete();

        // Delete consent records
        DB::table('user_consents')->where('user_id', $user->id)->delete();
    }

    /**
     * Calculate user privacy level
     */
    private function calculatePrivacyLevel(array $consents): string
    {
        $consentCount = count(array_filter($consents));
        $totalConsents = count($consents);

        if ($consentCount === 0) {
            return 'maximum_privacy';
        } elseif ($consentCount <= $totalConsents * 0.3) {
            return 'high_privacy';
        } elseif ($consentCount <= $totalConsents * 0.7) {
            return 'balanced';
        } else {
            return 'full_features';
        }
    }

    /**
     * Schedule automatic data cleanup
     */
    public function scheduleDataCleanup(): array
    {
        $retentionDays = config('growth.privacy.data_retention_days', 1095); // 3 years
        $anonymizeDays = config('growth.privacy.anonymize_after_days', 30);
        
        $cutoffDate = now()->subDays($retentionDays);
        $anonymizeCutoff = now()->subDays($anonymizeDays);

        // Find users to anonymize (soft-deleted users past anonymize threshold)
        $usersToAnonymize = User::onlyTrashed()
            ->where('deleted_at', '<', $anonymizeCutoff)
            ->whereNull('anonymized_at')
            ->limit(100)
            ->get();

        $anonymizedCount = 0;
        foreach ($usersToAnonymize as $user) {
            $this->anonymizeUserData($user);
            $user->update(['anonymized_at' => now()]);
            $anonymizedCount++;
        }

        // Clean up old A/B test data
        $oldABTests = ABTestParticipant::where('assigned_at', '<', $cutoffDate)->count();
        ABTestConversion::whereHas('participant', function ($query) use ($cutoffDate) {
            $query->where('assigned_at', '<', $cutoffDate);
        })->delete();
        ABTestParticipant::where('assigned_at', '<', $cutoffDate)->delete();

        // Clean up old notification data
        $oldNotifications = DB::table('notifications')
            ->where('created_at', '<', $cutoffDate)
            ->count();
        DB::table('notifications')->where('created_at', '<', $cutoffDate)->delete();

        return [
            'anonymized_users' => $anonymizedCount,
            'deleted_ab_tests' => $oldABTests,
            'deleted_notifications' => $oldNotifications,
            'cleanup_date' => now()->toISOString(),
        ];
    }
}