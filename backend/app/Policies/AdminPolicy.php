<?php

namespace App\Policies;

use App\Domain\Auth\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdminPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if user can access admin panel
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * User Management Permissions
     */
    public function viewUsers(User $user): bool
    {
        return $user->hasAdminPermission('users.view');
    }

    public function createUsers(User $user): bool
    {
        return $user->hasAdminPermission('users.create');
    }

    public function updateUsers(User $user): bool
    {
        return $user->hasAdminPermission('users.edit');
    }

    public function deleteUsers(User $user): bool
    {
        return $user->hasAdminPermission('users.delete');
    }

    public function banUsers(User $user): bool
    {
        return $user->hasAdminPermission('users.ban');
    }

    public function impersonateUsers(User $user): bool
    {
        return $user->hasAdminPermission('users.impersonate');
    }

    /**
     * Role Management Permissions
     */
    public function viewRoles(User $user): bool
    {
        return $user->hasAdminPermission('roles.view');
    }

    public function createRoles(User $user): bool
    {
        return $user->hasAdminPermission('roles.create');
    }

    public function updateRoles(User $user): bool
    {
        return $user->hasAdminPermission('roles.edit');
    }

    public function deleteRoles(User $user): bool
    {
        return $user->hasAdminPermission('roles.delete');
    }

    public function assignRoles(User $user): bool
    {
        return $user->hasAdminPermission('roles.assign');
    }

    /**
     * Community Moderation Permissions
     */
    public function moderateCommunity(User $user): bool
    {
        return $user->hasAdminPermission('community.moderate');
    }

    public function viewReports(User $user): bool
    {
        return $user->hasAdminPermission('community.view_reports');
    }

    public function banFromCommunity(User $user): bool
    {
        return $user->hasAdminPermission('community.ban_users');
    }

    public function deletePosts(User $user): bool
    {
        return $user->hasAdminPermission('community.delete_posts');
    }

    /**
     * Ads Management Permissions
     */
    public function configureAds(User $user): bool
    {
        return $user->hasAdminPermission('ads.configure');
    }

    public function viewAdAnalytics(User $user): bool
    {
        return $user->hasAdminPermission('ads.view_analytics');
    }

    public function manageAdProviders(User $user): bool
    {
        return $user->hasAdminPermission('ads.manage_providers');
    }

    /**
     * Growth & Analytics Permissions
     */
    public function configureGrowth(User $user): bool
    {
        return $user->hasAdminPermission('growth.configure');
    }

    public function viewAnalytics(User $user): bool
    {
        return $user->hasAdminPermission('analytics.view');
    }

    public function exportAnalytics(User $user): bool
    {
        return $user->hasAdminPermission('analytics.export');
    }

    /**
     * System Management Permissions
     */
    public function manageSettings(User $user): bool
    {
        return $user->hasAdminPermission('system.settings');
    }

    public function toggleMaintenance(User $user): bool
    {
        return $user->hasAdminPermission('system.maintenance');
    }

    public function manageFeatureFlags(User $user): bool
    {
        return $user->hasAdminPermission('system.feature_flags');
    }

    /**
     * Audit & Compliance Permissions
     */
    public function viewAuditLogs(User $user): bool
    {
        return $user->hasAdminPermission('audit.view');
    }

    public function exportAuditLogs(User $user): bool
    {
        return $user->hasAdminPermission('audit.export');
    }

    public function exportUserData(User $user): bool
    {
        return $user->hasAdminPermission('compliance.export_data');
    }

    public function deleteUserData(User $user): bool
    {
        return $user->hasAdminPermission('compliance.delete_data');
    }

    /**
     * Super admin bypass
     */
    public function before(User $user, string $ability): bool|null
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }
}