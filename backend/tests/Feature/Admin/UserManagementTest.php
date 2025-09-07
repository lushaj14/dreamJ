<?php

namespace Tests\Feature\Admin;

use App\Domain\Auth\Models\User;
use App\Models\AdminRole;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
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

    public function test_super_admin_can_list_users(): void
    {
        Sanctum::actingAs($this->superAdmin);

        // Create some test users
        User::factory()->count(5)->create();

        $response = $this->getJson('/api/admin/users');
        
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id',
                             'name',
                             'email',
                             'created_at',
                             'admin_roles',
                         ]
                     ],
                     'links',
                     'meta',
                 ]);
    }

    public function test_super_admin_can_create_user(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $userData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'SecurePass123!',
            'timezone' => 'Europe/Istanbul',
            'locale' => 'tr',
        ];

        $response = $this->postJson('/api/admin/users', $userData);
        
        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'user' => [
                         'id',
                         'name',
                         'email',
                         'admin_roles',
                     ],
                     'message',
                 ]);

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->superAdmin->id,
            'action' => 'user_created',
            'resource_type' => User::class,
        ]);
    }

    public function test_super_admin_can_update_user(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $user = User::factory()->create();
        $updateData = [
            'name' => 'Updated Name',
            'subscription_status' => 'premium',
        ];

        $response = $this->putJson("/api/admin/users/{$user->id}", $updateData);
        
        $response->assertStatus(200)
                 ->assertJson([
                     'user' => [
                         'name' => 'Updated Name',
                         'subscription_status' => 'premium',
                     ],
                 ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'subscription_status' => 'premium',
        ]);
    }

    public function test_super_admin_can_ban_user(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $user = User::factory()->create();
        $banData = [
            'reason' => 'Violating community guidelines',
            'duration_days' => 30,
            'ban_from_community' => true,
        ];

        $response = $this->postJson("/api/admin/users/{$user->id}/ban", $banData);
        
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'message',
                     'ban_until',
                 ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'ban_reason' => 'Violating community guidelines',
            'banned_by' => $this->superAdmin->id,
        ]);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->superAdmin->id,
            'action' => 'user_banned',
            'resource_id' => $user->id,
        ]);
    }

    public function test_super_admin_can_unban_user(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $user = User::factory()->create([
            'banned_at' => now(),
            'ban_reason' => 'Test ban',
            'banned_by' => $this->superAdmin->id,
        ]);

        $response = $this->postJson("/api/admin/users/{$user->id}/unban");
        
        $response->assertStatus(200);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'banned_at' => null,
            'ban_reason' => null,
            'banned_by' => null,
        ]);
    }

    public function test_super_admin_can_export_user_data(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $user = User::factory()->create();

        $response = $this->getJson("/api/admin/users/{$user->id}/export-data");
        
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'user',
                     'dreams',
                     'community_posts',
                     'subscriptions',
                     'insights',
                 ]);

        // Verify audit log for compliance action
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->superAdmin->id,
            'action' => 'user_data_exported',
            'resource_id' => $user->id,
            'severity' => 'critical',
        ]);
    }

    public function test_super_admin_can_purge_user_data(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $user = User::factory()->create();
        $purgeData = [
            'confirm_email' => $user->email,
            'reason' => 'GDPR data deletion request',
        ];

        $response = $this->postJson("/api/admin/users/{$user->id}/purge-data", $purgeData);
        
        $response->assertStatus(200);

        // User should be force deleted
        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);

        // Audit logs should be anonymized
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_data_purged',
            'severity' => 'critical',
        ]);
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $regularUser = User::factory()->create();
        Sanctum::actingAs($regularUser);

        $response = $this->getJson('/api/admin/users');
        $response->assertStatus(403);

        $response = $this->postJson('/api/admin/users', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);
        $response->assertStatus(403);
    }

    public function test_moderator_cannot_manage_users(): void
    {
        $moderatorRole = AdminRole::create([
            'name' => 'Moderator',
            'slug' => 'moderator',
            'description' => 'Community moderation only',
            'permissions' => ['community.moderate'],
            'is_active' => true,
        ]);

        $moderator = User::factory()->create();
        $moderator->adminRoles()->attach($moderatorRole->id, [
            'assigned_at' => now(),
            'assigned_by' => 1,
        ]);

        Sanctum::actingAs($moderator);

        $response = $this->getJson('/api/admin/users');
        $response->assertStatus(403);

        $response = $this->postJson('/api/admin/users', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);
        $response->assertStatus(403);
    }

    public function test_cannot_ban_super_admin(): void
    {
        $superAdmin2 = User::factory()->create();
        $superAdminRole = AdminRole::where('slug', 'super_admin')->first();
        $superAdmin2->adminRoles()->attach($superAdminRole->id, [
            'assigned_at' => now(),
            'assigned_by' => 1,
        ]);

        // Regular admin trying to ban super admin
        $adminRole = AdminRole::create([
            'name' => 'Admin',
            'slug' => 'admin',
            'permissions' => ['users.ban'],
            'is_active' => true,
        ]);

        $admin = User::factory()->create();
        $admin->adminRoles()->attach($adminRole->id, [
            'assigned_at' => now(),
            'assigned_by' => 1,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson("/api/admin/users/{$superAdmin2->id}/ban", [
            'reason' => 'Test',
        ]);

        $response->assertStatus(403);
    }

    public function test_user_statistics_endpoint(): void
    {
        Sanctum::actingAs($this->superAdmin);

        // Create test data
        User::factory()->count(5)->create();
        User::factory()->count(2)->create(['subscription_status' => 'premium']);

        $response = $this->getJson('/api/admin/users/statistics');
        
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'total_users',
                     'active_users',
                     'premium_users',
                     'admin_users',
                     'banned_users',
                     'new_users_today',
                     'new_users_week',
                     'new_users_month',
                 ]);
    }
}