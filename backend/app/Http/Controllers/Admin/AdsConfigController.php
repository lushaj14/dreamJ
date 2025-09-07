<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminConfig;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdsConfigController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    /**
     * Get all ads configuration
     */
    public function index(): JsonResponse
    {
        $this->authorize('configureAds', AdminController::class);

        $config = AdminConfig::group(AdminConfig::GROUP_ADS)->get()->groupBy('group');
        
        $placements = config('admin.ads.placements');
        $frequencyCaps = config('admin.ads.frequency_caps');

        // Get runtime config values
        foreach ($placements as $key => &$placement) {
            $placement['enabled'] = AdminConfig::get("ads.{$key}_enabled", $placement['enabled']);
            if ($placement['type'] === 'native') {
                $placement['frequency_value'] = AdminConfig::get("ads.{$key}_frequency", 8);
            }
        }

        $dynamicConfig = [
            'interstitial_daily_cap' => AdminConfig::get('ads.interstitial_daily_cap', 2),
            'rewarded_daily_cap' => AdminConfig::get('ads.rewarded_daily_cap', 3),
            'minimum_ecpm' => AdminConfig::get('ads.minimum_ecpm', 0.5),
            'fill_rate_threshold' => AdminConfig::get('ads.fill_rate_threshold', 0.8),
        ];

        return response()->json([
            'placements' => $placements,
            'frequency_caps' => array_merge($frequencyCaps, $dynamicConfig),
            'config_history' => $config,
        ]);
    }

    /**
     * Update ads configuration
     */
    public function update(Request $request): JsonResponse
    {
        $this->authorize('configureAds', AdminController::class);

        $request->validate([
            'placements' => 'array',
            'placements.*.enabled' => 'boolean',
            'placements.*.frequency_value' => 'integer|min:1|max:50',
            'frequency_caps' => 'array',
            'frequency_caps.interstitial_daily_cap' => 'integer|min:0|max:10',
            'frequency_caps.rewarded_daily_cap' => 'integer|min:0|max:10',
            'frequency_caps.minimum_ecpm' => 'numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $changes = [];

            // Update placement configurations
            if ($request->has('placements')) {
                foreach ($request->placements as $placementKey => $settings) {
                    if (isset($settings['enabled'])) {
                        AdminConfig::set(
                            "ads.{$placementKey}_enabled",
                            $settings['enabled'],
                            AdminConfig::TYPE_BOOLEAN,
                            AdminConfig::GROUP_ADS
                        );
                        $changes["placement_{$placementKey}_enabled"] = $settings['enabled'];
                    }

                    if (isset($settings['frequency_value'])) {
                        AdminConfig::set(
                            "ads.{$placementKey}_frequency",
                            $settings['frequency_value'],
                            AdminConfig::TYPE_INTEGER,
                            AdminConfig::GROUP_ADS
                        );
                        $changes["placement_{$placementKey}_frequency"] = $settings['frequency_value'];
                    }
                }
            }

            // Update frequency caps
            if ($request->has('frequency_caps')) {
                $caps = $request->frequency_caps;

                if (isset($caps['interstitial_daily_cap'])) {
                    AdminConfig::set(
                        'ads.interstitial_daily_cap',
                        $caps['interstitial_daily_cap'],
                        AdminConfig::TYPE_INTEGER,
                        AdminConfig::GROUP_ADS
                    );
                    $changes['interstitial_daily_cap'] = $caps['interstitial_daily_cap'];
                }

                if (isset($caps['rewarded_daily_cap'])) {
                    AdminConfig::set(
                        'ads.rewarded_daily_cap',
                        $caps['rewarded_daily_cap'],
                        AdminConfig::TYPE_INTEGER,
                        AdminConfig::GROUP_ADS
                    );
                    $changes['rewarded_daily_cap'] = $caps['rewarded_daily_cap'];
                }

                if (isset($caps['minimum_ecpm'])) {
                    AdminConfig::set(
                        'ads.minimum_ecpm',
                        $caps['minimum_ecpm'],
                        AdminConfig::TYPE_STRING,
                        AdminConfig::GROUP_ADS
                    );
                    $changes['minimum_ecpm'] = $caps['minimum_ecpm'];
                }
            }

            // Log configuration change
            AuditLog::logSystemAction('ads_config_updated', [
                'changes' => $changes,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Ads configuration updated successfully',
                'changes' => $changes,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update ads configuration'], 500);
        }
    }

    /**
     * Get ads analytics and performance data
     */
    public function analytics(Request $request): JsonResponse
    {
        $this->authorize('viewAdAnalytics', AdminController::class);

        $request->validate([
            'date_from' => 'date',
            'date_to' => 'date|after_or_equal:date_from',
            'placement' => 'string',
        ]);

        $dateFrom = $request->date_from ? \Carbon\Carbon::parse($request->date_from) : now()->subDays(30);
        $dateTo = $request->date_to ? \Carbon\Carbon::parse($request->date_to) : now();

        $query = DB::table('ads_events')
                   ->whereBetween('created_at', [$dateFrom, $dateTo]);

        if ($request->placement) {
            $query->where('placement', $request->placement);
        }

        // Get event counts by type
        $events = $query->select('event_type', DB::raw('count(*) as count'))
                       ->groupBy('event_type')
                       ->get()
                       ->keyBy('event_type');

        // Get revenue data
        $revenue = DB::table('ad_revenues')
                     ->whereBetween('date', [$dateFrom, $dateTo])
                     ->when($request->placement, function ($q, $placement) {
                         $q->where('placement', $placement);
                     })
                     ->selectRaw('
                         SUM(revenue_usd) as total_revenue,
                         SUM(impressions) as total_impressions,
                         AVG(ecpm) as avg_ecpm,
                         AVG(fill_rate) as avg_fill_rate
                     ')
                     ->first();

        // Get performance by placement
        $placementStats = DB::table('ads_events')
                            ->whereBetween('created_at', [$dateFrom, $dateTo])
                            ->select('placement', 'event_type', DB::raw('count(*) as count'))
                            ->groupBy('placement', 'event_type')
                            ->get()
                            ->groupBy('placement');

        // Calculate metrics
        $impressions = $events['impression']->count ?? 0;
        $clicks = $events['click']->count ?? 0;
        $ctr = $impressions > 0 ? ($clicks / $impressions) * 100 : 0;

        return response()->json([
            'overview' => [
                'impressions' => $impressions,
                'clicks' => $clicks,
                'ctr' => round($ctr, 2),
                'revenue' => $revenue->total_revenue ?? 0,
                'ecpm' => $revenue->avg_ecpm ?? 0,
                'fill_rate' => $revenue->avg_fill_rate ?? 0,
            ],
            'events' => $events,
            'revenue' => $revenue,
            'placement_stats' => $placementStats,
            'date_range' => [$dateFrom->toDateString(), $dateTo->toDateString()],
        ]);
    }

    /**
     * Get ads performance trends
     */
    public function trends(Request $request): JsonResponse
    {
        $this->authorize('viewAdAnalytics', AdminController::class);

        $days = $request->get('days', 30);
        $dateFrom = now()->subDays($days);

        // Daily impressions and revenue
        $dailyStats = DB::table('ad_revenues')
                        ->where('date', '>=', $dateFrom)
                        ->select('date', 
                                DB::raw('SUM(impressions) as impressions'),
                                DB::raw('SUM(revenue_usd) as revenue'),
                                DB::raw('AVG(ecpm) as ecpm'),
                                DB::raw('AVG(fill_rate) as fill_rate'))
                        ->groupBy('date')
                        ->orderBy('date')
                        ->get();

        // Hourly distribution
        $hourlyStats = DB::table('ads_events')
                         ->where('created_at', '>=', $dateFrom)
                         ->where('event_type', 'impression')
                         ->select(DB::raw('HOUR(created_at) as hour'),
                                 DB::raw('count(*) as impressions'))
                         ->groupBy('hour')
                         ->orderBy('hour')
                         ->get();

        return response()->json([
            'daily_stats' => $dailyStats,
            'hourly_distribution' => $hourlyStats,
        ]);
    }

    /**
     * Test ad configuration
     */
    public function testConfig(Request $request): JsonResponse
    {
        $this->authorize('configureAds', AdminController::class);

        $request->validate([
            'placement' => 'required|string',
            'user_id' => 'nullable|integer',
        ]);

        $placement = $request->placement;
        $userId = $request->user_id ?? auth()->id();

        // Simulate ad request logic
        $enabled = AdminConfig::get("ads.{$placement}_enabled", true);
        
        if (!$enabled) {
            return response()->json([
                'can_show' => false,
                'reason' => 'Placement disabled',
                'config' => ['enabled' => false],
            ]);
        }

        // Check frequency caps
        $dailyCap = $this->getDailyCapForPlacement($placement);
        $userAdsToday = $this->getUserAdCountToday($userId, $placement);

        $canShow = $userAdsToday < $dailyCap;

        return response()->json([
            'can_show' => $canShow,
            'reason' => $canShow ? 'OK' : 'Daily cap exceeded',
            'config' => [
                'enabled' => $enabled,
                'daily_cap' => $dailyCap,
                'user_ads_today' => $userAdsToday,
                'remaining' => max(0, $dailyCap - $userAdsToday),
            ],
        ]);
    }

    /**
     * Export ads configuration and analytics
     */
    public function export(Request $request): JsonResponse
    {
        $this->authorize('exportAnalytics', AdminController::class);

        $request->validate([
            'format' => 'in:csv,json',
            'include_analytics' => 'boolean',
            'date_from' => 'date',
            'date_to' => 'date|after_or_equal:date_from',
        ]);

        $data = [
            'configuration' => AdminConfig::group(AdminConfig::GROUP_ADS)->get(),
            'placements' => config('admin.ads.placements'),
            'exported_at' => now()->toISOString(),
        ];

        if ($request->include_analytics) {
            $analyticsResponse = $this->analytics($request);
            $data['analytics'] = $analyticsResponse->getData(true);
        }

        AuditLog::logAction('ads_config_exported', null, [
            'format' => $request->format,
            'include_analytics' => $request->include_analytics,
        ]);

        return response()->json($data);
    }

    /**
     * Reset ads configuration to defaults
     */
    public function resetToDefaults(): JsonResponse
    {
        $this->authorize('configureAds', AdminController::class);

        DB::beginTransaction();
        try {
            // Delete all ads config entries
            AdminConfig::where('group', AdminConfig::GROUP_ADS)->delete();

            // Re-seed defaults
            AdminConfig::seedDefaults();

            AuditLog::logSystemAction('ads_config_reset', [
                'reset_to' => 'defaults',
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Ads configuration reset to defaults successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to reset configuration'], 500);
        }
    }

    /**
     * Get daily cap for placement
     */
    private function getDailyCapForPlacement(string $placement): int
    {
        return match ($placement) {
            'interstitial_analysis' => AdminConfig::get('ads.interstitial_daily_cap', 2),
            'rewarded_premium' => AdminConfig::get('ads.rewarded_daily_cap', 3),
            default => 999, // No cap for banner/native ads
        };
    }

    /**
     * Get user's ad count for today
     */
    private function getUserAdCountToday(int $userId, string $placement): int
    {
        return DB::table('ads_events')
                 ->where('user_id', $userId)
                 ->where('placement', $placement)
                 ->where('event_type', 'impression')
                 ->whereDate('created_at', today())
                 ->count();
    }
}