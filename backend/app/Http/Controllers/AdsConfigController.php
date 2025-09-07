<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdEventRequest;
use App\Http\Resources\AdConfigResource;
use App\Services\AdsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AdsConfigController extends Controller
{
    public function __construct(
        private readonly AdsService $adsService
    ) {
    }

    /**
     * Get ads configuration for the current user/region
     */
    public function getConfig(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $region = $request->header('X-User-Region', 'US');
            $deviceType = $request->header('X-Device-Type', 'mobile');
            $appVersion = $request->header('X-App-Version', '1.0.0');

            // Check if user is premium (no ads)
            $isPremium = $user?->hasActiveSubscription() ?? false;

            if ($isPremium) {
                return response()->json([
                    'enabled' => false,
                    'reason' => 'Premium user - ads disabled',
                    'version' => config('ads.version'),
                ]);
            }

            $config = $this->adsService->getConfigForUser($user, $region, [
                'device_type' => $deviceType,
                'app_version' => $appVersion,
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json(new AdConfigResource($config));

        } catch (\Exception $e) {
            Log::error('Failed to fetch ads config', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
                'region' => $region ?? 'unknown',
            ]);

            // Return basic fallback config
            return response()->json([
                'enabled' => false,
                'reason' => 'Configuration error',
                'version' => config('ads.version'),
            ], 500);
        }
    }

    /**
     * Log ad events (impressions, clicks, errors, etc.)
     */
    public function logEvent(AdEventRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $events = $request->validated()['events'];

            // Process each event
            $processedEvents = [];
            foreach ($events as $eventData) {
                $processedEvent = $this->adsService->processAdEvent(
                    $eventData,
                    $user,
                    $request->ip(),
                    $request->userAgent()
                );
                
                if ($processedEvent) {
                    $processedEvents[] = $processedEvent;
                }
            }

            // Store events asynchronously
            if (!empty($processedEvents)) {
                $this->adsService->storeEventsBatch($processedEvents);
            }

            return response()->json([
                'success' => true,
                'events_processed' => count($processedEvents),
                'timestamp' => now()->toISOString(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to log ad events', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
                'events_count' => count($request->validated()['events'] ?? []),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to process ad events',
            ], 500);
        }
    }

    /**
     * Get ad analytics for the current user (for debugging/admin)
     */
    public function getAnalytics(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json(['error' => 'Authentication required'], 401);
            }

            $timeframe = $request->query('timeframe', '7d'); // 1d, 7d, 30d
            $analytics = $this->adsService->getUserAnalytics($user, $timeframe);

            return response()->json([
                'user_id' => $user->id,
                'timeframe' => $timeframe,
                'analytics' => $analytics,
                'generated_at' => now()->toISOString(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch ad analytics', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
                'timeframe' => $timeframe ?? 'unknown',
            ]);

            return response()->json([
                'error' => 'Failed to fetch analytics',
            ], 500);
        }
    }

    /**
     * Update user consent preferences
     */
    public function updateConsent(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json(['error' => 'Authentication required'], 401);
            }

            $validated = $request->validate([
                'gdpr_consent' => 'nullable|boolean',
                'ccpa_consent' => 'nullable|boolean',
                'att_status' => 'nullable|string|in:not_determined,restricted,denied,authorized',
                'consent_string' => 'nullable|string|max:1000',
                'version' => 'required|string|max:10',
            ]);

            $this->adsService->updateUserConsent($user, $validated);

            return response()->json([
                'success' => true,
                'updated_at' => now()->toISOString(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update consent', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to update consent preferences',
            ], 500);
        }
    }

    /**
     * Get house ads campaigns
     */
    public function getHouseAds(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $campaigns = $this->adsService->getActiveHouseAdCampaigns($user);

            return response()->json([
                'campaigns' => $campaigns,
                'updated_at' => now()->toISOString(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch house ads', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'campaigns' => [],
                'error' => 'Failed to fetch house ads',
            ], 500);
        }
    }
}