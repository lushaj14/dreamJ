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

class SendLifecycleNotificationJob implements ShouldQueue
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
                Log::warning('User not found for lifecycle notification', ['user_id' => $userId]);
                return;
            }

            // Check if user has opted out of notifications
            if (!$this->shouldSendNotification($user)) {
                Log::info('Skipping lifecycle notification - user opted out', ['user_id' => $userId]);
                return;
            }

            $campaignType = $this->notificationData['campaign_type'];
            $campaignStage = $this->notificationData['campaign_stage'] ?? 'default';

            $message = $this->buildNotificationMessage($campaignType, $campaignStage, $user);

            if (!$message) {
                Log::warning('Could not build lifecycle notification message', [
                    'campaign_type' => $campaignType,
                    'campaign_stage' => $campaignStage,
                ]);
                return;
            }

            // Send push notification
            if ($user->push_notifications_enabled) {
                $notificationService->sendPushNotification($user, [
                    'title' => $message['title'],
                    'body' => $message['body'],
                    'data' => [
                        'type' => 'lifecycle_notification',
                        'campaign_type' => $campaignType,
                        'campaign_stage' => $campaignStage,
                        'action' => $message['action'] ?? null,
                    ],
                ]);
            }

            // Send email if configured
            if ($user->email_notifications_enabled && ($message['email'] ?? false)) {
                $notificationService->sendEmailNotification($user, [
                    'template' => $message['email_template'],
                    'subject' => $message['email_subject'],
                    'data' => array_merge($this->notificationData, [
                        'user_name' => $user->name,
                        'app_url' => config('app.frontend_url'),
                    ]),
                ]);
            }

            // Send in-app notification
            $notificationService->sendInAppNotification($user, [
                'type' => 'lifecycle',
                'campaign_type' => $campaignType,
                'title' => $message['title'],
                'body' => $message['body'],
                'icon' => $message['icon'],
                'data' => $this->notificationData,
            ]);

            Log::info('Lifecycle notification sent successfully', [
                'user_id' => $userId,
                'campaign_type' => $campaignType,
                'campaign_stage' => $campaignStage,
            ]);

            // Track analytics event
            event('growth.lifecycle_notification_sent', [
                'user_id' => $userId,
                'campaign_type' => $campaignType,
                'campaign_stage' => $campaignStage,
                'channel' => $user->push_notifications_enabled ? 'push' : 'in_app',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send lifecycle notification', [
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
        // Check if user has opted out of lifecycle notifications
        if (!$user->lifecycle_notifications_enabled) {
            return false;
        }

        // Check if user is within quiet hours
        $now = now()->setTimezone($user->timezone ?? config('app.timezone'));
        $quietHourStart = 22; // 10 PM
        $quietHourEnd = 7;    // 7 AM

        if ($now->hour >= $quietHourStart || $now->hour < $quietHourEnd) {
            // Reschedule for later during active hours
            $activeHour = 9; // 9 AM
            $nextActiveTime = $now->hour < $quietHourEnd 
                ? $now->setHour($activeHour)->setMinute(0)->setSecond(0)
                : $now->addDay()->setHour($activeHour)->setMinute(0)->setSecond(0);

            self::dispatch($this->notificationData)->delay($nextActiveTime);
            return false;
        }

        // Check notification frequency limits
        $recentNotifications = $user->notifications()
            ->where('type', 'lifecycle')
            ->where('created_at', '>', now()->subHours(4))
            ->count();

        if ($recentNotifications >= 2) {
            Log::info('Skipping lifecycle notification - frequency limit reached', [
                'user_id' => $user->id,
                'recent_notifications' => $recentNotifications,
            ]);
            return false;
        }

        return true;
    }

    /**
     * Build notification message based on campaign type and stage
     */
    private function buildNotificationMessage(string $campaignType, string $campaignStage, User $user): ?array
    {
        $userName = $user->name ?: 'Rüyacı';

        switch ($campaignType) {
            case 'onboarding':
                return $this->getOnboardingMessage($campaignStage, $userName);
            
            case 'retention':
                return $this->getRetentionMessage($campaignStage, $userName);
            
            case 'winback':
                return $this->getWinbackMessage($campaignStage, $userName);
            
            case 'milestone':
                return $this->getMilestoneMessage($campaignStage, $userName);
            
            default:
                return null;
        }
    }

    private function getOnboardingMessage(string $stage, string $userName): array
    {
        switch ($stage) {
            case 'welcome':
                return [
                    'title' => "Hoş geldin, {$userName}! 🌙",
                    'body' => 'DreamJournal\'a katıldığın için teşekkürler. İlk rüyanı kaydetmeye hazır mısın?',
                    'icon' => '🌙',
                    'action' => 'record_dream',
                    'email' => true,
                    'email_template' => 'welcome',
                    'email_subject' => 'DreamJournal\'a Hoş Geldin!',
                ];

            case 'first_dream_reminder':
                return [
                    'title' => 'İlk rüyanı kaydet 📝',
                    'body' => 'Henüz ilk rüyanı kaydetmedin. Hemen şimdi başlayarak bilinçaltı yolculuğuna çık!',
                    'icon' => '📝',
                    'action' => 'record_dream',
                ];

            case 'second_dream_reminder':
                return [
                    'title' => 'Rüya serini başlat ⚡',
                    'body' => 'İkinci rüyanı kaydederek seri oluşturmaya başla ve özel rozetler kazan!',
                    'icon' => '⚡',
                    'action' => 'record_dream',
                ];

            case 'community_intro':
                return [
                    'title' => 'Topluluğu keşfet 🤝',
                    'body' => 'Binlerce kişi rüyalarını paylaşıyor. Sen de topluluğa katıl, benzer rüyaları keşfet!',
                    'icon' => '🤝',
                    'action' => 'explore_community',
                ];

            default:
                return null;
        }
    }

    private function getRetentionMessage(string $stage, string $userName): array
    {
        switch ($stage) {
            case 'inactive_7days':
                return [
                    'title' => "Seni özledik, {$userName}! 💙",
                    'body' => 'Son 7 gündür rüya kaydetmedin. Bilinçaltın seni bekliyor!',
                    'icon' => '💙',
                    'action' => 'record_dream',
                ];

            case 'inactive_14days':
                return [
                    'title' => 'Rüya günlüğün seni bekliyor 📚',
                    'body' => '14 gündür yoktun. Geri döndüğün için premium günler kazanabilirsin!',
                    'icon' => '📚',
                    'action' => 'record_dream',
                ];

            case 'inactive_30days':
                return [
                    'title' => 'Uzun bir aradan sonra... 🌅',
                    'body' => 'Bir ay geçti. Yeni özelliklerimizi keşfet ve rüya yolculuğuna geri dön!',
                    'icon' => '🌅',
                    'action' => 'explore_features',
                    'email' => true,
                    'email_template' => 'comeback_offer',
                    'email_subject' => 'Geri Dönüş Teklifin Seni Bekliyor!',
                ];

            case 'streak_break_reminder':
                return [
                    'title' => 'Serin kırılmak üzere! ⏰',
                    'body' => 'Bugün rüya kaydetmezsen serin sıfırlanacak. Hemen kaydet!',
                    'icon' => '⏰',
                    'action' => 'record_dream',
                ];

            default:
                return null;
        }
    }

    private function getWinbackMessage(string $stage, string $userName): array
    {
        switch ($stage) {
            case 'churned_1day':
                return [
                    'title' => 'Geri dön ve bonus kazan! 🎁',
                    'body' => 'Seni geri görmek için 3 gün premium hediye ediyoruz. Hemen başla!',
                    'icon' => '🎁',
                    'action' => 'claim_bonus',
                    'email' => true,
                    'email_template' => 'winback_bonus',
                    'email_subject' => 'Özel Geri Dönüş Bonusun!',
                ];

            case 'churned_7days':
                return [
                    'title' => 'Yeni özellikleri keşfet! ✨',
                    'body' => 'Yokken çok şey değişti. AI analizler güçlendi, yeni rozetler eklendi!',
                    'icon' => '✨',
                    'action' => 'explore_new_features',
                ];

            case 'churned_21days':
                return [
                    'title' => 'Son şans: %50 indirim! 💰',
                    'body' => 'Sadece sana özel: Premium\'da %50 indirim. Bu fırsat kaçmaz!',
                    'icon' => '💰',
                    'action' => 'claim_discount',
                    'email' => true,
                    'email_template' => 'final_offer',
                    'email_subject' => 'Son Şansın: %50 İndirim',
                ];

            default:
                return null;
        }
    }

    private function getMilestoneMessage(string $stage, string $userName): array
    {
        $milestoneData = $this->notificationData['milestone_data'] ?? [];
        $count = $milestoneData['count'] ?? 0;
        $type = $milestoneData['type'] ?? 'dream';

        switch ($stage) {
            case 'dream_milestone':
                return [
                    'title' => "🎉 {$count}. rüyan tebrikler!",
                    'body' => "Harika! {$count} rüya kaydettin ve bilinçaltı yolculuğunda büyük mesafe aldın.",
                    'icon' => '🎉',
                    'action' => 'view_insights',
                ];

            case 'analysis_milestone':
                return [
                    'title' => "🧠 {$count} analiz tamamlandı!",
                    'body' => "Bilinçaltını keşfetmede uzmanlaşıyorsun. Yıllık raporuna göz at!",
                    'icon' => '🧠',
                    'action' => 'view_yearly_report',
                ];

            case 'streak_milestone':
                return [
                    'title' => "🔥 {$count} günlük seri!",
                    'body' => "İnanılmaz disiplin! Bu seriyi sürdürmeye devam et, özel rozet kazanabilirsin.",
                    'icon' => '🔥',
                    'action' => 'view_badges',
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
        Log::error('Lifecycle notification job failed', [
            'notification_data' => $this->notificationData,
            'error' => $exception->getMessage(),
        ]);

        // Track failed notification for analytics
        event('growth.lifecycle_notification_failed', [
            'user_id' => $this->notificationData['user_id'] ?? null,
            'campaign_type' => $this->notificationData['campaign_type'] ?? null,
            'error' => $exception->getMessage(),
        ]);
    }
}