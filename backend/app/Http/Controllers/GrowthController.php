<?php

namespace App\Http\Controllers;

use App\Domain\Growth\Actions\CreateReferralLinkAction;
use App\Domain\Growth\Actions\ProcessReferralAction;
use App\Domain\Growth\Actions\ValidateStreakAction;
use App\Domain\Growth\Actions\AwardBadgeAction;
use App\Domain\Growth\Actions\TrackMilestoneAction;
use App\Domain\Growth\DTOs\ReferralLinkDTO;
use App\Domain\Growth\DTOs\GamificationEventDTO;
use App\Domain\Growth\Services\GrowthMetricsService;
use App\Domain\Growth\Services\ABTestingService;
use App\Domain\Growth\Services\CohortAnalysisService;
use App\Http\Requests\CreateReferralLinkRequest;
use App\Http\Requests\ProcessReferralRequest;
use App\Http\Requests\GamificationEventRequest;
use App\Http\Resources\ReferralLinkResource;
use App\Http\Resources\GrowthMetricsResource;
use App\Http\Resources\CohortAnalysisResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GrowthController extends Controller
{
    public function __construct(
        private CreateReferralLinkAction $createReferralLink,
        private ProcessReferralAction $processReferral,
        private ValidateStreakAction $validateStreak,
        private AwardBadgeAction $awardBadge,
        private TrackMilestoneAction $trackMilestone,
        private GrowthMetricsService $metricsService,
        private ABTestingService $abTestingService,
        private CohortAnalysisService $cohortService
    ) {
        $this->middleware('auth:sanctum');
        $this->middleware('throttle:growth-api')->except(['getABTestVariant', 'getGrowthConfig']);
    }

    /**
     * Create a referral link for the authenticated user
     */
    public function createReferralLink(CreateReferralLinkRequest $request)
    {
        try {
            $user = Auth::user();
            
            if (!config('growth.referrals.enabled')) {
                return response()->json([
                    'message' => 'Referral system is currently disabled'
                ], Response::HTTP_SERVICE_UNAVAILABLE);
            }

            $referralLinkDTO = ReferralLinkDTO::from([
                'user_id' => $user->id,
                'campaign' => $request->campaign ?? 'general',
                'source' => $request->source ?? 'app',
                'metadata' => $request->metadata ?? [],
            ]);

            $referralLink = $this->createReferralLink->execute($referralLinkDTO);

            return response()->json([
                'data' => new ReferralLinkResource($referralLink),
                'message' => 'Referral link created successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to create referral link', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Failed to create referral link'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Process a referral when a new user signs up
     */
    public function processReferral(ProcessReferralRequest $request)
    {
        try {
            $result = $this->processReferral->execute([
                'referral_code' => $request->referral_code,
                'new_user_id' => Auth::id(),
                'device_info' => $request->device_info ?? [],
            ]);

            if ($result['success']) {
                return response()->json([
                    'message' => 'Referral processed successfully',
                    'reward_days' => $result['reward_days'] ?? 0,
                    'referrer_reward_days' => $result['referrer_reward_days'] ?? 0
                ]);
            }

            return response()->json([
                'message' => $result['message'] ?? 'Invalid or expired referral code'
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Exception $e) {
            Log::error('Failed to process referral', [
                'referral_code' => $request->referral_code,
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to process referral'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get referral stats for the authenticated user
     */
    public function getReferralStats()
    {
        $user = Auth::user();
        $cacheKey = "referral_stats:{$user->id}";

        $stats = Cache::remember($cacheKey, 300, function () use ($user) {
            return $this->metricsService->getReferralStats($user->id);
        });

        return response()->json(['data' => $stats]);
    }

    /**
     * Track gamification events (streaks, badges, points)
     */
    public function trackGamificationEvent(GamificationEventRequest $request)
    {
        try {
            $user = Auth::user();
            $eventDTO = GamificationEventDTO::from([
                'user_id' => $user->id,
                'event_type' => $request->event_type,
                'event_data' => $request->event_data ?? [],
                'occurred_at' => $request->occurred_at ?? now(),
            ]);

            $results = [];

            // Validate and update streak
            if (in_array($request->event_type, ['dream_recorded', 'dream_analyzed'])) {
                $streakResult = $this->validateStreak->execute($eventDTO);
                $results['streak'] = $streakResult;

                // Check for streak milestones
                if ($streakResult['milestone_reached'] ?? false) {
                    $this->trackMilestone->execute([
                        'user_id' => $user->id,
                        'milestone_type' => 'streak',
                        'milestone_value' => $streakResult['current_streak'],
                        'context' => ['event_type' => $request->event_type]
                    ]);
                }
            }

            // Award badges based on the event
            $badgeResult = $this->awardBadge->execute($eventDTO);
            if (!empty($badgeResult['badges_awarded'])) {
                $results['badges'] = $badgeResult;
            }

            return response()->json([
                'message' => 'Gamification event tracked successfully',
                'data' => $results
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to track gamification event', [
                'user_id' => Auth::id(),
                'event_type' => $request->event_type,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to track event'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get user's gamification status (streaks, badges, points)
     */
    public function getGamificationStatus()
    {
        $user = Auth::user();
        $cacheKey = "gamification_status:{$user->id}";

        $status = Cache::remember($cacheKey, 300, function () use ($user) {
            return $this->metricsService->getGamificationStatus($user->id);
        });

        return response()->json(['data' => $status]);
    }

    /**
     * Get A/B test variant for a specific experiment
     */
    public function getABTestVariant(Request $request)
    {
        $request->validate([
            'experiment' => 'required|string',
        ]);

        $user = Auth::user();
        $variant = $this->abTestingService->getVariantForUser(
            $user->id,
            $request->experiment
        );

        return response()->json([
            'experiment' => $request->experiment,
            'variant' => $variant,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Track A/B test conversion events
     */
    public function trackABTestConversion(Request $request)
    {
        $request->validate([
            'experiment' => 'required|string',
            'variant' => 'required|string',
            'event_type' => 'required|string',
            'value' => 'nullable|numeric',
        ]);

        try {
            $this->abTestingService->trackConversion([
                'user_id' => Auth::id(),
                'experiment' => $request->experiment,
                'variant' => $request->variant,
                'event_type' => $request->event_type,
                'value' => $request->value,
                'occurred_at' => now(),
            ]);

            return response()->json(['message' => 'Conversion tracked successfully']);

        } catch (\Exception $e) {
            Log::error('Failed to track A/B test conversion', [
                'user_id' => Auth::id(),
                'experiment' => $request->experiment,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to track conversion'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get growth metrics for analytics dashboards
     */
    public function getGrowthMetrics(Request $request)
    {
        $request->validate([
            'period' => 'nullable|string|in:day,week,month,quarter,year',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'segment' => 'nullable|string',
        ]);

        // Only allow admins or specific roles to access growth metrics
        if (!Auth::user()->hasRole(['admin', 'growth_manager'])) {
            return response()->json([
                'message' => 'Insufficient permissions'
            ], Response::HTTP_FORBIDDEN);
        }

        try {
            $metrics = $this->metricsService->getGrowthMetrics([
                'period' => $request->period ?? 'week',
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'segment' => $request->segment,
            ]);

            return response()->json([
                'data' => new GrowthMetricsResource($metrics)
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get growth metrics', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to retrieve metrics'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get cohort analysis data
     */
    public function getCohortAnalysis(Request $request)
    {
        $request->validate([
            'period' => 'nullable|string|in:day,week,month',
            'cohort_type' => 'nullable|string|in:signup,first_dream,premium_trial',
            'retention_periods' => 'nullable|array',
        ]);

        // Admin-only endpoint
        if (!Auth::user()->hasRole(['admin', 'growth_manager'])) {
            return response()->json([
                'message' => 'Insufficient permissions'
            ], Response::HTTP_FORBIDDEN);
        }

        try {
            $analysis = $this->cohortService->generateCohortAnalysis([
                'period' => $request->period ?? 'week',
                'cohort_type' => $request->cohort_type ?? 'signup',
                'retention_periods' => $request->retention_periods ?? ['D1', 'D7', 'D30'],
            ]);

            return response()->json([
                'data' => new CohortAnalysisResource($analysis)
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to generate cohort analysis', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to generate cohort analysis'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get growth configuration for remote feature flags
     */
    public function getGrowthConfig()
    {
        $publicConfig = [
            'referrals_enabled' => config('growth.referrals.enabled'),
            'gamification_enabled' => config('growth.gamification.enabled'),
            'ab_testing_enabled' => config('growth.ab_testing.enabled'),
            'experiments' => collect(config('growth.ab_testing.experiments', []))
                ->filter(fn ($exp) => $exp['enabled'] ?? false)
                ->map(fn ($exp) => [
                    'variants' => $exp['variants'],
                    'traffic_split' => $exp['traffic_split']
                ])
                ->toArray(),
        ];

        return response()->json([
            'data' => $publicConfig,
            'timestamp' => now()->toISOString()
        ]);
    }
}