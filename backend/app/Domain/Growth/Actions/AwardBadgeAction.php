<?php

namespace App\Domain\Growth\Actions;

use App\Domain\Growth\DTOs\GamificationEventDTO;
use App\Domain\Growth\Models\UserBadge;
use App\Models\User;
use App\Jobs\Growth\SendBadgeNotificationJob;
use Illuminate\Support\Facades\Log;

class AwardBadgeAction
{
    /**
     * Check if user qualifies for any badges and award them
     */
    public function execute(GamificationEventDTO $dto): array
    {
        try {
            $user = User::findOrFail($dto->user_id);
            $badgesAwarded = [];

            // Get all possible badge types based on event
            $badgeTypes = $this->getBadgeTypesFromEvent($dto->event_type);

            foreach ($badgeTypes as $badgeType) {
                $result = $this->checkAndAwardBadge($user, $badgeType, $dto);
                if ($result) {
                    $badgesAwarded[] = $result;
                }
            }

            // Also check for special event-based badges
            $specialBadges = $this->checkSpecialBadges($user, $dto);
            $badgesAwarded = array_merge($badgesAwarded, $specialBadges);

            if (!empty($badgesAwarded)) {
                Log::info('Badges awarded to user', [
                    'user_id' => $user->id,
                    'badges_count' => count($badgesAwarded),
                    'badges' => array_map(fn($b) => $b['badge_type'] . ':' . $b['level'], $badgesAwarded),
                ]);

                // Fire analytics event
                event('growth.badges_awarded', [
                    'user_id' => $user->id,
                    'event_type' => $dto->event_type,
                    'badges_awarded' => $badgesAwarded,
                ]);
            }

            return [
                'badges_awarded' => $badgesAwarded,
                'total_badges' => count($badgesAwarded),
            ];

        } catch (\Exception $e) {
            Log::error('Failed to award badges', [
                'user_id' => $dto->user_id,
                'event_type' => $dto->event_type,
                'error' => $e->getMessage(),
            ]);

            return [
                'badges_awarded' => [],
                'error' => 'Failed to award badges',
            ];
        }
    }

    /**
     * Get badge types that might be triggered by this event
     */
    private function getBadgeTypesFromEvent(string $eventType): array
    {
        $eventBadgeMapping = [
            'dream_recorded' => [
                UserBadge::TYPE_FIRST_DREAM,
                UserBadge::TYPE_DREAM_STREAK,
                UserBadge::TYPE_DREAM_COLLECTOR,
                UserBadge::TYPE_EARLY_BIRD,
                UserBadge::TYPE_NIGHT_OWL,
            ],
            'dream_analyzed' => [
                UserBadge::TYPE_AI_ANALYSIS_COUNT,
            ],
            'community_post' => [
                UserBadge::TYPE_COMMUNITY_ENGAGEMENT,
            ],
            'community_reaction' => [
                UserBadge::TYPE_COMMUNITY_ENGAGEMENT,
            ],
            'referral_success' => [
                UserBadge::TYPE_REFERRAL_MASTER,
            ],
            'premium_upgraded' => [
                UserBadge::TYPE_PREMIUM_SUBSCRIBER,
            ],
            'yearly_report_generated' => [
                UserBadge::TYPE_YEARLY_REPORT,
            ],
        ];

        return $eventBadgeMapping[$eventType] ?? [];
    }

    /**
     * Check if user qualifies for a specific badge and award it
     */
    private function checkAndAwardBadge(User $user, string $badgeType, GamificationEventDTO $dto): ?array
    {
        // Check if user already has this badge type
        $existingBadge = $user->badges()->where('badge_type', $badgeType)->first();

        // Get qualification status
        $qualification = UserBadge::checkUserQualification($user, $badgeType);

        if (!$qualification['qualified']) {
            return null;
        }

        // For leveled badges, check if user can upgrade to next level
        if ($existingBadge && $qualification['level'] <= $existingBadge->badge_level) {
            return null; // User already has this level or higher
        }

        // Award the badge
        $badge = UserBadge::updateOrCreate(
            [
                'user_id' => $user->id,
                'badge_type' => $badgeType,
            ],
            [
                'badge_level' => $qualification['level'],
                'earned_at' => $dto->occurred_at ?? now(),
                'progress' => $qualification['progress'],
                'metadata' => [
                    'event_type' => $dto->event_type,
                    'event_data' => $dto->event_data,
                    'qualification_data' => $qualification,
                ],
            ]
        );

        // Schedule notification
        $this->scheduleBadgeNotification($badge, $existingBadge ? 'upgrade' : 'new');

        return [
            'badge_id' => $badge->id,
            'badge_type' => $badge->badge_type,
            'level' => $badge->badge_level,
            'display_info' => $badge->display_info,
            'is_upgrade' => $existingBadge !== null,
        ];
    }

    /**
     * Check for special badges based on specific conditions
     */
    private function checkSpecialBadges(User $user, GamificationEventDTO $dto): array
    {
        $specialBadges = [];

        // Early Bird badge - dreams recorded between 5 AM and 9 AM
        if ($dto->event_type === 'dream_recorded') {
            $hour = ($dto->occurred_at ?? now())->hour;
            if ($hour >= 5 && $hour <= 9) {
                $earlyBirdCount = $user->dreams()
                    ->whereTime('created_at', '>=', '05:00:00')
                    ->whereTime('created_at', '<=', '09:00:00')
                    ->count();

                if ($earlyBirdCount >= 10 && !$user->badges()->where('badge_type', UserBadge::TYPE_EARLY_BIRD)->exists()) {
                    $badge = $this->awardSpecialBadge($user, UserBadge::TYPE_EARLY_BIRD, $dto);
                    if ($badge) {
                        $specialBadges[] = $badge;
                    }
                }
            }

            // Night Owl badge - dreams recorded between 10 PM and 2 AM
            if ($hour >= 22 || $hour <= 2) {
                $nightOwlCount = $user->dreams()
                    ->where(function ($query) {
                        $query->whereTime('created_at', '>=', '22:00:00')
                              ->orWhereTime('created_at', '<=', '02:00:00');
                    })
                    ->count();

                if ($nightOwlCount >= 10 && !$user->badges()->where('badge_type', UserBadge::TYPE_NIGHT_OWL)->exists()) {
                    $badge = $this->awardSpecialBadge($user, UserBadge::TYPE_NIGHT_OWL, $dto);
                    if ($badge) {
                        $specialBadges[] = $badge;
                    }
                }
            }
        }

        return $specialBadges;
    }

    /**
     * Award a special badge
     */
    private function awardSpecialBadge(User $user, string $badgeType, GamificationEventDTO $dto): ?array
    {
        $badge = UserBadge::create([
            'user_id' => $user->id,
            'badge_type' => $badgeType,
            'badge_level' => 1,
            'earned_at' => $dto->occurred_at ?? now(),
            'progress' => 100,
            'metadata' => [
                'event_type' => $dto->event_type,
                'special_badge' => true,
            ],
        ]);

        $this->scheduleBadgeNotification($badge, 'new');

        return [
            'badge_id' => $badge->id,
            'badge_type' => $badge->badge_type,
            'level' => $badge->badge_level,
            'display_info' => $badge->display_info,
            'is_special' => true,
        ];
    }

    /**
     * Schedule badge notification
     */
    private function scheduleBadgeNotification(UserBadge $badge, string $type): void
    {
        try {
            SendBadgeNotificationJob::dispatch([
                'user_id' => $badge->user_id,
                'badge_id' => $badge->id,
                'notification_type' => $type, // 'new' or 'upgrade'
                'badge_info' => $badge->display_info,
            ])->delay(now()->addMinutes(2)); // Small delay to avoid overwhelming user

        } catch (\Exception $e) {
            Log::warning('Failed to schedule badge notification', [
                'user_id' => $badge->user_id,
                'badge_id' => $badge->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Bulk check and award badges for existing users (for migration/cron)
     */
    public function bulkCheckBadges(int $batchSize = 100): array
    {
        $stats = [
            'users_processed' => 0,
            'badges_awarded' => 0,
        ];

        User::chunk($batchSize, function ($users) use (&$stats) {
            foreach ($users as $user) {
                $stats['users_processed']++;
                
                // Check all badge types for this user
                $allBadgeTypes = [
                    UserBadge::TYPE_FIRST_DREAM,
                    UserBadge::TYPE_DREAM_STREAK,
                    UserBadge::TYPE_DREAM_COLLECTOR,
                    UserBadge::TYPE_AI_ANALYSIS_COUNT,
                    UserBadge::TYPE_COMMUNITY_ENGAGEMENT,
                    UserBadge::TYPE_REFERRAL_MASTER,
                ];

                foreach ($allBadgeTypes as $badgeType) {
                    $dto = new GamificationEventDTO([
                        'user_id' => $user->id,
                        'event_type' => 'bulk_check',
                        'occurred_at' => now(),
                    ]);

                    $result = $this->checkAndAwardBadge($user, $badgeType, $dto);
                    if ($result) {
                        $stats['badges_awarded']++;
                    }
                }
            }
        });

        return $stats;
    }
}