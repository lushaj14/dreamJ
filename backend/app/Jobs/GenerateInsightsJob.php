<?php

namespace App\Jobs;

use App\Domain\Auth\Models\User;
use App\Domain\Insights\Models\Insight;
use App\Domain\Dreams\Models\Dream;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GenerateInsightsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(
        private int $userId,
        private ?string $insightType = null
    ) {
        $this->queue = 'insights';
    }

    public function handle(): void
    {
        $user = User::find($this->userId);
        if (!$user) return;

        $types = $this->insightType ? [$this->insightType] : ['monthly', 'yearly', 'trends'];

        foreach ($types as $type) {
            $this->generateInsight($user, $type);
        }
    }

    private function generateInsight(User $user, string $type): void
    {
        $period = $this->getPeriod($type);
        $data = $this->computeInsightData($user, $type, $period);
        
        if (empty($data)) {
            return;
        }

        Insight::updateOrCreate(
            [
                'user_id' => $user->id,
                'type' => $type,
                'period' => $period,
            ],
            [
                'data' => $data,
                'computed_at' => now(),
                'expires_at' => $this->getExpirationDate($type),
            ]
        );
    }

    private function getPeriod(string $type): string
    {
        return match($type) {
            'yearly' => now()->year,
            'monthly' => now()->format('Y-m'),
            'weekly' => now()->format('Y-\WW'),
            'trends' => 'last-30-days',
            default => now()->format('Y-m-d')
        };
    }

    private function computeInsightData(User $user, string $type, string $period): array
    {
        return match($type) {
            'yearly' => $this->computeYearlyInsights($user),
            'monthly' => $this->computeMonthlyInsights($user),
            'trends' => $this->computeTrendInsights($user),
            default => []
        };
    }

    private function computeYearlyInsights(User $user): array
    {
        $startOfYear = now()->startOfYear();
        $endOfYear = now()->endOfYear();

        $dreams = Dream::with('analysis')
            ->where('user_id', $user->id)
            ->whereBetween('dream_date', [$startOfYear, $endOfYear])
            ->get();

        if ($dreams->isEmpty()) {
            return [];
        }

        $analyzedDreams = $dreams->whereNotNull('analysis');
        
        // Compute various insights
        $emotionDistribution = $this->computeEmotionDistribution($analyzedDreams);
        $symbolFrequency = $this->computeSymbolFrequency($analyzedDreams);
        $themeAnalysis = $this->computeThemeAnalysis($analyzedDreams);
        $sleepQualityTrends = $this->computeSleepQualityTrends($dreams);
        $lucidDreamStats = $this->computeLucidDreamStats($dreams);

        return [
            'summary' => [
                'total_dreams' => $dreams->count(),
                'analyzed_dreams' => $analyzedDreams->count(),
                'lucid_dreams' => $dreams->where('is_lucid', true)->count(),
                'nightmares' => $dreams->where('is_nightmare', true)->count(),
                'average_sleep_quality' => $dreams->whereNotNull('sleep_quality')->avg('sleep_quality'),
            ],
            'emotions' => $emotionDistribution,
            'symbols' => $symbolFrequency,
            'themes' => $themeAnalysis,
            'sleep_quality' => $sleepQualityTrends,
            'lucid_dreams' => $lucidDreamStats,
            'monthly_breakdown' => $this->computeMonthlyBreakdown($dreams),
            'insights' => $this->generatePersonalInsights($dreams, $analyzedDreams),
        ];
    }

    private function computeMonthlyInsights(User $user): array
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        $dreams = Dream::with('analysis')
            ->where('user_id', $user->id)
            ->whereBetween('dream_date', [$startOfMonth, $endOfMonth])
            ->get();

        if ($dreams->isEmpty()) {
            return [];
        }

        $analyzedDreams = $dreams->whereNotNull('analysis');

        return [
            'period' => now()->format('F Y'),
            'summary' => [
                'total_dreams' => $dreams->count(),
                'analyzed_dreams' => $analyzedDreams->count(),
                'lucid_dreams' => $dreams->where('is_lucid', true)->count(),
                'nightmares' => $dreams->where('is_nightmare', true)->count(),
                'average_sleep_quality' => $dreams->whereNotNull('sleep_quality')->avg('sleep_quality'),
            ],
            'emotions' => $this->computeEmotionDistribution($analyzedDreams),
            'top_symbols' => $this->getTopSymbols($analyzedDreams, 5),
            'dominant_themes' => $this->getDominantThemes($analyzedDreams, 3),
            'weekly_pattern' => $this->computeWeeklyPattern($dreams),
            'insights' => $this->generateMonthlyInsights($dreams, $analyzedDreams),
        ];
    }

    private function computeTrendInsights(User $user): array
    {
        $last30Days = now()->subDays(30);
        
        $dreams = Dream::with('analysis')
            ->where('user_id', $user->id)
            ->where('dream_date', '>=', $last30Days)
            ->orderBy('dream_date')
            ->get();

        if ($dreams->count() < 5) {
            return [];
        }

        return [
            'period' => 'Last 30 days',
            'dream_frequency_trend' => $this->computeFrequencyTrend($dreams),
            'emotion_trends' => $this->computeEmotionTrends($dreams),
            'sleep_quality_trend' => $this->computeSleepQualityTrend($dreams),
            'lucid_dream_trend' => $this->computeLucidDreamTrend($dreams),
            'recurring_patterns' => $this->findRecurringPatterns($dreams),
            'predictions' => $this->generatePredictions($dreams),
        ];
    }

    private function computeEmotionDistribution($dreams): array
    {
        $emotions = [];
        
        foreach ($dreams as $dream) {
            if ($dream->analysis && $dream->analysis->emotions) {
                foreach ($dream->analysis->emotions as $emotion) {
                    $emotionName = $emotion['emotion'] ?? 'unknown';
                    $score = $emotion['score'] ?? 0;
                    
                    if (!isset($emotions[$emotionName])) {
                        $emotions[$emotionName] = ['total_score' => 0, 'count' => 0];
                    }
                    
                    $emotions[$emotionName]['total_score'] += $score;
                    $emotions[$emotionName]['count']++;
                }
            }
        }

        // Calculate averages and format
        $result = [];
        foreach ($emotions as $emotion => $data) {
            $result[] = [
                'emotion' => $emotion,
                'average_intensity' => round($data['total_score'] / $data['count'], 2),
                'frequency' => $data['count'],
                'percentage' => round(($data['count'] / $dreams->count()) * 100, 1)
            ];
        }

        return collect($result)->sortByDesc('frequency')->values()->toArray();
    }

    private function computeSymbolFrequency($dreams): array
    {
        $symbols = [];
        
        foreach ($dreams as $dream) {
            if ($dream->analysis && $dream->analysis->symbols) {
                foreach ($dream->analysis->symbols as $symbol) {
                    $symbolName = $symbol['symbol'] ?? 'unknown';
                    $symbols[$symbolName] = ($symbols[$symbolName] ?? 0) + 1;
                }
            }
        }

        arsort($symbols);
        
        $result = [];
        foreach (array_slice($symbols, 0, 10) as $symbol => $count) {
            $result[] = [
                'symbol' => $symbol,
                'frequency' => $count,
                'percentage' => round(($count / $dreams->count()) * 100, 1)
            ];
        }

        return $result;
    }

    private function computeThemeAnalysis($dreams): array
    {
        $themes = [];
        
        foreach ($dreams as $dream) {
            if ($dream->analysis && $dream->analysis->themes) {
                foreach ($dream->analysis->themes as $theme) {
                    $themes[$theme] = ($themes[$theme] ?? 0) + 1;
                }
            }
        }

        arsort($themes);
        
        $result = [];
        foreach (array_slice($themes, 0, 5) as $theme => $count) {
            $result[] = [
                'theme' => $theme,
                'frequency' => $count,
                'percentage' => round(($count / $dreams->count()) * 100, 1)
            ];
        }

        return $result;
    }

    private function computeSleepQualityTrends($dreams): array
    {
        return $dreams->whereNotNull('sleep_quality')
            ->groupBy(function ($dream) {
                return $dream->dream_date->format('Y-m');
            })
            ->map(function ($monthDreams) {
                return [
                    'average' => round($monthDreams->avg('sleep_quality'), 1),
                    'count' => $monthDreams->count()
                ];
            })->toArray();
    }

    private function generatePersonalInsights($dreams, $analyzedDreams): array
    {
        $insights = [];

        // Sleep quality insight
        $avgSleepQuality = $dreams->whereNotNull('sleep_quality')->avg('sleep_quality');
        if ($avgSleepQuality) {
            if ($avgSleepQuality >= 8) {
                $insights[] = "Uyku kalitiniz çok iyi! Bu, rüyalarınızın da daha olumlu olmasını sağlıyor.";
            } elseif ($avgSleepQuality <= 5) {
                $insights[] = "Uyku kalitinizi iyileştirmek rüya deneyimlerinizi de geliştirebilir.";
            }
        }

        // Lucid dream insight
        $lucidPercentage = ($dreams->where('is_lucid', true)->count() / $dreams->count()) * 100;
        if ($lucidPercentage > 10) {
            $insights[] = "Yüksek bilinçli rüya oranınız dikkat çekici! Bu özel bir yetenek.";
        }

        // Emotion insight
        $emotions = $this->computeEmotionDistribution($analyzedDreams);
        if (!empty($emotions)) {
            $dominantEmotion = $emotions[0]['emotion'] ?? null;
            if ($dominantEmotion === 'kaygı' && $emotions[0]['percentage'] > 60) {
                $insights[] = "Rüyalarınızda yoğun kaygı görülüyor. Rahatlatıcı aktiviteler deneyebilirsiniz.";
            } elseif ($dominantEmotion === 'mutluluk' && $emotions[0]['percentage'] > 50) {
                $insights[] = "Rüyalarınız genellikle mutluluk dolu! Bu harika bir işaret.";
            }
        }

        return $insights;
    }

    // Additional helper methods would be implemented here...

    private function computeMonthlyBreakdown($dreams): array
    {
        return $dreams->groupBy(function ($dream) {
            return $dream->dream_date->month;
        })->map(function ($monthDreams, $month) {
            return [
                'month' => Carbon::create()->month($month)->format('F'),
                'count' => $monthDreams->count(),
                'lucid_count' => $monthDreams->where('is_lucid', true)->count(),
                'nightmare_count' => $monthDreams->where('is_nightmare', true)->count(),
            ];
        })->values()->toArray();
    }

    private function getExpirationDate(string $type): Carbon
    {
        return match($type) {
            'yearly' => now()->addYear(),
            'monthly' => now()->addMonth(),
            'weekly' => now()->addWeek(),
            'trends' => now()->addHours(6),
            default => now()->addDay()
        };
    }

    // Placeholder methods for additional computations
    private function computeLucidDreamStats($dreams): array { return []; }
    private function getTopSymbols($dreams, int $limit): array { return []; }
    private function getDominantThemes($dreams, int $limit): array { return []; }
    private function computeWeeklyPattern($dreams): array { return []; }
    private function generateMonthlyInsights($dreams, $analyzedDreams): array { return []; }
    private function computeFrequencyTrend($dreams): array { return []; }
    private function computeEmotionTrends($dreams): array { return []; }
    private function computeSleepQualityTrend($dreams): array { return []; }
    private function computeLucidDreamTrend($dreams): array { return []; }
    private function findRecurringPatterns($dreams): array { return []; }
    private function generatePredictions($dreams): array { return []; }
}