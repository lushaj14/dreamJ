<?php

namespace App\Domain\Growth\Actions;

use App\Domain\Growth\DTOs\GamificationEventDTO;
use App\Domain\Growth\Models\UserStreak;
use App\Models\User;
use App\Jobs\Growth\SendStreakNotificationJob;
use Illuminate\Support\Facades\Log;

class ValidateStreakAction
{
    /**
     * Validate and update user streaks based on activity
     */
    public function execute(GamificationEventDTO $dto): array
    {
        try {
            $user = User::findOrFail($dto->user_id);
            $activityDate = $dto->occurred_at ?? now();
            
            // Determine streak type based on event
            $streakType = $this->getStreakTypeFromEvent($dto->event_type);
            if (!$streakType) {
                return ['message' => 'Event type does not contribute to any streak'];
            }

            // Get or create user streak record
            $userStreak = $this->getOrCreateUserStreak($user, $streakType);
            
            // Update the streak
            $streakResult = $userStreak->updateStreak($activityDate);
            
            // Schedule notifications if needed
            $this->scheduleStreakNotifications($userStreak, $streakResult);
            
            // Log the streak update
            Log::info('User streak updated', [
                'user_id' => $user->id,
                'streak_type' => $streakType,
                'current_streak' => $streakResult['current_streak'],
                'previous_streak' => $streakResult['previous_streak'],
                'milestone_reached' => $streakResult['milestone_reached'],
            ]);

            // Fire analytics event
            event('growth.streak_updated', [
                'user_id' => $user->id,
                'streak_type' => $streakType,
                'current_streak' => $streakResult['current_streak'],
                'streak_continued' => $streakResult['streak_continued'],
                'streak_started' => $streakResult['streak_started'],
                'streak_broken' => $streakResult['streak_broken'],
                'milestone_reached' => $streakResult['milestone_reached'],
            ]);

            return array_merge($streakResult, [
                'streak_type' => $streakType,
                'longest_streak' => $userStreak->longest_streak,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to validate streak', [
                'user_id' => $dto->user_id,
                'event_type' => $dto->event_type,
                'error' => $e->getMessage(),
            ]);

            return [
                'error' => 'Failed to update streak',
                'current_streak' => 0,
            ];
        }
    }

    /**
     * Get streak type based on event type
     */
    private function getStreakTypeFromEvent(string $eventType): ?string
    {
        $streakMappings = [
            'dream_recorded' => UserStreak::TYPE_DREAM_RECORDING,
            'dream_analyzed' => UserStreak::TYPE_AI_ANALYSIS,
            'community_post' => UserStreak::TYPE_COMMUNITY_ENGAGEMENT,
            'community_reaction' => UserStreak::TYPE_COMMUNITY_ENGAGEMENT,
        ];

        return $streakMappings[$eventType] ?? null;
    }

    /**
     * Get existing user streak or create new one
     */
    private function getOrCreateUserStreak(User $user, string $streakType): UserStreak
    {
        return UserStreak::firstOrCreate(
            [
                'user_id' => $user->id,
                'streak_type' => $streakType,
            ],
            [
                'current_streak' => 0,
                'longest_streak' => 0,
                'is_active' => false,
            ]
        );
    }

    /**
     * Schedule streak-related notifications
     */
    private function scheduleStreakNotifications(UserStreak $userStreak, array $streakResult): void
    {
        try {
            // Send milestone achievement notification
            if ($streakResult['milestone_reached'] ?? false) {
                SendStreakNotificationJob::dispatch([
                    'user_id' => $userStreak->user_id,
                    'notification_type' => 'milestone_achieved',
                    'streak_type' => $userStreak->streak_type,
                    'streak_count' => $streakResult['current_streak'],
                    'milestone_value' => $streakResult['milestone_value'] ?? $streakResult['current_streak'],
                ])->delay(now()->addMinutes(5)); // Small delay to avoid overwhelming user
            }

            // Send congratulations for streak continuation
            if ($streakResult['streak_continued'] ?? false) {
                $milestones = [3, 5, 10, 15, 25, 50, 75];
                if (in_array($streakResult['current_streak'], $milestones)) {
                    SendStreakNotificationJob::dispatch([
                        'user_id' => $userStreak->user_id,
                        'notification_type' => 'streak_progress',
                        'streak_type' => $userStreak->streak_type,
                        'streak_count' => $streakResult['current_streak'],
                    ])->delay(now()->addMinutes(10));
                }
            }

            // Schedule reminder for tomorrow if streak is active
            if ($userStreak->is_active && config('growth.gamification.streaks.enabled')) {
                $reminderHour = config('growth.gamification.streaks.reminder_hour', 20);
                $reminderTime = now()->addDay()->setHour($reminderHour)->setMinute(0)->setSecond(0);
                
                SendStreakNotificationJob::dispatch([
                    'user_id' => $userStreak->user_id,
                    'notification_type' => 'streak_reminder',
                    'streak_type' => $userStreak->streak_type,
                    'streak_count' => $streakResult['current_streak'],
                ])->delay($reminderTime);
            }

        } catch (\Exception $e) {
            Log::warning('Failed to schedule streak notifications', [
                'user_id' => $userStreak->user_id,
                'streak_type' => $userStreak->streak_type,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Check and update streaks that might be broken
     */
    public function checkBrokenStreaks(): int
    {
        $brokenCount = 0;
        
        UserStreak::active()
            ->atRisk()
            ->chunk(100, function ($streaks) use (&$brokenCount) {
                foreach ($streaks as $streak) {
                    if ($streak->checkIfBroken()) {
                        $brokenCount++;
                        
                        // Send streak broken notification
                        SendStreakNotificationJob::dispatch([
                            'user_id' => $streak->user_id,
                            'notification_type' => 'streak_broken',
                            'streak_type' => $streak->streak_type,
                            'streak_count' => $streak->current_streak,
                        ])->delay(now()->addMinutes(30));
                        
                        // Fire analytics event
                        event('growth.streak_broken', [
                            'user_id' => $streak->user_id,
                            'streak_type' => $streak->streak_type,
                            'broken_streak_count' => $streak->current_streak,
                        ]);
                    }
                }
            });

        return $brokenCount;
    }
}