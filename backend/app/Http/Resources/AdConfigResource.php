<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdConfigResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'enabled' => $this->resource['enabled'],
            'version' => $this->resource['version'],
            'testMode' => $this->resource['test_mode'],
            
            'providers' => $this->transformProviders($this->resource['providers']),
            
            'placements' => [
                'banner' => $this->transformBannerConfig($this->resource['placements']['banner']),
                'native' => $this->transformNativeConfig($this->resource['placements']['native']),
                'interstitial' => $this->transformInterstitialConfig($this->resource['placements']['interstitial']),
                'rewarded' => $this->transformRewardedConfig($this->resource['placements']['rewarded']),
            ],
            
            'frequency' => [
                'sessionCap' => $this->resource['frequency']['session_cap'],
                'dailyCap' => $this->resource['frequency']['daily_cap'],
                'minimumInterval' => $this->resource['frequency']['minimum_interval'],
                'burnoutPreventionEnabled' => $this->resource['frequency']['burnout_prevention_enabled'],
                'burnoutThreshold' => $this->resource['frequency']['burnout_threshold'],
                'burnoutCooldown' => $this->resource['frequency']['burnout_cooldown'],
            ],
            
            'houseAds' => [
                'enabled' => $this->resource['house_ads']['enabled'],
                'frequency' => $this->resource['house_ads']['frequency'],
                'campaigns' => $this->transformHouseAdCampaigns($this->resource['house_ads']['campaigns']),
            ],
            
            'consent' => [
                'required' => $this->resource['consent']['required'],
                'gdprRequired' => $this->resource['consent']['gdpr_required'],
                'ccpaRequired' => $this->resource['consent']['ccpa_required'],
                'attRequired' => $this->resource['consent']['att_required'],
                'cmpEnabled' => $this->resource['consent']['cmp_enabled'],
                'privacyPolicyUrl' => $this->resource['consent']['privacy_policy_url'],
                'termsOfServiceUrl' => $this->resource['consent']['terms_of_service_url'],
            ],
            
            'updatedAt' => now()->toISOString(),
            'cacheExpiry' => now()->addMinutes(5)->toISOString(),
        ];
    }

    /**
     * Transform providers configuration
     */
    private function transformProviders(array $providers): array
    {
        $transformed = [];
        
        foreach ($providers as $provider) {
            if (!$provider['enabled']) {
                continue;
            }

            $unitIds = $this->resource['test_mode'] 
                ? ($provider['test_unit_ids'] ?? $provider['unit_ids'])
                : $provider['unit_ids'];

            $transformed[] = [
                'name' => $provider['name'],
                'enabled' => $provider['enabled'],
                'priority' => $provider['priority'],
                'appId' => $provider['app_id'],
                'unitIds' => [
                    'banner' => $unitIds['banner'] ?? null,
                    'native' => $unitIds['native'] ?? null,
                    'interstitial' => $unitIds['interstitial'] ?? null,
                    'rewarded' => $unitIds['rewarded'] ?? null,
                ],
                'config' => $provider['config'] ?? [],
            ];
        }

        // Sort by priority
        usort($transformed, fn($a, $b) => $a['priority'] <=> $b['priority']);

        return $transformed;
    }

    /**
     * Transform banner configuration
     */
    private function transformBannerConfig(array $config): array
    {
        return [
            'enabled' => $config['enabled'],
            'positions' => $config['positions'],
            'refreshInterval' => $config['refresh_interval'],
            'minECPM' => $config['min_ecpm'],
            'testUnitId' => $this->getTestUnitId('banner'),
        ];
    }

    /**
     * Transform native configuration
     */
    private function transformNativeConfig(array $config): array
    {
        return [
            'enabled' => $config['enabled'],
            'frequency' => $config['frequency'],
            'maxPerSession' => $config['max_per_session'],
            'minECPM' => $config['min_ecpm'],
            'testUnitId' => $this->getTestUnitId('native'),
        ];
    }

    /**
     * Transform interstitial configuration
     */
    private function transformInterstitialConfig(array $config): array
    {
        return [
            'enabled' => $config['enabled'],
            'frequency' => $config['frequency'],
            'maxPerDay' => $config['max_per_day'],
            'minimumInterval' => $config['minimum_interval'],
            'minECPM' => $config['min_ecpm'],
            'triggers' => $config['triggers'],
            'testUnitId' => $this->getTestUnitId('interstitial'),
        ];
    }

    /**
     * Transform rewarded configuration
     */
    private function transformRewardedConfig(array $config): array
    {
        return [
            'enabled' => $config['enabled'],
            'maxPerDay' => $config['max_per_day'],
            'minECPM' => $config['min_ecpm'],
            'rewards' => array_map(function ($reward) {
                return [
                    'type' => $reward['type'],
                    'description' => $reward['description'],
                    'value' => $reward['value'],
                    'duration' => $reward['duration'] ?? null,
                ];
            }, $config['rewards']),
            'testUnitId' => $this->getTestUnitId('rewarded'),
        ];
    }

    /**
     * Transform house ad campaigns
     */
    private function transformHouseAdCampaigns(array $campaigns): array
    {
        return array_map(function ($campaign) {
            return [
                'id' => $campaign['id'],
                'type' => $campaign['type'],
                'title' => $campaign['title'],
                'description' => $campaign['description'],
                'imageUrl' => $campaign['image_url'],
                'ctaText' => $campaign['cta_text'],
                'targetAction' => $campaign['target_action'],
                'enabled' => $campaign['enabled'],
                'priority' => $campaign['priority'],
            ];
        }, array_filter($campaigns, fn($c) => $c['enabled']));
    }

    /**
     * Get test unit ID for ad type
     */
    private function getTestUnitId(string $adType): ?string
    {
        if (!$this->resource['test_mode']) {
            return null;
        }

        $admobProvider = collect($this->resource['providers'])
            ->firstWhere('name', 'admob');

        return $admobProvider['test_unit_ids'][$adType] ?? null;
    }
}