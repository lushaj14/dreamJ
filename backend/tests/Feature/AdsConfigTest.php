<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AdsConfigTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private AdsService $adsService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->adsService = app(AdsService::class);
        
        // Set up test configuration
        Config::set('ads.enabled', true);
        Config::set('ads.test_mode', true);
    }

    public function test_get_ads_config_for_free_user(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/ads/config');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'enabled',
                'version',
                'testMode',
                'providers',
                'placements' => [
                    'banner',
                    'native',
                    'interstitial',
                    'rewarded',
                ],
                'frequency',
                'houseAds',
                'consent',
            ])
            ->assertJson([
                'enabled' => true,
                'testMode' => true,
            ]);
    }

    public function test_premium_user_gets_disabled_ads_config(): void
    {
        // Mock premium user
        $this->user->subscription_status = 'active';
        $this->user->save();

        $response = $this->actingAs($this->user)
            ->getJson('/api/ads/config');

        $response->assertStatus(200)
            ->assertJson([
                'enabled' => false,
                'reason' => 'Premium user - ads disabled',
            ]);
    }

    public function test_get_config_with_regional_headers(): void
    {
        $response = $this->actingAs($this->user)
            ->withHeaders([
                'X-User-Region' => 'EU',
                'X-Device-Type' => 'mobile',
                'X-App-Version' => '1.2.0',
            ])
            ->getJson('/api/ads/config');

        $response->assertStatus(200);
        
        // EU region should have reduced frequency
        $config = $response->json();
        $this->assertLessThanOrEqual(21, $config['frequency']['dailyCap']); // Reduced from 30
    }

    public function test_log_ad_events_successfully(): void
    {
        $events = [
            [
                'type' => 'impression',
                'adType' => 'banner',
                'placement' => 'banner_journal_list',
                'provider' => 'admob',
                'timestamp' => time(),
                'sessionId' => 'test_session_123',
                'metadata' => [
                    'adSize' => 'banner',
                    'position' => 'bottom',
                ],
            ],
            [
                'type' => 'click',
                'adType' => 'banner',
                'placement' => 'banner_journal_list',
                'provider' => 'admob',
                'timestamp' => time(),
                'sessionId' => 'test_session_123',
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/ads/event', ['events' => $events]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'events_processed' => 2,
            ]);
    }

    public function test_log_ad_events_validation_fails_for_invalid_data(): void
    {
        $invalidEvents = [
            [
                'type' => 'invalid_type',
                'adType' => 'banner',
                'placement' => 'banner_journal_list',
                'timestamp' => time(),
                'sessionId' => 'test_session_123',
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/ads/event', ['events' => $invalidEvents]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['events.0.type']);
    }

    public function test_log_ad_events_validation_fails_for_old_timestamps(): void
    {
        $oldEvents = [
            [
                'type' => 'impression',
                'adType' => 'banner',
                'placement' => 'banner_journal_list',
                'timestamp' => time() - 7200, // 2 hours ago
                'sessionId' => 'test_session_123',
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/ads/event', ['events' => $oldEvents]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['events.0.timestamp']);
    }

    public function test_log_ad_events_validation_requires_error_message_for_error_events(): void
    {
        $errorEvents = [
            [
                'type' => 'error',
                'adType' => 'banner',
                'placement' => 'banner_journal_list',
                'timestamp' => time(),
                'sessionId' => 'test_session_123',
                'metadata' => [
                    // Missing errorMessage
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/ads/event', ['events' => $errorEvents]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['events.0.metadata.errorMessage']);
    }

    public function test_get_user_analytics(): void
    {
        // Create some test ad events
        $this->createTestAdEvents();

        $response = $this->actingAs($this->user)
            ->getJson('/api/ads/analytics?timeframe=7d');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user_id',
                'timeframe',
                'analytics' => [
                    'total_impressions',
                    'total_clicks',
                    'total_rewards',
                    'total_revenue',
                    'ctr',
                    'average_ecpm',
                    'events_by_type',
                    'events_by_placement',
                    'events_by_provider',
                ],
            ]);
    }

    public function test_get_analytics_requires_authentication(): void
    {
        $response = $this->getJson('/api/ads/analytics');

        $response->assertStatus(401);
    }

    public function test_update_consent_preferences(): void
    {
        $consentData = [
            'gdpr_consent' => true,
            'ccpa_consent' => false,
            'att_status' => 'authorized',
            'consent_string' => 'test_consent_string',
            'version' => '1.0.0',
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/ads/consent', $consentData);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        // Verify consent was stored
        $this->assertDatabaseHas('user_ad_consents', [
            'user_id' => $this->user->id,
            'gdpr_consent' => true,
            'ccpa_consent' => false,
            'att_status' => 'authorized',
        ]);
    }

    public function test_update_consent_validates_input(): void
    {
        $invalidConsentData = [
            'gdpr_consent' => 'not_boolean',
            'version' => '', // Required field
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/ads/consent', $invalidConsentData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['gdpr_consent', 'version']);
    }

    public function test_get_house_ads_campaigns(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/ads/house-ads');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'campaigns' => [
                    '*' => [
                        'id',
                        'type',
                        'title',
                        'description',
                        'ctaText',
                        'targetAction',
                        'enabled',
                        'priority',
                    ],
                ],
            ]);
    }

    public function test_ads_config_uses_test_unit_ids_in_test_mode(): void
    {
        Config::set('ads.test_mode', true);

        $response = $this->actingAs($this->user)
            ->getJson('/api/ads/config');

        $response->assertStatus(200);

        $config = $response->json();
        $admobProvider = collect($config['providers'])->firstWhere('name', 'admob');
        
        $this->assertStringContains('ca-app-pub-3940256099942544', $admobProvider['unitIds']['banner']);
    }

    public function test_ads_disabled_globally(): void
    {
        Config::set('ads.enabled', false);

        $response = $this->actingAs($this->user)
            ->getJson('/api/ads/config');

        $response->assertStatus(200)
            ->assertJson([
                'enabled' => false,
                'reason' => 'Ads disabled for this user/region',
            ]);
    }

    public function test_handles_service_errors_gracefully(): void
    {
        // Mock the service to throw an exception
        $this->mock(AdsService::class, function ($mock) {
            $mock->shouldReceive('getConfigForUser')
                ->andThrow(new \Exception('Service error'));
        });

        $response = $this->actingAs($this->user)
            ->getJson('/api/ads/config');

        $response->assertStatus(500)
            ->assertJson([
                'enabled' => false,
                'reason' => 'Configuration error',
            ]);
    }

    private function createTestAdEvents(): void
    {
        // Create test events in the database
        \DB::table('ad_events')->insert([
            [
                'user_id' => $this->user->id,
                'type' => 'impression',
                'ad_type' => 'banner',
                'placement' => 'banner_journal_list',
                'provider' => 'admob',
                'timestamp' => time(),
                'session_id' => 'test_session',
                'metadata' => json_encode(['test' => 'data']),
                'created_at' => now(),
                'processed_at' => now(),
            ],
            [
                'user_id' => $this->user->id,
                'type' => 'click',
                'ad_type' => 'banner',
                'placement' => 'banner_journal_list',
                'provider' => 'admob',
                'timestamp' => time(),
                'session_id' => 'test_session',
                'metadata' => json_encode(['test' => 'data']),
                'created_at' => now(),
                'processed_at' => now(),
            ],
        ]);
    }
}