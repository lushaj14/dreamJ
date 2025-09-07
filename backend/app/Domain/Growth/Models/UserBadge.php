<?php

namespace App\Domain\Growth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBadge extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'badge_type',
        'badge_level',
        'earned_at',
        'progress',
        'metadata',
    ];

    protected $casts = [
        'earned_at' => 'datetime',
        'progress' => 'integer',
        'metadata' => 'array',
    ];

    // Badge types
    const TYPE_FIRST_DREAM = 'first_dream';
    const TYPE_DREAM_STREAK = 'dream_streak';
    const TYPE_COMMUNITY_ENGAGEMENT = 'community_engagement';
    const TYPE_AI_ANALYSIS_COUNT = 'ai_analysis_count';
    const TYPE_YEARLY_REPORT = 'yearly_report_generated';
    const TYPE_REFERRAL_MASTER = 'referral_master';
    const TYPE_PREMIUM_SUBSCRIBER = 'premium_subscriber';
    const TYPE_EARLY_BIRD = 'early_bird';
    const TYPE_NIGHT_OWL = 'night_owl';
    const TYPE_DREAM_COLLECTOR = 'dream_collector';

    /**
     * Get the user who owns this badge
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get badge display information
     */
    public function getDisplayInfoAttribute(): array
    {
        return $this->getBadgeInfo($this->badge_type, $this->badge_level);
    }

    /**
     * Get badge information based on type and level
     */
    public static function getBadgeInfo(string $type, int $level = 1): array
    {
        $badges = [
            self::TYPE_FIRST_DREAM => [
                'name' => 'Rüya Başlangıcı',
                'description' => 'İlk rüyanı kaydetti',
                'icon' => '🌙',
                'color' => '#4A90E2',
                'rarity' => 'common',
            ],
            self::TYPE_DREAM_STREAK => [
                1 => [
                    'name' => 'Haftalık Rüyacı',
                    'description' => '7 gün üst üste rüya kaydetti',
                    'icon' => '🔥',
                    'color' => '#F5A623',
                    'rarity' => 'common',
                ],
                2 => [
                    'name' => 'Aylık Rüyacı',
                    'description' => '30 gün üst üste rüya kaydetti',
                    'icon' => '⚡',
                    'color' => '#D0021B',
                    'rarity' => 'rare',
                ],
                3 => [
                    'name' => 'Rüya Ustası',
                    'description' => '100 gün üst üste rüya kaydetti',
                    'icon' => '👑',
                    'color' => '#9013FE',
                    'rarity' => 'legendary',
                ],
            ],
            self::TYPE_COMMUNITY_ENGAGEMENT => [
                'name' => 'Sosyal Rüyacı',
                'description' => 'Toplulukta aktif olarak katılım sağladı',
                'icon' => '🤝',
                'color' => '#50E3C2',
                'rarity' => 'uncommon',
            ],
            self::TYPE_AI_ANALYSIS_COUNT => [
                1 => [
                    'name' => 'Analiz Meraklısı',
                    'description' => '50 rüya analizi yaptırdı',
                    'icon' => '🧠',
                    'color' => '#7ED321',
                    'rarity' => 'uncommon',
                ],
                2 => [
                    'name' => 'Bilinçaltı Kaşifi',
                    'description' => '100 rüya analizi yaptırdı',
                    'icon' => '🔍',
                    'color' => '#BD10E0',
                    'rarity' => 'rare',
                ],
            ],
            self::TYPE_YEARLY_REPORT => [
                'name' => 'Yıllık Arkeolog',
                'description' => 'İlk yıllık raporunu oluşturdu',
                'icon' => '📊',
                'color' => '#4A90E2',
                'rarity' => 'uncommon',
            ],
            self::TYPE_REFERRAL_MASTER => [
                'name' => 'Rüya Elçisi',
                'description' => '5 arkadaşını uygulamaya davet etti',
                'icon' => '🎯',
                'color' => '#F5A623',
                'rarity' => 'rare',
            ],
            self::TYPE_PREMIUM_SUBSCRIBER => [
                'name' => 'Premium Rüyacı',
                'description' => 'Premium üyeliğe geçti',
                'icon' => '💎',
                'color' => '#9013FE',
                'rarity' => 'rare',
            ],
            self::TYPE_EARLY_BIRD => [
                'name' => 'Erken Kuş',
                'description' => 'Sabah saatlerinde rüya kaydı yapıyor',
                'icon' => '🌅',
                'color' => '#F8E71C',
                'rarity' => 'uncommon',
            ],
            self::TYPE_NIGHT_OWL => [
                'name' => 'Gece Baykuşu',
                'description' => 'Gece saatlerinde rüya kaydı yapıyor',
                'icon' => '🦉',
                'color' => '#4A4A4A',
                'rarity' => 'uncommon',
            ],
            self::TYPE_DREAM_COLLECTOR => [
                1 => [
                    'name' => 'Rüya Koleksiyoncusu',
                    'description' => '100 rüya kaydetti',
                    'icon' => '📚',
                    'color' => '#50E3C2',
                    'rarity' => 'uncommon',
                ],
                2 => [
                    'name' => 'Rüya Arşivcisi',
                    'description' => '500 rüya kaydetti',
                    'icon' => '🏛️',
                    'color' => '#BD10E0',
                    'rarity' => 'rare',
                ],
                3 => [
                    'name' => 'Rüya Kütüphanecisi',
                    'description' => '1000 rüya kaydetti',
                    'icon' => '📖',
                    'color' => '#9013FE',
                    'rarity' => 'legendary',
                ],
            ],
        ];

        $badgeData = $badges[$type] ?? null;
        
        if (!$badgeData) {
            return [
                'name' => 'Bilinmeyen Rozet',
                'description' => 'Bilinmeyen rozet türü',
                'icon' => '❓',
                'color' => '#CCCCCC',
                'rarity' => 'common',
            ];
        }

        // If badge has levels, get the specific level
        if (isset($badgeData[1]) || isset($badgeData[2])) {
            return $badgeData[$level] ?? $badgeData[1] ?? $badgeData;
        }

        return $badgeData;
    }

    /**
     * Check if user qualifies for a specific badge
     */
    public static function checkUserQualification(User $user, string $badgeType): array
    {
        $thresholds = config('growth.gamification.badges.thresholds', []);
        $qualified = false;
        $progress = 0;
        $target = 0;
        $level = 1;

        switch ($badgeType) {
            case self::TYPE_FIRST_DREAM:
                $dreamCount = $user->dreams()->count();
                $target = 1;
                $progress = min($dreamCount, $target);
                $qualified = $dreamCount >= $target;
                break;

            case self::TYPE_DREAM_STREAK:
                $streak = $user->streaks()->where('streak_type', UserStreak::TYPE_DREAM_RECORDING)->first();
                $currentStreak = $streak ? $streak->longest_streak : 0;
                
                if ($currentStreak >= 100) {
                    $level = 3;
                    $target = 100;
                    $qualified = true;
                } elseif ($currentStreak >= 30) {
                    $level = 2;
                    $target = 30;
                    $qualified = true;
                } elseif ($currentStreak >= 7) {
                    $level = 1;
                    $target = 7;
                    $qualified = true;
                } else {
                    $target = 7;
                }
                $progress = min($currentStreak, $target);
                break;

            case self::TYPE_COMMUNITY_ENGAGEMENT:
                $engagementCount = $user->communityPosts()->count() + 
                                 $user->communityReactions()->count();
                $target = $thresholds['community_engagement'] ?? 10;
                $progress = min($engagementCount, $target);
                $qualified = $engagementCount >= $target;
                break;

            case self::TYPE_AI_ANALYSIS_COUNT:
                $analysisCount = $user->dreams()->whereHas('analyses')->count();
                
                if ($analysisCount >= 100) {
                    $level = 2;
                    $target = 100;
                    $qualified = true;
                } elseif ($analysisCount >= 50) {
                    $level = 1;
                    $target = 50;
                    $qualified = true;
                } else {
                    $target = 50;
                }
                $progress = min($analysisCount, $target);
                break;

            case self::TYPE_REFERRAL_MASTER:
                $referralCount = $user->referralLinks()
                    ->whereHas('referrals', function ($q) {
                        $q->where('status', Referral::STATUS_COMPLETED);
                    })->count();
                $target = 5;
                $progress = min($referralCount, $target);
                $qualified = $referralCount >= $target;
                break;

            case self::TYPE_DREAM_COLLECTOR:
                $dreamCount = $user->dreams()->count();
                
                if ($dreamCount >= 1000) {
                    $level = 3;
                    $target = 1000;
                    $qualified = true;
                } elseif ($dreamCount >= 500) {
                    $level = 2;
                    $target = 500;
                    $qualified = true;
                } elseif ($dreamCount >= 100) {
                    $level = 1;
                    $target = 100;
                    $qualified = true;
                } else {
                    $target = 100;
                }
                $progress = min($dreamCount, $target);
                break;

            default:
                return [
                    'qualified' => false,
                    'progress' => 0,
                    'target' => 0,
                    'level' => 1,
                ];
        }

        return [
            'qualified' => $qualified,
            'progress' => $progress,
            'target' => $target,
            'level' => $level,
        ];
    }

    /**
     * Scope to get badges by type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('badge_type', $type);
    }

    /**
     * Scope to get badges earned within a date range
     */
    public function scopeEarnedBetween($query, $startDate, $endDate)
    {
        return $query->whereBetween('earned_at', [$startDate, $endDate]);
    }
}