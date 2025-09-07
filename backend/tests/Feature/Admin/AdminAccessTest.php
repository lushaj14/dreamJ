<?php

namespace Tests\Feature\Admin;

use App\Domain\Auth\Models\User;
use App\Models\AdminRole;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create admin roles
        AdminRole::create([
            'name' => 'Super Administrator',
            'slug' => 'super_admin',
            'description' => 'Full system access',
            'permissions' => ['*'],
            'is_active' => true,
        ]);

        AdminRole::create([
            'name' => 'Community Moderator',
            'slug' => 'moderator',
            'description' => 'Community moderation only',
            'permissions' => ['community.moderate', 'community.view_reports'],
            'is_active' => true,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_admin_panel(): void
    {
        $response = $this->getJson('/api/admin/dashboard');
        $response->assertStatus(401);
    }

    public function test_non_admin_user_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/admin/dashboard');
        $response->assertStatus(403);
    }

    public function test_super_admin_can_access_all_endpoints(): void
    {
        $superAdmin = User::factory()->create();
        $superAdminRole = AdminRole::where('slug', 'super_admin')->first();
        $superAdmin->adminRoles()->attach($superAdminRole->id, [
            'assigned_at' => now(),
            'assigned_by' => 1,
        ]);

        Sanctum::actingAs($superAdmin);

        // Test dashboard access
        $response = $this->getJson('/api/admin/dashboard');
        $response->assertStatus(200);

        // Test user management
        $response = $this->getJson('/api/admin/users');
        $response->assertStatus(200);

        // Test moderation
        $response = $this->getJson('/api/admin/moderation/queue');
        $response->assertStatus(200);

        // Test ads config
        $response = $this->getJson('/api/admin/ads');
        $response->assertStatus(200);

        // Test analytics
        $response = $this->getJson('/api/admin/analytics/dashboard');
        $response->assertStatus(200);
    }

    public function test_moderator_has_limited_access(): void
    {
        $moderator = User::factory()->create();
        $moderatorRole = AdminRole::where('slug', 'moderator')->first();
        $moderator->adminRoles()->attach($moderatorRole->id, [
            'assigned_at' => now(),
            'assigned_by' => 1,
        ]);

        Sanctum::actingAs($moderator);

        // Should have access to moderation
        $response = $this->getJson('/api/admin/moderation/queue');
        $response->assertStatus(200);

        // Should NOT have access to user management
        $response = $this->getJson('/api/admin/users');
        $response->assertStatus(403);

        // Should NOT have access to ads config
        $response = $this->getJson('/api/admin/ads');
        $response->assertStatus(403);
    }

    public function test_admin_access_is_logged(): void
    {
        $superAdmin = User::factory()->create();
        $superAdminRole = AdminRole::where('slug', 'super_admin')->first();
        $superAdmin->adminRoles()->attach($superAdminRole->id, [
            'assigned_at' => now(),
            'assigned_by' => 1,
        ]);

        Sanctum::actingAs($superAdmin);

        $this->getJson('/api/admin/dashboard');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'admin_panel_access',
        ]);
    }

    public function test_failed_admin_access_is_logged(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/admin/dashboard');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'admin_access_denied',
            'severity' => 'medium',
        ]);
    }

    public function test_public_config_endpoint_is_accessible(): void
    {
        $response = $this->getJson('/api/config/public');
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'feature_flags',
                     'ads',
                 ]);
    }

    public function test_admin_role_permissions_are_enforced(): void
    {
        $user = User::factory()->create();
        $moderatorRole = AdminRole::where('slug', 'moderator')->first();
        $user->adminRoles()->attach($moderatorRole->id, [
            'assigned_at' => now(),
            'assigned_by' => 1,
        ]);

        $this->assertTrue($user->hasAdminPermission('community.moderate'));
        $this->assertFalse($user->hasAdminPermission('users.delete'));
    }

    public function test_super_admin_has_all_permissions(): void
    {
        $superAdmin = User::factory()->create();
        $superAdminRole = AdminRole::where('slug', 'super_admin')->first();
        $superAdmin->adminRoles()->attach($superAdminRole->id, [
            'assigned_at' => now(),
            'assigned_by' => 1,
        ]);

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertTrue($superAdmin->hasAdminPermission('users.delete'));
        $this->assertTrue($superAdmin->hasAdminPermission('system.maintenance'));
        $this->assertTrue($superAdmin->hasAdminPermission('compliance.delete_data'));
    }
}