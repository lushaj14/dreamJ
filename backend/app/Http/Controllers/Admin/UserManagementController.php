<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\Models\User;
use App\Http\Controllers\Controller;
use App\Models\AdminRole;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    /**
     * Get paginated list of users
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewUsers', AdminController::class);

        $query = User::with(['adminRoles', 'activeSubscription'])
                    ->withCount(['dreams', 'communityPosts'])
                    ->when($request->search, function ($q, $search) {
                        $q->where('name', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->when($request->subscription_status, function ($q, $status) {
                        $q->where('subscription_status', $status);
                    })
                    ->when($request->admin_only, function ($q) {
                        $q->admins();
                    })
                    ->when($request->banned, function ($q) {
                        if ($request->banned === 'true') {
                            $q->onlyTrashed();
                        }
                    });

        $users = $query->orderBy($request->sort ?? 'created_at', $request->direction ?? 'desc')
                      ->paginate($request->per_page ?? 25);

        return response()->json($users);
    }

    /**
     * Get specific user details
     */
    public function show(User $user): JsonResponse
    {
        $this->authorize('viewUsers', AdminController::class);

        $user->load([
            'adminRoles',
            'subscriptions' => fn($q) => $q->orderBy('created_at', 'desc')->limit(5),
            'dreams' => fn($q) => $q->orderBy('recorded_at', 'desc')->limit(5),
            'communityPosts' => fn($q) => $q->orderBy('created_at', 'desc')->limit(5),
            'auditLogs' => fn($q) => $q->orderBy('created_at', 'desc')->limit(10),
        ]);

        $stats = [
            'dreams_count' => $user->dreams()->count(),
            'posts_count' => $user->communityPosts()->count(),
            'premium_since' => $user->subscriptions()->where('status', 'active')->first()?->created_at,
            'last_login' => $user->last_active_at,
            'total_spent' => $user->subscriptions()->sum('amount'),
        ];

        return response()->json([
            'user' => $user,
            'stats' => $stats,
        ]);
    }

    /**
     * Create new user
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('createUsers', AdminController::class);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'timezone' => 'nullable|string',
            'locale' => 'nullable|string|in:tr,en',
            'admin_roles' => 'nullable|array',
            'admin_roles.*' => 'exists:admin_roles,slug',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'timezone' => $request->timezone ?? 'Europe/Istanbul',
                'locale' => $request->locale ?? 'tr',
                'email_verified_at' => now(),
            ]);

            // Assign admin roles if provided
            if ($request->admin_roles) {
                foreach ($request->admin_roles as $roleSlug) {
                    $user->assignAdminRole($roleSlug);
                }
            }

            AuditLog::logUserAction('user_created', $user, [
                'admin_roles' => $request->admin_roles ?? [],
            ]);

            DB::commit();

            return response()->json([
                'user' => $user->load('adminRoles'),
                'message' => 'User created successfully',
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to create user'], 500);
        }
    }

    /**
     * Update user
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorize('updateUsers', AdminController::class);

        $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'timezone' => 'nullable|string',
            'locale' => 'nullable|string|in:tr,en',
            'subscription_status' => 'nullable|in:free,premium',
            'admin_roles' => 'nullable|array',
            'admin_roles.*' => 'exists:admin_roles,slug',
        ]);

        DB::beginTransaction();
        try {
            $updateData = $request->only(['name', 'email', 'timezone', 'locale', 'subscription_status']);
            
            if ($request->password) {
                $updateData['password'] = Hash::make($request->password);
            }

            $user->update($updateData);

            // Update admin roles if provided
            if ($request->has('admin_roles')) {
                $currentRoles = $user->adminRoles->pluck('slug')->toArray();
                $newRoles = $request->admin_roles ?? [];

                // Remove roles
                foreach (array_diff($currentRoles, $newRoles) as $roleToRemove) {
                    $user->removeAdminRole($roleToRemove);
                }

                // Add new roles
                foreach (array_diff($newRoles, $currentRoles) as $roleToAdd) {
                    $user->assignAdminRole($roleToAdd);
                }
            }

            AuditLog::logUserAction('user_updated', $user, [
                'updated_fields' => array_keys($updateData),
                'admin_roles_changed' => $request->has('admin_roles'),
            ]);

            DB::commit();

            return response()->json([
                'user' => $user->fresh('adminRoles'),
                'message' => 'User updated successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update user'], 500);
        }
    }

    /**
     * Ban/suspend user
     */
    public function ban(Request $request, User $user): JsonResponse
    {
        $this->authorize('banUsers', AdminController::class);

        $request->validate([
            'reason' => 'required|string|max:500',
            'duration_days' => 'nullable|integer|min:1',
            'ban_from_community' => 'boolean',
        ]);

        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            return response()->json(['error' => 'Cannot ban super admin'], 403);
        }

        $banUntil = $request->duration_days 
            ? now()->addDays($request->duration_days) 
            : null;

        $user->update([
            'banned_at' => now(),
            'ban_reason' => $request->reason,
            'ban_until' => $banUntil,
            'banned_by' => auth()->id(),
        ]);

        if ($request->ban_from_community) {
            // Add community ban logic here
            $user->update(['community_banned_at' => now()]);
        }

        AuditLog::logUserAction('user_banned', $user, [
            'reason' => $request->reason,
            'duration_days' => $request->duration_days,
            'ban_from_community' => $request->ban_from_community,
        ]);

        return response()->json([
            'message' => 'User banned successfully',
            'ban_until' => $banUntil,
        ]);
    }

    /**
     * Unban user
     */
    public function unban(User $user): JsonResponse
    {
        $this->authorize('banUsers', AdminController::class);

        $user->update([
            'banned_at' => null,
            'ban_reason' => null,
            'ban_until' => null,
            'banned_by' => null,
            'community_banned_at' => null,
        ]);

        AuditLog::logUserAction('user_unbanned', $user);

        return response()->json(['message' => 'User unbanned successfully']);
    }

    /**
     * Delete user (soft delete)
     */
    public function destroy(User $user): JsonResponse
    {
        $this->authorize('deleteUsers', AdminController::class);

        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            return response()->json(['error' => 'Cannot delete super admin'], 403);
        }

        $user->delete();

        AuditLog::logUserAction('user_deleted', $user);

        return response()->json(['message' => 'User deleted successfully']);
    }

    /**
     * Restore deleted user
     */
    public function restore(int $userId): JsonResponse
    {
        $this->authorize('createUsers', AdminController::class);

        $user = User::onlyTrashed()->findOrFail($userId);
        $user->restore();

        AuditLog::logUserAction('user_restored', $user);

        return response()->json(['message' => 'User restored successfully']);
    }

    /**
     * Export user data (GDPR compliance)
     */
    public function exportData(User $user): JsonResponse
    {
        $this->authorize('exportUserData', AdminController::class);

        $userData = [
            'user' => $user->toArray(),
            'dreams' => $user->dreams()->with('analysis')->get()->toArray(),
            'community_posts' => $user->communityPosts()->get()->toArray(),
            'subscriptions' => $user->subscriptions()->get()->toArray(),
            'insights' => $user->insights()->get()->toArray(),
        ];

        // Remove sensitive data
        unset($userData['user']['password']);

        AuditLog::logComplianceAction('user_data_exported', $user);

        return response()->json($userData);
    }

    /**
     * Delete user data permanently (GDPR compliance)
     */
    public function purgeData(Request $request, User $user): JsonResponse
    {
        $this->authorize('deleteUserData', AdminController::class);

        $request->validate([
            'confirm_email' => 'required|string',
            'reason' => 'required|string|max:500',
        ]);

        if ($request->confirm_email !== $user->email) {
            return response()->json(['error' => 'Email confirmation does not match'], 400);
        }

        DB::beginTransaction();
        try {
            // Delete related data
            $user->dreams()->delete();
            $user->communityPosts()->delete();
            $user->subscriptions()->delete();
            $user->insights()->delete();
            $user->adminRoles()->detach();

            // Anonymize audit logs
            AuditLog::where('user_id', $user->id)->update([
                'user_id' => null,
                'context->user_email' => '[DELETED]',
                'context->user_name' => '[DELETED]',
            ]);

            // Force delete user
            $user->forceDelete();

            AuditLog::logComplianceAction('user_data_purged', null, [
                'deleted_user_email' => $request->confirm_email,
                'reason' => $request->reason,
            ]);

            DB::commit();

            return response()->json(['message' => 'User data purged permanently']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to purge user data'], 500);
        }
    }

    /**
     * Get available admin roles
     */
    public function adminRoles(): JsonResponse
    {
        $this->authorize('viewRoles', AdminController::class);

        $roles = AdminRole::active()->get(['id', 'name', 'slug', 'description']);

        return response()->json($roles);
    }

    /**
     * Get user statistics
     */
    public function statistics(): JsonResponse
    {
        $this->authorize('viewAnalytics', AdminController::class);

        $stats = [
            'total_users' => User::count(),
            'active_users' => User::active()->count(),
            'premium_users' => User::premium()->count(),
            'admin_users' => User::admins()->count(),
            'banned_users' => User::onlyTrashed()->count(),
            'new_users_today' => User::whereDate('created_at', today())->count(),
            'new_users_week' => User::where('created_at', '>=', now()->subWeek())->count(),
            'new_users_month' => User::where('created_at', '>=', now()->subMonth())->count(),
        ];

        return response()->json($stats);
    }
}