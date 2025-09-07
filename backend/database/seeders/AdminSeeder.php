<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\User;
use App\Models\AdminConfig;
use App\Models\AdminRole;
use App\Models\AuditLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Run the admin system seeder
     */
    public function run(): void
    {
        $this->createAdminRoles();
        $this->createSuperAdmin();
        $this->seedAdminConfigs();
        $this->createSampleModerators();
    }

    /**
     * Create admin roles with permissions
     */
    private function createAdminRoles(): void
    {
        $roles = config('admin.roles');

        foreach ($roles as $slug => $roleData) {
            AdminRole::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                    'permissions' => $roleData['permissions'],
                    'is_active' => true,
                ]
            );
        }

        $this->command->info('Admin roles created successfully');
    }

    /**
     * Create super admin user
     */
    private function createSuperAdmin(): void
    {
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@dreamjournal.com'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('SecurePassword123!'),
                'email_verified_at' => now(),
                'timezone' => 'Europe/Istanbul',
                'locale' => 'tr',
            ]
        );

        // Assign super admin role
        $superAdminRole = AdminRole::where('slug', 'super_admin')->first();
        if ($superAdminRole && !$superAdmin->hasAdminRole('super_admin')) {
            $superAdmin->adminRoles()->attach($superAdminRole->id, [
                'assigned_at' => now(),
                'assigned_by' => 1, // Self-assigned
            ]);
        }

        $this->command->info('Super admin user created: admin@dreamjournal.com');
    }

    /**
     * Seed admin configurations
     */
    private function seedAdminConfigs(): void
    {
        AdminConfig::seedDefaults();
        $this->command->info('Admin configurations seeded successfully');
    }

    /**
     * Create sample moderators for testing
     */
    private function createSampleModerators(): void
    {
        // Create content moderator
        $moderator = User::firstOrCreate(
            ['email' => 'moderator@dreamjournal.com'],
            [
                'name' => 'Content Moderator',
                'password' => Hash::make('ModeratorPass123!'),
                'email_verified_at' => now(),
                'timezone' => 'Europe/Istanbul',
                'locale' => 'tr',
            ]
        );

        $moderatorRole = AdminRole::where('slug', 'moderator')->first();
        if ($moderatorRole && !$moderator->hasAdminRole('moderator')) {
            $moderator->adminRoles()->attach($moderatorRole->id, [
                'assigned_at' => now(),
                'assigned_by' => 1,
            ]);
        }

        // Create data analyst
        $analyst = User::firstOrCreate(
            ['email' => 'analyst@dreamjournal.com'],
            [
                'name' => 'Data Analyst',
                'password' => Hash::make('AnalystPass123!'),
                'email_verified_at' => now(),
                'timezone' => 'Europe/Istanbul',
                'locale' => 'tr',
            ]
        );

        $analystRole = AdminRole::where('slug', 'analyst')->first();
        if ($analystRole && !$analyst->hasAdminRole('analyst')) {
            $analyst->adminRoles()->attach($analystRole->id, [
                'assigned_at' => now(),
                'assigned_by' => 1,
            ]);
        }

        $this->command->info('Sample admin users created successfully');
    }
}