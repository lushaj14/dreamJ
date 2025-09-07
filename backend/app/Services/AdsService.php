<?php

namespace App\Services;

use App\Jobs\ProcessAdEventsBatch;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AdsService
{
    private const CONFIG_CACHE_KEY = 'ads_config';
    private const USER_CONSENT_CACHE_KEY = 'user_consent';
    private const CONFIG_CACHE_TTL = 300; // 5 minutes

    /**
     * Get ads configuration for a specific user and region
     */
    public function getConfigForUser(?User $user, string $region, array $context = []): array
    {
        $cacheKey = $this->getConfigCacheKey($user, $region, $context);
        
        return Cache::remember($cacheKey, self::CONFIG_CACHE_TTL, function () use ($user, $region, $context) {
            $config = $this->buildAdConfig($user, $region, $context);
            $this->applyABTests($config, $user);
            $this->applyRegionalSettings($config, $region);
            
            return $config;
        });
    }

    /**
     * Process a single ad event
     */
    public function processAdEvent(array $eventData, ?User $user, string $userIp, string $userAgent): ?array
    {
        try {
            // Validate event data
            if (!$this->isValidAdEvent($eventData)) {
                return null;
            }

            // Enrich event with additional context
            $processedEvent = [
                'type' => $eventData['type'],
                'ad_type' => $eventData['adType'],
                'placement' => $eventData['placement'],
                'provider' => $eventData['provider'] ?? null,
                'timestamp' => $eventData['timestamp'],
                'session_id' => $eventData['sessionId'],
                'user_id' => $user?->id,
                'user_ip' => $this->hashIp($userIp),
                'user_agent' => $userAgent,
                'metadata' => $eventData['metadata'] ?? [],
                'created_at' => now(),
            ];

            // Add revenue data if available
            if (isset($eventData['metadata']['revenue'])) {
                $processedEvent['revenue'] = (float) $eventData['metadata']['revenue'];
                $processedEvent['ecpm'] = (float) ($eventData['metadata']['ecpm'] ?? 0);
            }

            // Add device/app context
            $processedEvent['app_version'] = $context['app_version'] ?? null;
            $processedEvent['device_type'] = $context['device_type'] ?? 'mobile';

            return $processedEvent;

        } catch (\Exception $e) {
            Log::error('Failed to process ad event', [
                'error' => $e->getMessage(),
                'event_type' => $eventData['type'] ?? 'unknown',
                'user_id' => $user?->id,
            ]);
            
            return null;
        }
    }

    /**
     * Store a batch of processed events
     */
    public function storeEventsBatch(array $events): void
    {
        ProcessAdEventsBatch::dispatch($events);
    }

    /**
     * Update user consent preferences
     */
    public function updateUserConsent(User $user, array $consentData): void
    {
        DB::table('user_ad_consents')->updateOrInsert(
            ['user_id' => $user->id],
            [
                'gdpr_consent' => $consentData['gdpr_consent'],
                'ccpa_consent' => $consentData['ccpa_consent'],
                'att_status' => $consentData['att_status'],
                'consent_string' => $consentData['consent_string'] ?? null,
                'version' => $consentData['version'],
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        // Clear user config cache
        $this->clearUserConfigCache($user);
    }

    /**
     * Get user analytics
     */
    public function getUserAnalytics(User $user, string $timeframe): array
    {
        $startDate = $this->getStartDateForTimeframe($timeframe);

        $events = DB::table('ad_events')
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $startDate)
            ->get();

        return [
            'total_impressions' => $events->where('type', 'impression')->count(),
            'total_clicks' => $events->where('type', 'click')->count(),
            'total_rewards' => $events->where('type', 'reward')->count(),
            'total_revenue' => $events->sum('revenue'),
            'ctr' => $this->calculateCTR($events),
            'average_ecpm' => $events->where('ecpm', '>', 0)->avg('ecpm'),
            'events_by_type' => $events->groupBy('type')->map->count(),
            'events_by_placement' => $events->groupBy('placement')->map->count(),
            'events_by_provider' => $events->groupBy('provider')->map->count(),
        ];
    }

    /**
     * Get active house ad campaigns
     */
    public function getActiveHouseAdCampaigns(?User $user): array
    {
        $campaigns = Config::get('ads.house_ads.campaigns', []);
        $activeCampaigns = array_filter($campaigns, fn($c) => $c['enabled']);

        // Sort by priority
        usort($activeCampaigns, fn($a, $b) => $a['priority'] <=> $b['priority']);

        return $activeCampaigns;
    }

    /**
     * Build complete ad configuration
     */
    private function buildAdConfig(?User $user, string $region, array $context): array
    {
        $config = Config::get('ads');
        
        // Check if ads should be enabled for this user/region
        $enabled = $this->shouldEnableAds($user, $region);
        
        if (!$enabled) {
            return [
                'enabled' => false,
                'version' => $config['version'],
                'reason' => 'Ads disabled for this user/region',
            ];
        }

        // Filter providers based on region/user preferences
        $enabledProviders = $this->getEnabledProviders($config['providers'], $region);

        return [
            'enabled' => true,
            'version' => $config['version'],
            'test_mode' => $config['test_mode'],
            'providers' => $enabledProviders,
            'placements' => $config['placements'],
            'frequency' => $config['frequency'],
            'house_ads' => $config['house_ads'],
            'consent' => $config['consent'],
        ];
    }

    /**
     * Apply A/B test variants to configuration
     */
    private function applyABTests(array &$config, ?User $user): void
    {
        if (!$user || !Config::get('ads.experiments')) {
            return;
        }

        $experiments = Config::get('ads.experiments');
        
        foreach ($experiments as $experimentName => $experiment) {
            if (!$experiment['enabled']) {
                continue;
            }

            $variant = $this->getUserExperimentVariant($user, $experimentName, $experiment);
            
            if ($variant && isset($experiment['variants'][$variant])) {
                $this->applyExperimentVariant($config, $experimentName, $experiment['variants'][$variant]);
            }
        }
    }

    /**
     * Apply regional settings to configuration
     */
    private function applyRegionalSettings(array &$config, string $region): void
    {
        $regionalSettings = Config::get("ads.regions.{$region}") ?? Config::get('ads.regions.default');
        
        if (!$regionalSettings['enabled']) {
            $config['enabled'] = false;
            $config['reason'] = $regionalSettings['reason'] ?? 'Ads disabled in this region';
            return;
        }

        // Filter providers based on regional settings
        if (isset($regionalSettings['providers'])) {
            $allowedProviders = $regionalSettings['providers'];
            $config['providers'] = array_filter(
                $config['providers'], 
                fn($p) => in_array($p['name'], $allowedProviders)
            );
        }

        // Apply reduced frequency for certain regions (e.g., EU)
        if (isset($regionalSettings['reduced_frequency']) && $regionalSettings['reduced_frequency']) {
            $config['frequency']['daily_cap'] = max(1, $config['frequency']['daily_cap'] * 0.7);
            $config['frequency']['session_cap'] = max(1, $config['frequency']['session_cap'] * 0.7);
            $config['placements']['native']['frequency'] = min(20, $config['placements']['native']['frequency'] * 1.5);
        }
    }

    /**
     * Check if ads should be enabled for user/region
     */
    private function shouldEnableAds(?User $user, string $region): bool
    {
        // Check if globally enabled
        if (!Config::get('ads.enabled')) {
            return false;
        }

        // Check if user is premium
        if ($user && $user->hasActiveSubscription()) {
            return false;
        }

        // Check regional restrictions
        $regionalSettings = Config::get("ads.regions.{$region}") ?? Config::get('ads.regions.default');
        if (!$regionalSettings['enabled']) {
            return false;
        }

        // Check user consent if required
        if ($user && $this->isConsentRequired($region)) {
            $consent = $this->getUserConsent($user);
            if (!$consent || !$this->hasValidConsent($consent, $region)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get enabled providers for region
     */
    private function getEnabledProviders(array $providers, string $region): array
    {
        $enabledProviders = [];
        
        foreach ($providers as $provider) {
            if (!$provider['enabled']) {
                continue;
            }

            // Check if provider is allowed in this region
            $regionalSettings = Config::get("ads.regions.{$region}");
            if ($regionalSettings && isset($regionalSettings['providers'])) {
                if (!in_array($provider['name'], $regionalSettings['providers'])) {
                    continue;
                }
            }

            $enabledProviders[] = $provider;
        }

        return $enabledProviders;
    }

    /**
     * Validate ad event structure
     */
    private function isValidAdEvent(array $event): bool
    {
        $requiredFields = ['type', 'adType', 'placement', 'timestamp', 'sessionId'];
        
        foreach ($requiredFields as $field) {
            if (!isset($event[$field]) || empty($event[$field])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Hash IP address for privacy
     */
    private function hashIp(string $ip): string
    {
        return hash('sha256', $ip . Config::get('app.key'));
    }

    /**
     * Calculate click-through rate
     */
    private function calculateCTR($events): float
    {
        $impressions = $events->where('type', 'impression')->count();
        $clicks = $events->where('type', 'click')->count();
        
        return $impressions > 0 ? ($clicks / $impressions) * 100 : 0;
    }

    /**
     * Get cache key for user config
     */
    private function getConfigCacheKey(?User $user, string $region, array $context): string
    {
        $userId = $user?->id ?? 'anonymous';
        $contextHash = md5(serialize($context));
        
        return "ads_config:{$userId}:{$region}:{$contextHash}";
    }

    /**
     * Clear user configuration cache
     */
    private function clearUserConfigCache(User $user): void
    {
        $pattern = "ads_config:{$user->id}:*";
        
        // In production, you'd use a more sophisticated cache clearing method
        // This is a simplified version
        Cache::forget($pattern);
    }

    /**
     * Get start date for analytics timeframe
     */
    private function getStartDateForTimeframe(string $timeframe): Carbon
    {
        return match ($timeframe) {
            '1d' => now()->subDay(),
            '7d' => now()->subWeek(),
            '30d' => now()->subMonth(),
            default => now()->subWeek(),
        };
    }

    /**
     * Get user experiment variant
     */
    private function getUserExperimentVariant(User $user, string $experimentName, array $experiment): ?string
    {
        $userId = $user->id;
        $hash = crc32($experimentName . $userId) % 100;
        
        $cumulative = 0;
        foreach ($experiment['traffic_allocation'] as $variant => $allocation) {
            $cumulative += $allocation;
            if ($hash < $cumulative) {
                return $variant;
            }
        }
        
        return null;
    }

    /**
     * Apply experiment variant to config
     */
    private function applyExperimentVariant(array &$config, string $experimentName, array $variantConfig): void
    {
        // Apply variant-specific configuration changes
        if ($experimentName === 'native_frequency_test' && isset($variantConfig['frequency'])) {
            $config['placements']['native']['frequency'] = $variantConfig['frequency'];
        }
        
        if ($experimentName === 'interstitial_timing_test' && isset($variantConfig['minimum_interval'])) {
            $config['placements']['interstitial']['minimum_interval'] = $variantConfig['minimum_interval'];
        }
    }

    /**
     * Check if consent is required for region
     */
    private function isConsentRequired(string $region): bool
    {
        $regionalSettings = Config::get("ads.regions.{$region}") ?? Config::get('ads.regions.default');
        return $regionalSettings['consent_required'] ?? false;
    }

    /**
     * Get user consent data
     */
    private function getUserConsent(User $user): ?array
    {
        return Cache::remember(
            self::USER_CONSENT_CACHE_KEY . ":{$user->id}",
            3600,
            fn() => DB::table('user_ad_consents')->where('user_id', $user->id)->first()
        );
    }

    /**
     * Check if user has valid consent for region
     */
    private function hasValidConsent(?array $consent, string $region): bool
    {
        if (!$consent) {
            return false;
        }

        $regionalSettings = Config::get("ads.regions.{$region}");
        
        // Check GDPR consent for EU
        if ($region === 'EU' && !$consent['gdpr_consent']) {
            return false;
        }

        // Check CCPA consent for US
        if ($region === 'US' && $regionalSettings['ccpa_required'] && !$consent['ccpa_consent']) {
            return false;
        }

        return true;
    }
}