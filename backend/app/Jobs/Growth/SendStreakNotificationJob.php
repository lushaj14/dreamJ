<?php

namespace App\Jobs\Growth;

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendStreakNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private array $notificationData
    ) {}

    /**
     * Execute the job
     */
    public function handle(NotificationService $notificationService): void
    {
        try {
            $userId = $this->notificationData['user_id'];
            $user = User::find($userId);

            if (!$user) {
                Log::warning('User not found for streak notification', ['user_id' => $userId]);
                return;
            }

            // Check if user has opted out of notifications
            if (!$this->shouldSendNotification($user)) {
                Log::info('Skipping streak notification - user opted out', ['user_id' => $userId]);
                return;
            }

            $notificationType = $this->notificationData['notification_type'];
            $streakType = $this->notificationData['streak_type'];
            $streakCount = $this->notificationData['streak_count'];

            $message = $this->buildNotificationMessage($notificationType, $streakType, $streakCount);

            if (!$message) {
                Log::warning('Could not build streak notification message', [
                    'notification_type' => $notificationType,
                    'streak_type' => $streakType,
                ]);
                return;
            }

            // Send push notification
            if ($user->push_notifications_enabled) {
                $notificationService->sendPushNotification($user, [
                    'title' => $message['title'],
                    'body' => $message['body'],
                    'data' => [
                        'type' => 'streak_notification',
                        'notification_type' => $notificationType,
                        'streak_type' => $streakType,
                        'streak_count' => $streakCount,
                        'action' => $message['action'] ?? null,
                    ],
                ]);
            }

            // Send in-app notification
            $notificationService->sendInAppNotification($user, [
                'type' => 'streak',
                'title' => $message['title'],
                'body' => $message['body'],
                'icon' => $message['icon'],
                'data' => $this->notificationData,
            ]);

            Log::info('Streak notification sent successfully', [
                'user_id' => $userId,
                'notification_type' => $notificationType,
                'streak_count' => $streakCount,
            ]);

            // Track analytics event
            event('growth.notification_sent', [
                'user_id' => $userId,
                'notification_type' => 'streak',
                'notification_subtype' => $notificationType,
                'streak_type' => $streakType,
                'streak_count' => $streakCount,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send streak notification', [
                'notification_data' => $this->notificationData,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }

    /**
     * Check if notification should be sent to user
     */
    private function shouldSendNotification(User $user): bool
    {
        // Check if user has opted out of growth notifications
        if (!$user->growth_notifications_enabled) {
            return false;
        }

        // Check if user is within quiet hours
        $now = now()->setTimezone($user->timezone ?? config('app.timezone'));
        $quietHourStart = 22; // 10 PM
        $quietHourEnd = 7;    // 7 AM

        if ($now->hour >= $quietHourStart || $now->hour < $quietHourEnd) {
            // Schedule for later during active hours
            $activeHour = 9; // 9 AM
            $nextActiveTime = $now->hour < $quietHourEnd 
                ? $now->setHour($activeHour)->setMinute(0)->setSecond(0)
                : $now->addDay()->setHour($activeHour)->setMinute(0)->setSecond(0);

            // Reschedule the job
            self::dispatch($this->notificationData)->delay($nextActiveTime);
            return false;
        }

        // Check notification frequency limits
        $recentNotifications = $user->notifications()
            ->where('type', 'streak')
            ->where('created_at', '>', now()->subHours(2))
            ->count();

        if ($recentNotifications >= 3) {
            Log::info('Skipping streak notification - frequency limit reached', [
                'user_id' => $user->id,
                'recent_notifications' => $recentNotifications,
            ]);
            return false;
        }

        return true;
    }

    /**
     * Build notification message based on type and context
     */
    private function buildNotificationMessage(string $type, string $streakType, int $streakCount): ?array
    {
        $streakDisplayNames = [
            'dream_recording' => 'rüya kaydetme',
            'ai_analysis' => 'rüya analizi',
            'community_engagement' => 'topluluk katılımı',
        ];

        $streakDisplayName = $streakDisplayNames[$streakType] ?? 'aktivite';

        switch ($type) {
            case 'milestone_achieved':
                return [
                    'title' => '🎉 Tebrikler! Önemli bir başarı!',
                    'body' => "{$streakCount} günlük {$streakDisplayName} serinizi tamamladınız!",
                    'icon' => '🏆',
                    'action' => 'open_insights',
                ];

            case 'streak_progress':
                return [
                    'title' => "🔥 {$streakCount} günlük seri!",
                    'body' => "{$streakDisplayName} seriniz güçleniyor. Böyle devam edin!",
                    'icon' => '🔥',
                    'action' => 'continue_streak',
                ];

            case 'streak_reminder':
                $messages = [
                    'Serinizi kaybetmeyin! Bugün bir rüya kaydetme zamanı.',
                    "⏰ {$streakCount} günlük serinizi sürdürün!",
                    'Rüya günlüğünüz sizi bekliyor. Serinizi devam ettirin!',
                ];
                return [
                    'title' => 'Seri Hatırlatması',
                    'body' => $messages[array_rand($messages)],
                    'icon' => '⏰',
                    'action' => 'record_dream',
                ];

            case 'streak_broken':
                return [
                    'title' => '💔 Seri kırıldı',
                    'body' => "{$streakCount} günlük {$streakDisplayName} seriniz sona erdi. Yeni bir seri başlatmaya ne dersiniz?",
                    'icon' => '💫',
                    'action' => 'restart_streak',
                ];

            default:
                return null;
        }
    }

    /**
     * The job failed to process
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Streak notification job failed', [
            'notification_data' => $this->notificationData,
            'error' => $exception->getMessage(),
        ]);

        // Track failed notification for analytics
        event('growth.notification_failed', [
            'user_id' => $this->notificationData['user_id'] ?? null,
            'notification_type' => 'streak',
            'error' => $exception->getMessage(),
        ]);
    }
}