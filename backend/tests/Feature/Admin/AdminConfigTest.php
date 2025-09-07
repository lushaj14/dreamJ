<?php

namespace Tests\Feature\Admin;

use App\Domain\Auth\Models\User;
use App\Models\AdminConfig;
use App\Models\AdminRole;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminConfigTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create super admin role and user
        $superAdminRole = AdminRole::create([
            'name' => 'Super Administrator',
            'slug' => 'super_admin',
            'description' => 'Full system access',
            'permissions' => ['*'],
            'is_active' => true,
        ]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->adminRoles()->attach($superAdminRole->id, [
            'assigned_at' => now(),
            'assigned_by' => 1,
        ]);
    }

    public function test_admin_config_can_be_set_and_retrieved(): void
    {
        AdminConfig::set('test.setting', 'test_value', AdminConfig::TYPE_STRING, AdminConfig::GROUP_FEATURES);
        
        $this->assertEquals('test_value', AdminConfig::get('test.setting'));
        
        $this->assertDatabaseHas('admin_configs', [
            'key' => 'test.setting',
            'type' => AdminConfig::TYPE_STRING,
            'group' => AdminConfig::GROUP_FEATURES,
        ]);
    }

    public function test_admin_config_supports_different_types(): void
    {
        AdminConfig::set('test.boolean', true, AdminConfig::TYPE_BOOLEAN);
        AdminConfig::set('test.integer', 42, AdminConfig::TYPE_INTEGER);
        AdminConfig::set('test.array', ['a', 'b', 'c'], AdminConfig::TYPE_ARRAY);

        $this->assertTrue(AdminConfig::get('test.boolean'));
        $this->assertEquals(42, AdminConfig::get('test.integer'));
        $this->assertEquals(['a', 'b', 'c'], AdminConfig::get('test.array'));
    }

    public function test_admin_config_can_be_encrypted(): void
    {
        $config = AdminConfig::create([
            'key' => 'secret.api_key',
            'value' => 'sensitive_value',
            'type' => AdminConfig::TYPE_STRING,
            'group' => AdminConfig::GROUP_FEATURES,
            'is_encrypted' => true,
        ]);

        $config->setValue('encrypted_secret');
        $config->save();

        // Verify the value is encrypted in database
        $rawValue = \DB::table('admin_configs')->where('key', 'secret.api_key')->value('value');
        $this->assertNotEquals('encrypted_secret', $rawValue);

        // Verify we can retrieve the decrypted value
        $this->assertEquals('encrypted_secret', $config->getCastedValue());
    }

    public function test_ads_configuration_can_be_updated(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $adsConfig = [
            'placements' => [
                'banner_journal' => [
                    'enabled' => false,
                ],
                'native_community' => [
                    'frequency_value' => 10,
                ],
            ],
            'frequency_caps' => [
                'interstitial_daily_cap' => 3,
                'rewarded_daily_cap' => 5,
            ],
        ];

        $response = $this->putJson('/api/admin/ads', $adsConfig);
        
        $response->assertStatus(200);

        // Verify configs were saved
        $this->assertEquals(false, AdminConfig::get('ads.banner_journal_enabled'));
        $this->assertEquals(10, AdminConfig::get('ads.native_community_frequency'));
        $this->assertEquals(3, AdminConfig::get('ads.interstitial_daily_cap'));
        $this->assertEquals(5, AdminConfig::get('ads.rewarded_daily_cap'));

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->superAdmin->id,
            'action' => 'ads_config_updated',
            'severity' => 'medium',
        ]);
    }

    public function test_growth_configuration_can_be_updated(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $growthConfig = [
            'referral' => [
                'reward_days' => 14,
                'enabled' => true,
            ],
            'gamification' => [
                'enabled' => true,
                'streak_thresholds' => [
                    'weekly' => 7,
                    'monthly' => 30,
                ],
            ],
        ];

        $response = $this->putJson('/api/admin/growth', $growthConfig);
        
        $response->assertStatus(200);

        // Verify configs were saved
        $this->assertEquals(14, AdminConfig::get('growth.referral_reward_days'));
        $this->assertEquals(true, AdminConfig::get('growth.referral_enabled'));
        $this->assertEquals(true, AdminConfig::get('growth.gamification_enabled'));
        $this->assertEquals(7, AdminConfig::get('growth.streak_threshold_weekly'));
        $this->assertEquals(30, AdminConfig::get('growth.streak_threshold_monthly'));
    }

    public function test_public_config_endpoint_returns_correct_data(): void
    {
        // Set some test configurations
        AdminConfig::set('ads.banner_journal_enabled', true, AdminConfig::TYPE_BOOLEAN, AdminConfig::GROUP_ADS);
        AdminConfig::set('features.community_enabled', false, AdminConfig::TYPE_BOOLEAN, AdminConfig::GROUP_FEATURES);

        // Mark them as public
        AdminConfig::where('key', 'ads.banner_journal_enabled')->update(['is_public' => true]);
        AdminConfig::where('key', 'features.community_enabled')->update(['is_public' => true]);

        $response = $this->getJson('/api/config/public');
        
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'feature_flags',
                     'ads',
                 ]);

        $data = $response->json();
        $this->assertTrue($data['ads']['banner_journal_enabled']);
        $this->assertFalse($data['feature_flags']['community_enabled']);
    }

    public function test_system_status_endpoint_works(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->getJson('/api/admin/system/status');
        
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status' => [
                         'database',
                         'cache',
                         'queue',
                         'storage',
                         'maintenance_mode',
                     ],
                     'timestamp',
                 ]);
    }

    public function test_maintenance_mode_can_be_toggled(): void
    {
        Sanctum::actingAs($this->superAdmin);

        // Enable maintenance mode
        $response = $this->postJson('/api/admin/system/maintenance', [
            'enable' => true,
        ]);
        
        $response->assertStatus(200)
                 ->assertJson([
                     'maintenance_mode' => true,
                 ]);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->superAdmin->id,
            'action' => 'maintenance_enabled',
        ]);

        // Disable maintenance mode
        $response = $this->postJson('/api/admin/system/maintenance', [
            'enable' => false,
        ]);
        
        $response->assertStatus(200)
                 ->assertJson([
                     'maintenance_mode' => false,
                 ]);
    }

    public function test_cache_clearing_works(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->postJson('/api/admin/system/cache/clear', [
            'caches' => ['config', 'cache', 'admin_config'],
        ]);
        
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'cleared',
                     'message',
                 ]);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->superAdmin->id,
            'action' => 'caches_cleared',
        ]);
    }

    public function test_default_configs_can_be_seeded(): void
    {
        // Clear any existing configs
        AdminConfig::truncate();

        // Seed defaults
        AdminConfig::seedDefaults();

        // Verify key configs exist
        $this->assertNotNull(AdminConfig::get('ads.banner_journal_enabled'));
        $this->assertNotNull(AdminConfig::get('growth.referral_reward_days'));
        $this->assertNotNull(AdminConfig::get('features.community_enabled'));
        $this->assertNotNull(AdminConfig::get('moderation.auto_flag_threshold'));
    }

    public function test_config_groups_can_be_retrieved(): void
    {
        AdminConfig::set('ads.test1', 'value1', AdminConfig::TYPE_STRING, AdminConfig::GROUP_ADS);
        AdminConfig::set('ads.test2', 'value2', AdminConfig::TYPE_STRING, AdminConfig::GROUP_ADS);
        AdminConfig::set('growth.test1', 'value3', AdminConfig::TYPE_STRING, AdminConfig::GROUP_GROWTH);

        $adsConfig = AdminConfig::getGroup(AdminConfig::GROUP_ADS);
        $growthConfig = AdminConfig::getGroup(AdminConfig::GROUP_GROWTH);

        $this->assertCount(2, $adsConfig);
        $this->assertEquals('value1', $adsConfig['ads.test1']);
        $this->assertEquals('value2', $adsConfig['ads.test2']);
        
        $this->assertCount(1, $growthConfig);
        $this->assertEquals('value3', $growthConfig['growth.test1']);
    }

    public function test_config_caching_works(): void
    {
        // Set a config value
        AdminConfig::set('test.cached_value', 'original');
        
        // Get it (should be cached)
        $this->assertEquals('original', AdminConfig::get('test.cached_value'));
        
        // Update directly in database (bypass cache)
        \DB::table('admin_configs')
            ->where('key', 'test.cached_value')
            ->update(['value' => json_encode('updated')]);
        
        // Should still return cached value
        $this->assertEquals('original', AdminConfig::get('test.cached_value'));
        
        // Clear cache
        AdminConfig::clearCache();
        
        // Should now return updated value
        $this->assertEquals('updated', AdminConfig::get('test.cached_value'));
    }

    public function test_non_admin_cannot_access_config_endpoints(): void
    {
        $regularUser = User::factory()->create();
        Sanctum::actingAs($regularUser);

        $response = $this->getJson('/api/admin/system/status');
        $response->assertStatus(403);

        $response = $this->putJson('/api/admin/ads', []);
        $response->assertStatus(403);

        $response = $this->putJson('/api/admin/growth', []);
        $response->assertStatus(403);
    }
}