<?php

namespace App\Domain\Growth\Services;

use App\Domain\Growth\Models\ABTestParticipant;
use App\Domain\Growth\Models\ABTestConversion;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ABTestingService
{
    /**
     * Get variant for a user in a specific experiment
     */
    public function getVariantForUser(int $userId, string $experiment): string
    {
        // Check if A/B testing is enabled
        if (!config('growth.ab_testing.enabled')) {
            return $this->getControlVariant($experiment);
        }

        // Check if experiment exists and is enabled
        $experimentConfig = config("growth.ab_testing.experiments.{$experiment}");
        if (!$experimentConfig || !($experimentConfig['enabled'] ?? false)) {
            return $this->getControlVariant($experiment);
        }

        // Check cache first
        $cacheKey = "ab_test:{$experiment}:{$userId}";
        $cachedVariant = Cache::get($cacheKey);
        if ($cachedVariant) {
            return $cachedVariant;
        }

        // Check if user is already assigned to this experiment
        $participant = ABTestParticipant::where('user_id', $userId)
            ->where('experiment', $experiment)
            ->first();

        if ($participant) {
            $variant = $participant->variant;
        } else {
            // Assign new variant based on traffic split
            $variant = $this->assignVariant($userId, $experiment, $experimentConfig);
            
            // Create participant record
            ABTestParticipant::create([
                'user_id' => $userId,
                'experiment' => $experiment,
                'variant' => $variant,
                'assigned_at' => now(),
                'cohort' => $this->getUserCohort($userId),
                'metadata' => [
                    'user_agent' => request()->header('User-Agent'),
                    'ip_hash' => hash('sha256', request()->ip() ?? 'unknown'),
                ],
            ]);
        }

        // Cache for 24 hours
        Cache::put($cacheKey, $variant, 24 * 60 * 60);

        // Track analytics event
        event('growth.ab_test_variant_assigned', [
            'user_id' => $userId,
            'experiment' => $experiment,
            'variant' => $variant,
        ]);

        return $variant;
    }

    /**
     * Track conversion event for A/B test
     */
    public function trackConversion(array $conversionData): void
    {
        try {
            $userId = $conversionData['user_id'];
            $experiment = $conversionData['experiment'];
            $variant = $conversionData['variant'];
            $eventType = $conversionData['event_type'];
            $value = $conversionData['value'] ?? null;
            $occurredAt = $conversionData['occurred_at'] ?? now();

            // Find the participant
            $participant = ABTestParticipant::where('user_id', $userId)
                ->where('experiment', $experiment)
                ->where('variant', $variant)
                ->first();

            if (!$participant) {
                Log::warning('A/B test conversion tracked for non-participant', [
                    'user_id' => $userId,
                    'experiment' => $experiment,
                    'variant' => $variant,
                ]);
                return;
            }

            // Create conversion record
            ABTestConversion::create([
                'ab_test_participant_id' => $participant->id,
                'event_type' => $eventType,
                'value' => $value,
                'occurred_at' => $occurredAt,
                'metadata' => [
                    'user_cohort' => $participant->cohort,
                    'days_since_assignment' => now()->diffInDays($participant->assigned_at),
                ],
            ]);

            Log::info('A/B test conversion tracked', [
                'user_id' => $userId,
                'experiment' => $experiment,
                'variant' => $variant,
                'event_type' => $eventType,
                'value' => $value,
            ]);

            // Track analytics event
            event('growth.ab_test_conversion', [
                'user_id' => $userId,
                'experiment' => $experiment,
                'variant' => $variant,
                'event_type' => $eventType,
                'value' => $value,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to track A/B test conversion', [
                'conversion_data' => $conversionData,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get experiment results for analysis
     */
    public function getExperimentResults(string $experiment): array
    {
        $participants = ABTestParticipant::where('experiment', $experiment)
            ->with('conversions')
            ->get();

        $results = [];
        $totalParticipants = $participants->count();

        // Group by variant
        $variantGroups = $participants->groupBy('variant');

        foreach ($variantGroups as $variant => $variantParticipants) {
            $variantCount = $variantParticipants->count();
            $conversions = $variantParticipants->flatMap->conversions;
            
            $conversionCount = $conversions->count();
            $conversionRate = $variantCount > 0 ? $conversionCount / $variantCount : 0;
            $totalValue = $conversions->sum('value');
            $averageValue = $conversionCount > 0 ? $totalValue / $conversionCount : 0;

            // Group conversions by event type
            $conversionsByEvent = $conversions->groupBy('event_type')
                ->map(function ($eventConversions) use ($variantCount) {
                    return [
                        'count' => $eventConversions->count(),
                        'rate' => $variantCount > 0 ? $eventConversions->count() / $variantCount : 0,
                        'total_value' => $eventConversions->sum('value'),
                        'average_value' => $eventConversions->avg('value'),
                    ];
                });

            $results[$variant] = [
                'participants' => $variantCount,
                'participation_rate' => $totalParticipants > 0 ? $variantCount / $totalParticipants : 0,
                'total_conversions' => $conversionCount,
                'conversion_rate' => $conversionRate,
                'total_value' => $totalValue,
                'average_value' => $averageValue,
                'conversions_by_event' => $conversionsByEvent,
                'cohort_breakdown' => $this->getCohortBreakdown($variantParticipants),
            ];
        }

        return [
            'experiment' => $experiment,
            'total_participants' => $totalParticipants,
            'start_date' => $participants->min('assigned_at'),
            'end_date' => $participants->max('assigned_at'),
            'variants' => $results,
            'statistical_significance' => $this->calculateStatisticalSignificance($results),
        ];
    }

    /**
     * Assign variant based on traffic split and user hash
     */
    private function assignVariant(int $userId, string $experiment, array $config): string
    {
        $variants = $config['variants'] ?? ['control'];
        $trafficSplit = $config['traffic_split'] ?? [100];

        // Normalize traffic split to ensure it sums to 100
        $totalSplit = array_sum($trafficSplit);
        if ($totalSplit !== 100) {
            $trafficSplit = array_map(fn($split) => ($split / $totalSplit) * 100, $trafficSplit);
        }

        // Use consistent hash for user assignment
        $hash = hash('sha256', $experiment . ':' . $userId);
        $hashValue = hexdec(substr($hash, 0, 8)) / 0xffffffff; // Convert to 0-1 range
        $percentage = $hashValue * 100;

        // Determine variant based on traffic split
        $cumulativePercentage = 0;
        foreach ($variants as $index => $variant) {
            $cumulativePercentage += $trafficSplit[$index] ?? 0;
            if ($percentage <= $cumulativePercentage) {
                return $variant;
            }
        }

        // Fallback to first variant (should not happen with proper config)
        return $variants[0] ?? 'control';
    }

    /**
     * Get control variant for experiment
     */
    private function getControlVariant(string $experiment): string
    {
        $experimentConfig = config("growth.ab_testing.experiments.{$experiment}");
        $variants = $experimentConfig['variants'] ?? ['control'];
        
        // Return first variant as control
        return $variants[0] ?? 'control';
    }

    /**
     * Get user cohort for segmentation
     */
    private function getUserCohort(int $userId): string
    {
        $user = User::find($userId);
        if (!$user) {
            return 'unknown';
        }

        // Define cohort based on user signup date
        $signupDate = $user->created_at;
        $monthYear = $signupDate->format('Y-m');
        
        return "signup_{$monthYear}";
    }

    /**
     * Get cohort breakdown for variant participants
     */
    private function getCohortBreakdown($participants): array
    {
        return $participants->groupBy('cohort')
            ->map->count()
            ->toArray();
    }

    /**
     * Calculate statistical significance between variants
     */
    private function calculateStatisticalSignificance(array $results): array
    {
        if (count($results) < 2) {
            return ['significance' => null, 'message' => 'Need at least 2 variants for comparison'];
        }

        $variants = array_keys($results);
        $controlVariant = $variants[0]; // Assume first variant is control
        $control = $results[$controlVariant];

        $significance = [];

        foreach ($variants as $variant) {
            if ($variant === $controlVariant) continue;

            $test = $results[$variant];
            
            // Simple z-test for conversion rate comparison
            $p1 = $control['conversion_rate'];
            $n1 = $control['participants'];
            $p2 = $test['conversion_rate'];
            $n2 = $test['participants'];

            if ($n1 == 0 || $n2 == 0) {
                $significance[$variant] = [
                    'vs_control' => false,
                    'p_value' => null,
                    'confidence' => null,
                    'message' => 'Insufficient data for significance testing'
                ];
                continue;
            }

            $pooledP = ($p1 * $n1 + $p2 * $n2) / ($n1 + $n2);
            $se = sqrt($pooledP * (1 - $pooledP) * (1/$n1 + 1/$n2));
            
            if ($se == 0) {
                $zScore = 0;
            } else {
                $zScore = abs($p2 - $p1) / $se;
            }

            // Calculate p-value (approximation)
            $pValue = 2 * (1 - $this->normalCDF($zScore));
            
            $isSignificant = $pValue < 0.05; // 95% confidence
            $confidence = (1 - $pValue) * 100;

            $significance[$variant] = [
                'vs_control' => $isSignificant,
                'p_value' => $pValue,
                'confidence' => $confidence,
                'z_score' => $zScore,
                'lift' => $p1 > 0 ? (($p2 - $p1) / $p1) * 100 : 0,
                'message' => $isSignificant 
                    ? "Statistically significant at {$confidence:.1f}% confidence"
                    : "Not statistically significant"
            ];
        }

        return $significance;
    }

    /**
     * Approximate normal CDF for z-score calculation
     */
    private function normalCDF(float $x): float
    {
        return 0.5 * (1 + $this->erf($x / sqrt(2)));
    }

    /**
     * Error function approximation
     */
    private function erf(float $x): float
    {
        // Abramowitz and Stegun approximation
        $a1 =  0.254829592;
        $a2 = -0.284496736;
        $a3 =  1.421413741;
        $a4 = -1.453152027;
        $a5 =  1.061405429;
        $p  =  0.3275911;

        $sign = $x >= 0 ? 1 : -1;
        $x = abs($x);

        $t = 1.0 / (1.0 + $p * $x);
        $y = 1.0 - (((($a5 * $t + $a4) * $t) + $a3) * $t + $a2) * $t + $a1) * $t * exp(-$x * $x);

        return $sign * $y;
    }

    /**
     * End experiment and determine winner
     */
    public function endExperiment(string $experiment): array
    {
        $results = $this->getExperimentResults($experiment);
        $significance = $results['statistical_significance'];

        // Determine winner based on conversion rate and statistical significance
        $winner = null;
        $highestRate = 0;

        foreach ($results['variants'] as $variant => $data) {
            if ($data['conversion_rate'] > $highestRate) {
                $highestRate = $data['conversion_rate'];
                $winner = $variant;
            }
        }

        // Check if winner is statistically significant
        $isSignificantWinner = false;
        if ($winner && isset($significance[$winner])) {
            $isSignificantWinner = $significance[$winner]['vs_control'] ?? false;
        }

        return [
            'winner' => $winner,
            'is_statistically_significant' => $isSignificantWinner,
            'winning_conversion_rate' => $highestRate,
            'total_participants' => $results['total_participants'],
            'experiment_duration_days' => $results['start_date'] 
                ? now()->diffInDays($results['start_date']) 
                : 0,
            'results' => $results,
        ];
    }
}