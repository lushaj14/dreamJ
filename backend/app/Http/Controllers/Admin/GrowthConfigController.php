<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminConfig;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GrowthConfigController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    /**
     * Get growth configuration settings
     */
    public function index(): JsonResponse
    {
        $this->authorize('configureGrowth', AdminController::class);

        $config = [
            'referral' => [
                'reward_days' => AdminConfig::get('growth.referral_reward_days', 7),
                'enabled' => AdminConfig::get('growth.referral_enabled', true),
                'minimum_referrals' => AdminConfig::get('growth.referral_minimum', 1),
                'reward_type' => AdminConfig::get('growth.referral_reward_type', 'premium_days'),
            ],
            'gamification' => [
                'enabled' => AdminConfig::get('growth.gamification_enabled', true),
                'streak_thresholds' => [
                    'weekly' => AdminConfig::get('growth.streak_threshold_weekly', 7),
                    'monthly' => AdminConfig::get('growth.streak_threshold_monthly', 30),
                    'quarterly' => AdminConfig::get('growth.streak_threshold_quarterly', 90),
                    'yearly' => AdminConfig::get('growth.streak_threshold_yearly', 365),
                ],
                'badges_enabled' => AdminConfig::get('growth.badges_enabled', true),
                'points_enabled' => AdminConfig::get('growth.points_enabled', false),
            ],
            'ab_testing' => [
                'enabled' => AdminConfig::get('growth.ab_testing_enabled', false),
                'active_tests' => $this->getActiveABTests(),
            ],
            'feature_flags' => [
                'push_notifications' => AdminConfig::get('features.push_notifications_enabled', true),
                'email_campaigns' => AdminConfig::get('features.email_campaigns_enabled', true),
                'social_sharing' => AdminConfig::get('features.social_sharing_enabled', true),
                'in_app_tutorials' => AdminConfig::get('features.in_app_tutorials_enabled', true),
            ],
            'retention' => [
                'email_reminders' => AdminConfig::get('growth.email_reminders_enabled', true),
                'push_reminders' => AdminConfig::get('growth.push_reminders_enabled', true),
                'reminder_intervals' => AdminConfig::get('growth.reminder_intervals', [1, 3, 7, 14]),
                'churn_prediction_enabled' => AdminConfig::get('growth.churn_prediction_enabled', false),
            ],
        ];

        $stats = $this->getGrowthStats();

        return response()->json([
            'config' => $config,
            'stats' => $stats,
        ]);
    }

    /**
     * Update growth configuration
     */
    public function update(Request $request): JsonResponse
    {
        $this->authorize('configureGrowth', AdminController::class);

        $request->validate([
            'referral.reward_days' => 'integer|min:1|max:365',
            'referral.enabled' => 'boolean',
            'referral.minimum_referrals' => 'integer|min:1|max:10',
            'referral.reward_type' => 'in:premium_days,points,badges',
            'gamification.enabled' => 'boolean',
            'gamification.streak_thresholds.weekly' => 'integer|min:1|max:30',
            'gamification.streak_thresholds.monthly' => 'integer|min:7|max:60',
            'gamification.streak_thresholds.quarterly' => 'integer|min:30|max:180',
            'gamification.streak_thresholds.yearly' => 'integer|min:90|max:500',
            'gamification.badges_enabled' => 'boolean',
            'gamification.points_enabled' => 'boolean',
            'ab_testing.enabled' => 'boolean',
            'retention.email_reminders' => 'boolean',
            'retention.push_reminders' => 'boolean',
            'retention.reminder_intervals' => 'array',
            'retention.reminder_intervals.*' => 'integer|min:1|max:30',
        ]);

        DB::beginTransaction();
        try {
            $changes = [];

            // Update referral settings
            if ($request->has('referral')) {
                $referral = $request->referral;
                
                if (isset($referral['reward_days'])) {
                    AdminConfig::set('growth.referral_reward_days', $referral['reward_days'], 
                                   AdminConfig::TYPE_INTEGER, AdminConfig::GROUP_GROWTH);
                    $changes['referral_reward_days'] = $referral['reward_days'];
                }
                
                if (isset($referral['enabled'])) {
                    AdminConfig::set('growth.referral_enabled', $referral['enabled'], 
                                   AdminConfig::TYPE_BOOLEAN, AdminConfig::GROUP_GROWTH);
                    $changes['referral_enabled'] = $referral['enabled'];
                }

                if (isset($referral['minimum_referrals'])) {
                    AdminConfig::set('growth.referral_minimum', $referral['minimum_referrals'], 
                                   AdminConfig::TYPE_INTEGER, AdminConfig::GROUP_GROWTH);
                    $changes['referral_minimum'] = $referral['minimum_referrals'];
                }
            }

            // Update gamification settings
            if ($request->has('gamification')) {
                $gamification = $request->gamification;
                
                if (isset($gamification['enabled'])) {
                    AdminConfig::set('growth.gamification_enabled', $gamification['enabled'], 
                                   AdminConfig::TYPE_BOOLEAN, AdminConfig::GROUP_GROWTH);
                    $changes['gamification_enabled'] = $gamification['enabled'];
                }

                if (isset($gamification['streak_thresholds'])) {
                    $thresholds = $gamification['streak_thresholds'];
                    
                    foreach ($thresholds as $period => $days) {
                        AdminConfig::set("growth.streak_threshold_{$period}", $days, 
                                       AdminConfig::TYPE_INTEGER, AdminConfig::GROUP_GROWTH);
                        $changes["streak_threshold_{$period}"] = $days;
                    }
                }

                if (isset($gamification['badges_enabled'])) {
                    AdminConfig::set('growth.badges_enabled', $gamification['badges_enabled'], 
                                   AdminConfig::TYPE_BOOLEAN, AdminConfig::GROUP_GROWTH);
                    $changes['badges_enabled'] = $gamification['badges_enabled'];
                }
            }

            // Update retention settings
            if ($request->has('retention')) {
                $retention = $request->retention;
                
                foreach (['email_reminders', 'push_reminders'] as $key) {
                    if (isset($retention[$key])) {
                        AdminConfig::set("growth.{$key}_enabled", $retention[$key], 
                                       AdminConfig::TYPE_BOOLEAN, AdminConfig::GROUP_GROWTH);
                        $changes["{$key}_enabled"] = $retention[$key];
                    }
                }

                if (isset($retention['reminder_intervals'])) {
                    AdminConfig::set('growth.reminder_intervals', $retention['reminder_intervals'], 
                                   AdminConfig::TYPE_ARRAY, AdminConfig::GROUP_GROWTH);
                    $changes['reminder_intervals'] = $retention['reminder_intervals'];
                }
            }

            // Update A/B testing
            if ($request->has('ab_testing.enabled')) {
                AdminConfig::set('growth.ab_testing_enabled', $request->input('ab_testing.enabled'), 
                               AdminConfig::TYPE_BOOLEAN, AdminConfig::GROUP_GROWTH);
                $changes['ab_testing_enabled'] = $request->input('ab_testing.enabled');
            }

            AuditLog::logSystemAction('growth_config_updated', [
                'changes' => $changes,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Growth configuration updated successfully',
                'changes' => $changes,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update growth configuration'], 500);
        }
    }

    /**
     * Get referral system statistics
     */
    public function referralStats(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', AdminController::class);

        $days = $request->get('days', 30);
        $dateFrom = now()->subDays($days);

        $stats = [
            'total_referrals' => DB::table('referrals')->count(),
            'successful_referrals' => DB::table('referrals')->where('status', 'completed')->count(),
            'pending_referrals' => DB::table('referrals')->where('status', 'pending')->count(),
            'referrals_period' => DB::table('referrals')
                                    ->where('created_at', '>=', $dateFrom)
                                    ->count(),
            'top_referrers' => DB::table('referrals')
                                 ->select('referrer_id', DB::raw('COUNT(*) as referral_count'))
                                 ->where('created_at', '>=', $dateFrom)
                                 ->groupBy('referrer_id')
                                 ->orderBy('referral_count', 'desc')
                                 ->limit(10)
                                 ->get(),
            'conversion_rate' => $this->calculateReferralConversionRate($dateFrom),
        ];

        return response()->json($stats);
    }

    /**
     * Get gamification statistics
     */
    public function gamificationStats(Request $request): JsonResponse
    {
        $this->authorize('viewAnalytics', AdminController::class);

        $stats = [
            'active_streaks' => DB::table('user_streaks')
                                 ->where('is_active', true)
                                 ->count(),
            'streak_distribution' => DB::table('user_streaks')
                                      ->select(
                                          DB::raw('CASE 
                                              WHEN current_streak >= 365 THEN "yearly"
                                              WHEN current_streak >= 90 THEN "quarterly"  
                                              WHEN current_streak >= 30 THEN "monthly"
                                              WHEN current_streak >= 7 THEN "weekly"
                                              ELSE "daily"
                                          END as streak_type'),
                                          DB::raw('COUNT(*) as count')
                                      )
                                      ->groupBy('streak_type')
                                      ->get(),
            'badges_earned' => DB::table('user_badges')->count(),
            'top_badge_earners' => DB::table('user_badges')
                                    ->select('user_id', DB::raw('COUNT(*) as badge_count'))
                                    ->groupBy('user_id')
                                    ->orderBy('badge_count', 'desc')
                                    ->limit(10)
                                    ->get(),
        ];

        return response()->json($stats);
    }

    /**
     * Create A/B test
     */
    public function createABTest(Request $request): JsonResponse
    {
        $this->authorize('configureGrowth', AdminController::class);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:500',
            'variants' => 'required|array|min:2|max:4',
            'variants.*.name' => 'required|string|max:100',
            'variants.*.weight' => 'required|integer|min:1|max:100',
            'variants.*.config' => 'required|array',
            'target_metric' => 'required|string',
            'duration_days' => 'required|integer|min:1|max:90',
        ]);

        // Validate variant weights sum to 100
        $totalWeight = array_sum(array_column($request->variants, 'weight'));
        if ($totalWeight !== 100) {
            return response()->json(['error' => 'Variant weights must sum to 100'], 400);
        }

        DB::beginTransaction();
        try {
            $test = DB::table('ab_tests')->insertGetId([
                'name' => $request->name,
                'description' => $request->description,
                'variants' => json_encode($request->variants),
                'target_metric' => $request->target_metric,
                'status' => 'active',
                'started_at' => now(),
                'ends_at' => now()->addDays($request->duration_days),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            AuditLog::logSystemAction('ab_test_created', [
                'test_id' => $test,
                'name' => $request->name,
                'variants_count' => count($request->variants),
            ]);

            DB::commit();

            return response()->json([
                'test_id' => $test,
                'message' => 'A/B test created successfully',
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to create A/B test'], 500);
        }
    }

    /**
     * Get A/B test results
     */
    public function abTestResults(int $testId): JsonResponse
    {
        $this->authorize('viewAnalytics', AdminController::class);

        $test = DB::table('ab_tests')->where('id', $testId)->first();
        
        if (!$test) {
            return response()->json(['error' => 'A/B test not found'], 404);
        }

        $results = DB::table('ab_test_assignments')
                     ->select('variant', DB::raw('COUNT(*) as users'))
                     ->where('test_id', $testId)
                     ->groupBy('variant')
                     ->get();

        $conversions = DB::table('ab_test_conversions')
                         ->select('variant', DB::raw('COUNT(*) as conversions'))
                         ->where('test_id', $testId)
                         ->groupBy('variant')
                         ->get()
                         ->keyBy('variant');

        // Calculate conversion rates
        $variantResults = $results->map(function ($result) use ($conversions) {
            $conversionCount = $conversions[$result->variant]->conversions ?? 0;
            $conversionRate = $result->users > 0 ? ($conversionCount / $result->users) * 100 : 0;
            
            return [
                'variant' => $result->variant,
                'users' => $result->users,
                'conversions' => $conversionCount,
                'conversion_rate' => round($conversionRate, 2),
            ];
        });

        return response()->json([
            'test' => $test,
            'results' => $variantResults,
            'is_completed' => now() > $test->ends_at,
        ]);
    }

    /**
     * Export growth configuration and analytics
     */
    public function export(Request $request): JsonResponse
    {
        $this->authorize('exportAnalytics', AdminController::class);

        $data = [
            'configuration' => AdminConfig::group(AdminConfig::GROUP_GROWTH)->get(),
            'referral_stats' => $this->referralStats($request)->getData(true),
            'gamification_stats' => $this->gamificationStats($request)->getData(true),
            'ab_tests' => $this->getActiveABTests(),
            'exported_at' => now()->toISOString(),
        ];

        AuditLog::logAction('growth_config_exported', null, [
            'format' => $request->get('format', 'json'),
        ]);

        return response()->json($data);
    }

    /**
     * Get growth statistics overview
     */
    private function getGrowthStats(): array
    {
        return [
            'referrals' => [
                'total' => DB::table('referrals')->count(),
                'this_month' => DB::table('referrals')
                                 ->where('created_at', '>=', now()->startOfMonth())
                                 ->count(),
                'conversion_rate' => $this->calculateReferralConversionRate(now()->subDays(30)),
            ],
            'streaks' => [
                'active' => DB::table('user_streaks')->where('is_active', true)->count(),
                'longest' => DB::table('user_streaks')->max('current_streak') ?? 0,
            ],
            'badges' => [
                'total_earned' => DB::table('user_badges')->count(),
                'unique_earners' => DB::table('user_badges')->distinct('user_id')->count('user_id'),
            ],
            'retention' => [
                'day_1' => $this->calculateRetentionRate(1),
                'day_7' => $this->calculateRetentionRate(7),
                'day_30' => $this->calculateRetentionRate(30),
            ],
        ];
    }

    /**
     * Get active A/B tests
     */
    private function getActiveABTests(): array
    {
        return DB::table('ab_tests')
                 ->where('status', 'active')
                 ->where('ends_at', '>', now())
                 ->get()
                 ->toArray();
    }

    /**
     * Calculate referral conversion rate
     */
    private function calculateReferralConversionRate(\Carbon\Carbon $from): float
    {
        $totalReferrals = DB::table('referrals')->where('created_at', '>=', $from)->count();
        $completedReferrals = DB::table('referrals')
                                ->where('created_at', '>=', $from)
                                ->where('status', 'completed')
                                ->count();

        return $totalReferrals > 0 ? round(($completedReferrals / $totalReferrals) * 100, 2) : 0;
    }

    /**
     * Calculate retention rate for given days
     */
    private function calculateRetentionRate(int $days): float
    {
        $cohortDate = now()->subDays($days + 1)->startOfDay();
        
        $newUsers = DB::table('users')
                      ->whereDate('created_at', $cohortDate)
                      ->count();

        $returnedUsers = DB::table('users')
                           ->whereDate('created_at', $cohortDate)
                           ->where('last_active_at', '>=', $cohortDate->copy()->addDays($days))
                           ->count();

        return $newUsers > 0 ? round(($returnedUsers / $newUsers) * 100, 2) : 0;
    }
}