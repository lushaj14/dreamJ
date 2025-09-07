<?php

namespace App\Domain\Growth\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CohortAnalysisService
{
    /**
     * Generate cohort analysis for retention tracking
     */
    public function generateCohortAnalysis(array $params): array
    {
        $period = $params['period'] ?? 'week'; // day, week, month
        $cohortType = $params['cohort_type'] ?? 'signup'; // signup, first_dream, premium_trial
        $retentionPeriods = $params['retention_periods'] ?? ['D1', 'D7', 'D30'];
        $startDate = $params['start_date'] ?? now()->subDays(90);
        $endDate = $params['end_date'] ?? now();

        try {
            // Get cohort data based on type
            $cohorts = $this->getCohortData($cohortType, $period, $startDate, $endDate);
            
            // Calculate retention for each cohort
            $retentionData = $this->calculateRetentionRates($cohorts, $retentionPeriods, $cohortType);
            
            // Generate summary statistics
            $summary = $this->generateCohortSummary($retentionData, $retentionPeriods);
            
            return [
                'cohort_type' => $cohortType,
                'period' => $period,
                'retention_periods' => $retentionPeriods,
                'date_range' => [
                    'start' => $startDate->toDateString(),
                    'end' => $endDate->toDateString(),
                ],
                'cohorts' => $retentionData,
                'summary' => $summary,
                'generated_at' => now()->toISOString(),
            ];

        } catch (\Exception $e) {
            Log::error('Failed to generate cohort analysis', [
                'params' => $params,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get cohort data based on cohort type
     */
    private function getCohortData(string $cohortType, string $period, Carbon $startDate, Carbon $endDate): array
    {
        $periodFormat = match($period) {
            'day' => '%Y-%m-%d',
            'week' => '%Y-%u', // Year-week
            'month' => '%Y-%m',
            default => '%Y-%u',
        };

        switch ($cohortType) {
            case 'signup':
                return $this->getSignupCohorts($periodFormat, $startDate, $endDate);
            
            case 'first_dream':
                return $this->getFirstDreamCohorts($periodFormat, $startDate, $endDate);
            
            case 'premium_trial':
                return $this->getPremiumTrialCohorts($periodFormat, $startDate, $endDate);
            
            default:
                throw new \InvalidArgumentException("Invalid cohort type: {$cohortType}");
        }
    }

    /**
     * Get signup cohorts
     */
    private function getSignupCohorts(string $periodFormat, Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('users')
            ->select([
                DB::raw("DATE_FORMAT(created_at, '{$periodFormat}') as cohort_period"),
                DB::raw('COUNT(*) as cohort_size'),
                DB::raw('MIN(created_at) as cohort_start_date'),
                DB::raw('GROUP_CONCAT(id) as user_ids')
            ])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNull('deleted_at')
            ->groupBy('cohort_period')
            ->orderBy('cohort_period')
            ->get()
            ->map(function ($cohort) {
                return [
                    'period' => $cohort->cohort_period,
                    'size' => (int) $cohort->cohort_size,
                    'start_date' => $cohort->cohort_start_date,
                    'user_ids' => array_map('intval', explode(',', $cohort->user_ids)),
                ];
            })
            ->toArray();
    }

    /**
     * Get first dream cohorts
     */
    private function getFirstDreamCohorts(string $periodFormat, Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('dreams')
            ->join('users', 'dreams.user_id', '=', 'users.id')
            ->select([
                DB::raw("DATE_FORMAT(dreams.created_at, '{$periodFormat}') as cohort_period"),
                DB::raw('COUNT(DISTINCT dreams.user_id) as cohort_size'),
                DB::raw('MIN(dreams.created_at) as cohort_start_date'),
                DB::raw('GROUP_CONCAT(DISTINCT dreams.user_id) as user_ids')
            ])
            ->whereBetween('dreams.created_at', [$startDate, $endDate])
            ->whereRaw('dreams.created_at = (SELECT MIN(d2.created_at) FROM dreams d2 WHERE d2.user_id = dreams.user_id)')
            ->whereNull('users.deleted_at')
            ->groupBy('cohort_period')
            ->orderBy('cohort_period')
            ->get()
            ->map(function ($cohort) {
                return [
                    'period' => $cohort->cohort_period,
                    'size' => (int) $cohort->cohort_size,
                    'start_date' => $cohort->cohort_start_date,
                    'user_ids' => array_map('intval', explode(',', $cohort->user_ids)),
                ];
            })
            ->toArray();
    }

    /**
     * Get premium trial cohorts
     */
    private function getPremiumTrialCohorts(string $periodFormat, Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('subscriptions')
            ->join('users', 'subscriptions.user_id', '=', 'users.id')
            ->select([
                DB::raw("DATE_FORMAT(subscriptions.trial_starts_at, '{$periodFormat}') as cohort_period"),
                DB::raw('COUNT(DISTINCT subscriptions.user_id) as cohort_size'),
                DB::raw('MIN(subscriptions.trial_starts_at) as cohort_start_date'),
                DB::raw('GROUP_CONCAT(DISTINCT subscriptions.user_id) as user_ids')
            ])
            ->whereBetween('subscriptions.trial_starts_at', [$startDate, $endDate])
            ->whereNotNull('subscriptions.trial_starts_at')
            ->whereNull('users.deleted_at')
            ->groupBy('cohort_period')
            ->orderBy('cohort_period')
            ->get()
            ->map(function ($cohort) {
                return [
                    'period' => $cohort->cohort_period,
                    'size' => (int) $cohort->cohort_size,
                    'start_date' => $cohort->cohort_start_date,
                    'user_ids' => array_map('intval', explode(',', $cohort->user_ids)),
                ];
            })
            ->toArray();
    }

    /**
     * Calculate retention rates for cohorts
     */
    private function calculateRetentionRates(array $cohorts, array $retentionPeriods, string $cohortType): array
    {
        $retentionData = [];

        foreach ($cohorts as $cohort) {
            $cohortStartDate = Carbon::parse($cohort['start_date']);
            $userIds = $cohort['user_ids'];
            $cohortSize = $cohort['size'];

            $retentionRates = [];
            
            foreach ($retentionPeriods as $period) {
                $days = $this->parseRetentionPeriod($period);
                $retentionDate = $cohortStartDate->copy()->addDays($days);
                
                // Don't calculate retention for future dates
                if ($retentionDate->isFuture()) {
                    $retentionRates[$period] = null;
                    continue;
                }

                $retainedCount = $this->countRetainedUsers(
                    $userIds, 
                    $cohortStartDate, 
                    $retentionDate, 
                    $cohortType
                );

                $retentionRates[$period] = [
                    'retained_users' => $retainedCount,
                    'retention_rate' => $cohortSize > 0 ? $retainedCount / $cohortSize : 0,
                    'date' => $retentionDate->toDateString(),
                ];
            }

            $retentionData[] = [
                'cohort_period' => $cohort['period'],
                'cohort_start_date' => $cohortStartDate->toDateString(),
                'cohort_size' => $cohortSize,
                'retention' => $retentionRates,
            ];
        }

        return $retentionData;
    }

    /**
     * Parse retention period (e.g., 'D1', 'D7', 'D30') to days
     */
    private function parseRetentionPeriod(string $period): int
    {
        if (preg_match('/^D(\d+)$/', $period, $matches)) {
            return (int) $matches[1];
        }
        throw new \InvalidArgumentException("Invalid retention period: {$period}");
    }

    /**
     * Count retained users for a specific period
     */
    private function countRetainedUsers(array $userIds, Carbon $cohortStart, Carbon $retentionDate, string $cohortType): int
    {
        if (empty($userIds)) {
            return 0;
        }

        // Define what constitutes "retained" based on activity
        // For simplicity, we'll use last login or dream creation as activity indicators
        
        $retentionStart = $retentionDate->copy()->startOfDay();
        $retentionEnd = $retentionDate->copy()->endOfDay();

        // Check for activity within the retention window
        $retainedCount = DB::table('users')
            ->whereIn('id', $userIds)
            ->where(function ($query) use ($retentionStart, $retentionEnd) {
                // User was active (logged in or created content) during retention period
                $query->whereBetween('last_login_at', [$retentionStart, $retentionEnd])
                      ->orWhereExists(function ($subQuery) use ($retentionStart, $retentionEnd) {
                          $subQuery->select(DB::raw(1))
                                   ->from('dreams')
                                   ->whereColumn('dreams.user_id', 'users.id')
                                   ->whereBetween('dreams.created_at', [$retentionStart, $retentionEnd]);
                      })
                      ->orWhereExists(function ($subQuery) use ($retentionStart, $retentionEnd) {
                          $subQuery->select(DB::raw(1))
                                   ->from('community_posts')
                                   ->whereColumn('community_posts.user_id', 'users.id')
                                   ->whereBetween('community_posts.created_at', [$retentionStart, $retentionEnd]);
                      });
            })
            ->whereNull('deleted_at')
            ->count();

        return $retainedCount;
    }

    /**
     * Generate cohort summary statistics
     */
    private function generateCohortSummary(array $retentionData, array $retentionPeriods): array
    {
        $totalUsers = array_sum(array_column($retentionData, 'cohort_size'));
        
        $averageRetention = [];
        $bestPerformingCohort = null;
        $worstPerformingCohort = null;
        $bestD30Rate = 0;
        $worstD30Rate = 1;

        foreach ($retentionPeriods as $period) {
            $rates = [];
            
            foreach ($retentionData as $cohort) {
                if (isset($cohort['retention'][$period]) && 
                    $cohort['retention'][$period] !== null) {
                    $rates[] = $cohort['retention'][$period]['retention_rate'];
                    
                    // Track best/worst for D30 specifically
                    if ($period === 'D30') {
                        $rate = $cohort['retention'][$period]['retention_rate'];
                        if ($rate > $bestD30Rate) {
                            $bestD30Rate = $rate;
                            $bestPerformingCohort = $cohort['cohort_period'];
                        }
                        if ($rate < $worstD30Rate) {
                            $worstD30Rate = $rate;
                            $worstPerformingCohort = $cohort['cohort_period'];
                        }
                    }
                }
            }
            
            $averageRetention[$period] = !empty($rates) ? array_sum($rates) / count($rates) : 0;
        }

        // Calculate trend (improvement/decline over time)
        $trend = $this->calculateRetentionTrend($retentionData, 'D30');

        return [
            'total_cohorts' => count($retentionData),
            'total_users' => $totalUsers,
            'average_cohort_size' => $totalUsers > 0 ? $totalUsers / count($retentionData) : 0,
            'average_retention_rates' => $averageRetention,
            'best_performing_cohort' => $bestPerformingCohort,
            'worst_performing_cohort' => $worstPerformingCohort,
            'retention_trend' => $trend,
            'insights' => $this->generateInsights($retentionData, $averageRetention),
        ];
    }

    /**
     * Calculate retention trend over time
     */
    private function calculateRetentionTrend(array $retentionData, string $period): array
    {
        $dataPoints = [];
        
        foreach ($retentionData as $cohort) {
            if (isset($cohort['retention'][$period]) && 
                $cohort['retention'][$period] !== null) {
                $dataPoints[] = [
                    'period' => $cohort['cohort_period'],
                    'rate' => $cohort['retention'][$period]['retention_rate'],
                ];
            }
        }

        if (count($dataPoints) < 2) {
            return ['trend' => 'insufficient_data'];
        }

        // Simple linear regression to determine trend
        $n = count($dataPoints);
        $sumX = array_sum(array_keys($dataPoints));
        $sumY = array_sum(array_column($dataPoints, 'rate'));
        $sumXY = 0;
        $sumX2 = 0;

        foreach ($dataPoints as $i => $point) {
            $sumXY += $i * $point['rate'];
            $sumX2 += $i * $i;
        }

        $slope = ($n * $sumXY - $sumX * $sumY) / ($n * $sumX2 - $sumX * $sumX);
        
        return [
            'trend' => $slope > 0.01 ? 'improving' : ($slope < -0.01 ? 'declining' : 'stable'),
            'slope' => $slope,
            'change_percentage' => $slope * count($dataPoints) * 100,
        ];
    }

    /**
     * Generate actionable insights from cohort data
     */
    private function generateInsights(array $retentionData, array $averageRetention): array
    {
        $insights = [];

        // Check for retention drop-off patterns
        if (isset($averageRetention['D1']) && isset($averageRetention['D7'])) {
            $dropOff = $averageRetention['D1'] - $averageRetention['D7'];
            if ($dropOff > 0.3) { // More than 30% drop
                $insights[] = [
                    'type' => 'warning',
                    'message' => 'High drop-off between D1 and D7 retention',
                    'recommendation' => 'Consider implementing day 2-7 engagement campaigns',
                ];
            }
        }

        // Check for seasonal patterns
        $seasonalVariation = $this->detectSeasonalPatterns($retentionData);
        if ($seasonalVariation['has_pattern']) {
            $insights[] = [
                'type' => 'info',
                'message' => $seasonalVariation['message'],
                'recommendation' => 'Consider seasonal marketing adjustments',
            ];
        }

        // Check overall retention health
        $d30Average = $averageRetention['D30'] ?? 0;
        if ($d30Average < 0.2) {
            $insights[] = [
                'type' => 'critical',
                'message' => 'D30 retention is below 20%',
                'recommendation' => 'Focus on improving onboarding and early user experience',
            ];
        } elseif ($d30Average > 0.4) {
            $insights[] = [
                'type' => 'success',
                'message' => 'Strong D30 retention above 40%',
                'recommendation' => 'Consider expanding acquisition efforts',
            ];
        }

        return $insights;
    }

    /**
     * Detect seasonal patterns in cohort data
     */
    private function detectSeasonalPatterns(array $retentionData): array
    {
        // Simple seasonal detection - this could be more sophisticated
        $monthlyRates = [];
        
        foreach ($retentionData as $cohort) {
            $date = Carbon::parse($cohort['cohort_start_date']);
            $month = $date->format('m');
            
            if (isset($cohort['retention']['D30']) && $cohort['retention']['D30'] !== null) {
                if (!isset($monthlyRates[$month])) {
                    $monthlyRates[$month] = [];
                }
                $monthlyRates[$month][] = $cohort['retention']['D30']['retention_rate'];
            }
        }

        if (count($monthlyRates) < 3) {
            return ['has_pattern' => false];
        }

        $averageByMonth = [];
        foreach ($monthlyRates as $month => $rates) {
            $averageByMonth[$month] = array_sum($rates) / count($rates);
        }

        $maxRate = max($averageByMonth);
        $minRate = min($averageByMonth);
        $variation = $maxRate - $minRate;

        if ($variation > 0.1) { // 10% variation
            $bestMonth = array_search($maxRate, $averageByMonth);
            $worstMonth = array_search($minRate, $averageByMonth);
            
            return [
                'has_pattern' => true,
                'message' => "Retention varies by season. Best: Month {$bestMonth}, Worst: Month {$worstMonth}",
                'variation' => $variation,
                'best_month' => $bestMonth,
                'worst_month' => $worstMonth,
            ];
        }

        return ['has_pattern' => false];
    }

    /**
     * Export cohort data to CSV format
     */
    public function exportToCsv(array $cohortData): string
    {
        $csv = "Cohort Period,Cohort Size,Start Date";
        
        // Add retention period headers
        if (!empty($cohortData['cohorts'])) {
            $retentionPeriods = array_keys($cohortData['cohorts'][0]['retention']);
            foreach ($retentionPeriods as $period) {
                $csv .= ",{$period} Retained,{$period} Rate";
            }
        }
        $csv .= "\n";

        // Add data rows
        foreach ($cohortData['cohorts'] as $cohort) {
            $csv .= "\"{$cohort['cohort_period']}\",{$cohort['cohort_size']},\"{$cohort['cohort_start_date']}\"";
            
            foreach ($cohort['retention'] as $period => $data) {
                if ($data === null) {
                    $csv .= ",N/A,N/A";
                } else {
                    $retained = $data['retained_users'];
                    $rate = number_format($data['retention_rate'] * 100, 2);
                    $csv .= ",{$retained},{$rate}%";
                }
            }
            $csv .= "\n";
        }

        return $csv;
    }
}