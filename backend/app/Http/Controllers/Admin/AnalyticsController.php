<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    /**
     * Get analytics dashboard overview
     */
    public function dashboard(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', AdminController::class);

        $period = $request->get('period', 30); // days
        $dateFrom = now()->subDays($period);

        $data = [
            'user_metrics' => $this->getUserMetrics($dateFrom),
            'engagement_metrics' => $this->getEngagementMetrics($dateFrom),
            'revenue_metrics' => $this->getRevenueMetrics($dateFrom),
            'content_metrics' => $this->getContentMetrics($dateFrom),
            'ads_metrics' => $this->getAdsMetrics($dateFrom),
            'period' => $period,
            'date_range' => [$dateFrom->toDateString(), now()->toDateString()],
        ];

        return response()->json($data);
    }

    /**
     * Get detailed user analytics
     */
    public function users(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', AdminController::class);

        $period = $request->get('period', 30);
        $dateFrom = now()->subDays($period);

        $data = [
            'dau_wau_mau' => $this->getDAUWAUMAU(),
            'user_acquisition' => $this->getUserAcquisition($dateFrom),
            'user_retention' => $this->getUserRetention(),
            'user_churn' => $this->getUserChurn($dateFrom),
            'user_segments' => $this->getUserSegments(),
            'geographic_distribution' => $this->getGeographicDistribution(),
        ];

        return response()->json($data);
    }

    /**
     * Get engagement analytics
     */
    public function engagement(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', AdminController::class);

        $period = $request->get('period', 30);
        $dateFrom = now()->subDays($period);

        $data = [
            'session_analytics' => $this->getSessionAnalytics($dateFrom),
            'feature_usage' => $this->getFeatureUsage($dateFrom),
            'dream_analytics' => $this->getDreamAnalytics($dateFrom),
            'community_analytics' => $this->getCommunityAnalytics($dateFrom),
            'user_journey' => $this->getUserJourney($dateFrom),
        ];

        return response()->json($data);
    }

    /**
     * Get revenue analytics
     */
    public function revenue(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', AdminController::class);

        $period = $request->get('period', 30);
        $dateFrom = now()->subDays($period);

        $data = [
            'subscription_metrics' => $this->getSubscriptionMetrics($dateFrom),
            'ads_revenue' => $this->getAdsRevenueBreakdown($dateFrom),
            'conversion_funnel' => $this->getConversionFunnel($dateFrom),
            'ltv_analysis' => $this->getLTVAnalysis(),
            'churn_analysis' => $this->getChurnAnalysis($dateFrom),
        ];

        return response()->json($data);
    }

    /**
     * Get retention curves and cohort analysis
     */
    public function retention(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', AdminController::class);

        $cohortType = $request->get('cohort_type', 'weekly'); // weekly, monthly
        $periods = $request->get('periods', 12);

        $data = [
            'cohort_analysis' => $this->getCohortAnalysis($cohortType, $periods),
            'retention_curves' => $this->getRetentionCurves(),
            'feature_retention' => $this->getFeatureRetention(),
        ];

        return response()->json($data);
    }

    /**
     * Export analytics data
     */
    public function export(Request $request): JsonResponse
    {
        $this->authorize('exportAnalytics', AdminController::class);

        $request->validate([
            'type' => 'required|in:users,engagement,revenue,retention,all',
            'format' => 'in:csv,pdf,xlsx',
            'date_from' => 'date',
            'date_to' => 'date|after_or_equal:date_from',
        ]);

        $dateFrom = $request->date_from ? Carbon::parse($request->date_from) : now()->subDays(30);
        $dateTo = $request->date_to ? Carbon::parse($request->date_to) : now();

        $data = match ($request->type) {
            'users' => $this->users($request)->getData(true),
            'engagement' => $this->engagement($request)->getData(true),
            'revenue' => $this->revenue($request)->getData(true),
            'retention' => $this->retention($request)->getData(true),
            'all' => [
                'users' => $this->users($request)->getData(true),
                'engagement' => $this->engagement($request)->getData(true),
                'revenue' => $this->revenue($request)->getData(true),
                'retention' => $this->retention($request)->getData(true),
            ],
        };

        $exportData = [
            'type' => $request->type,
            'format' => $request->format ?? 'json',
            'date_range' => [$dateFrom->toDateString(), $dateTo->toDateString()],
            'data' => $data,
            'exported_at' => now()->toISOString(),
            'exported_by' => auth()->user()->name,
        ];

        AuditLog::logAction('analytics_exported', null, [
            'type' => $request->type,
            'format' => $request->format,
            'date_range' => [$dateFrom->toDateString(), $dateTo->toDateString()],
        ]);

        return response()->json($exportData);
    }

    /**
     * Get user metrics
     */
    private function getUserMetrics(Carbon $dateFrom): array
    {
        return [
            'total_users' => DB::table('users')->count(),
            'new_users' => DB::table('users')->where('created_at', '>=', $dateFrom)->count(),
            'active_users' => DB::table('users')->where('last_active_at', '>=', $dateFrom)->count(),
            'premium_users' => DB::table('users')->where('subscription_status', 'premium')->count(),
            'dau' => DB::table('users')->where('last_active_at', '>=', now()->subDay())->count(),
            'wau' => DB::table('users')->where('last_active_at', '>=', now()->subWeek())->count(),
            'mau' => DB::table('users')->where('last_active_at', '>=', now()->subMonth())->count(),
        ];
    }

    /**
     * Get engagement metrics
     */
    private function getEngagementMetrics(Carbon $dateFrom): array
    {
        return [
            'total_dreams' => DB::table('dreams')->where('created_at', '>=', $dateFrom)->count(),
            'dreams_analyzed' => DB::table('dreams')
                                  ->where('created_at', '>=', $dateFrom)
                                  ->whereNotNull('analyzed_at')
                                  ->count(),
            'community_posts' => DB::table('community_posts')->where('created_at', '>=', $dateFrom)->count(),
            'community_reactions' => DB::table('reactions')->where('created_at', '>=', $dateFrom)->count(),
            'avg_session_duration' => $this->getAverageSessionDuration($dateFrom),
            'bounce_rate' => $this->getBounceRate($dateFrom),
        ];
    }

    /**
     * Get revenue metrics
     */
    private function getRevenueMetrics(Carbon $dateFrom): array
    {
        $subscriptionRevenue = DB::table('subscriptions')
                                 ->where('created_at', '>=', $dateFrom)
                                 ->where('status', 'active')
                                 ->sum('amount');

        $adsRevenue = DB::table('ad_revenues')
                        ->where('date', '>=', $dateFrom->toDateString())
                        ->sum('revenue_usd');

        return [
            'total_revenue' => $subscriptionRevenue + $adsRevenue,
            'subscription_revenue' => $subscriptionRevenue,
            'ads_revenue' => $adsRevenue,
            'arpu' => $this->getARPU($dateFrom),
            'arppu' => $this->getARPPU($dateFrom),
            'conversion_rate' => $this->getConversionRate($dateFrom),
        ];
    }

    /**
     * Get content metrics
     */
    private function getContentMetrics(Carbon $dateFrom): array
    {
        return [
            'dreams_created' => DB::table('dreams')->where('created_at', '>=', $dateFrom)->count(),
            'analyses_completed' => DB::table('dream_analyses')->where('created_at', '>=', $dateFrom)->count(),
            'share_cards_generated' => DB::table('share_cards')->where('created_at', '>=', $dateFrom)->count(),
            'community_engagement' => DB::table('reactions')->where('created_at', '>=', $dateFrom)->count(),
        ];
    }

    /**
     * Get ads metrics
     */
    private function getAdsMetrics(Carbon $dateFrom): array
    {
        return [
            'impressions' => DB::table('ads_events')
                              ->where('created_at', '>=', $dateFrom)
                              ->where('event_type', 'impression')
                              ->count(),
            'clicks' => DB::table('ads_events')
                         ->where('created_at', '>=', $dateFrom)
                         ->where('event_type', 'click')
                         ->count(),
            'revenue' => DB::table('ad_revenues')
                          ->where('date', '>=', $dateFrom->toDateString())
                          ->sum('revenue_usd'),
            'ecpm' => DB::table('ad_revenues')
                       ->where('date', '>=', $dateFrom->toDateString())
                       ->avg('ecpm') ?? 0,
        ];
    }

    /**
     * Get DAU, WAU, MAU
     */
    private function getDAUWAUMAU(): array
    {
        $days = 30;
        $data = [];

        for ($i = 0; $i < $days; $i++) {
            $date = now()->subDays($i);
            $data[] = [
                'date' => $date->toDateString(),
                'dau' => DB::table('users')
                          ->whereDate('last_active_at', $date)
                          ->count(),
                'wau' => DB::table('users')
                          ->where('last_active_at', '>=', $date->copy()->subWeek())
                          ->where('last_active_at', '<=', $date)
                          ->count(),
                'mau' => DB::table('users')
                          ->where('last_active_at', '>=', $date->copy()->subMonth())
                          ->where('last_active_at', '<=', $date)
                          ->count(),
            ];
        }

        return array_reverse($data);
    }

    /**
     * Get user acquisition data
     */
    private function getUserAcquisition(Carbon $dateFrom): array
    {
        return DB::table('users')
                 ->select(
                     DB::raw('DATE(created_at) as date'),
                     DB::raw('COUNT(*) as new_users')
                 )
                 ->where('created_at', '>=', $dateFrom)
                 ->groupBy('date')
                 ->orderBy('date')
                 ->get()
                 ->toArray();
    }

    /**
     * Get user retention data
     */
    private function getUserRetention(): array
    {
        return [
            'day_1' => $this->calculateRetentionRate(1),
            'day_7' => $this->calculateRetentionRate(7),
            'day_30' => $this->calculateRetentionRate(30),
            'day_90' => $this->calculateRetentionRate(90),
        ];
    }

    /**
     * Calculate retention rate for given days
     */
    private function calculateRetentionRate(int $days): float
    {
        $cohortDate = now()->subDays($days + 1);
        
        $newUsers = DB::table('users')
                      ->whereDate('created_at', $cohortDate)
                      ->count();

        $returnedUsers = DB::table('users')
                           ->whereDate('created_at', $cohortDate)
                           ->where('last_active_at', '>=', $cohortDate->copy()->addDays($days))
                           ->count();

        return $newUsers > 0 ? round(($returnedUsers / $newUsers) * 100, 2) : 0;
    }

    /**
     * Get cohort analysis
     */
    private function getCohortAnalysis(string $cohortType, int $periods): array
    {
        // This is a simplified version - would need more complex SQL for full cohort analysis
        $cohorts = [];
        
        for ($i = 0; $i < $periods; $i++) {
            $periodStart = match ($cohortType) {
                'weekly' => now()->subWeeks($i)->startOfWeek(),
                'monthly' => now()->subMonths($i)->startOfMonth(),
            };
            
            $periodEnd = match ($cohortType) {
                'weekly' => $periodStart->copy()->endOfWeek(),
                'monthly' => $periodStart->copy()->endOfMonth(),
            };

            $cohortUsers = DB::table('users')
                             ->whereBetween('created_at', [$periodStart, $periodEnd])
                             ->count();

            $cohorts[] = [
                'period' => $periodStart->format($cohortType === 'weekly' ? 'Y-W' : 'Y-m'),
                'users' => $cohortUsers,
                'retention' => $this->getCohortRetention($periodStart, $periodEnd),
            ];
        }

        return $cohorts;
    }

    /**
     * Get cohort retention for a specific period
     */
    private function getCohortRetention(Carbon $periodStart, Carbon $periodEnd): array
    {
        $cohortUserIds = DB::table('users')
                           ->whereBetween('created_at', [$periodStart, $periodEnd])
                           ->pluck('id');

        $retention = [];
        for ($week = 1; $week <= 12; $week++) {
            $checkDate = $periodEnd->copy()->addWeeks($week);
            if ($checkDate > now()) break;

            $activeUsers = DB::table('users')
                             ->whereIn('id', $cohortUserIds)
                             ->where('last_active_at', '>=', $checkDate->subWeek())
                             ->where('last_active_at', '<=', $checkDate)
                             ->count();

            $retention[] = [
                'week' => $week,
                'active_users' => $activeUsers,
                'retention_rate' => count($cohortUserIds) > 0 ? 
                                   round(($activeUsers / count($cohortUserIds)) * 100, 2) : 0,
            ];
        }

        return $retention;
    }

    // Additional helper methods for complex calculations...

    private function getAverageSessionDuration(Carbon $dateFrom): float
    {
        // Placeholder - would need session tracking implementation
        return 0;
    }

    private function getBounceRate(Carbon $dateFrom): float
    {
        // Placeholder - would need bounce tracking implementation  
        return 0;
    }

    private function getARPU(Carbon $dateFrom): float
    {
        $totalRevenue = DB::table('subscriptions')
                          ->where('created_at', '>=', $dateFrom)
                          ->sum('amount');
        
        $totalUsers = DB::table('users')
                        ->where('created_at', '>=', $dateFrom)
                        ->count();

        return $totalUsers > 0 ? round($totalRevenue / $totalUsers, 2) : 0;
    }

    private function getARPPU(Carbon $dateFrom): float
    {
        $totalRevenue = DB::table('subscriptions')
                          ->where('created_at', '>=', $dateFrom)
                          ->sum('amount');
        
        $payingUsers = DB::table('subscriptions')
                         ->where('created_at', '>=', $dateFrom)
                         ->distinct('user_id')
                         ->count('user_id');

        return $payingUsers > 0 ? round($totalRevenue / $payingUsers, 2) : 0;
    }

    private function getConversionRate(Carbon $dateFrom): float
    {
        $newUsers = DB::table('users')->where('created_at', '>=', $dateFrom)->count();
        $convertedUsers = DB::table('users')
                            ->where('created_at', '>=', $dateFrom)
                            ->where('subscription_status', 'premium')
                            ->count();

        return $newUsers > 0 ? round(($convertedUsers / $newUsers) * 100, 2) : 0;
    }

    // Placeholder methods for additional analytics...
    private function getUserChurn(Carbon $dateFrom): array { return []; }
    private function getUserSegments(): array { return []; }
    private function getGeographicDistribution(): array { return []; }
    private function getSessionAnalytics(Carbon $dateFrom): array { return []; }
    private function getFeatureUsage(Carbon $dateFrom): array { return []; }
    private function getDreamAnalytics(Carbon $dateFrom): array { return []; }
    private function getCommunityAnalytics(Carbon $dateFrom): array { return []; }
    private function getUserJourney(Carbon $dateFrom): array { return []; }
    private function getSubscriptionMetrics(Carbon $dateFrom): array { return []; }
    private function getAdsRevenueBreakdown(Carbon $dateFrom): array { return []; }
    private function getConversionFunnel(Carbon $dateFrom): array { return []; }
    private function getLTVAnalysis(): array { return []; }
    private function getChurnAnalysis(Carbon $dateFrom): array { return []; }
    private function getRetentionCurves(): array { return []; }
    private function getFeatureRetention(): array { return []; }
}