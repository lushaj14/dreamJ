<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request for admin panel access
     */
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Please log in to access the admin panel.');
        }

        $user = Auth::user();

        // Check if user has admin access
        if (!$user->isAdmin()) {
            return $this->unauthorized($request, 'Access denied: Admin privileges required.');
        }

        // Check specific permission if provided
        if ($permission && !$user->hasAdminPermission($permission)) {
            return $this->unauthorized($request, "Access denied: Permission '{$permission}' required.");
        }

        // Log admin access
        AuditLog::logAction(
            'admin_panel_access',
            null,
            [
                'route' => $request->route()?->getName(),
                'url' => $request->url(),
                'method' => $request->method(),
                'permission_checked' => $permission,
            ],
            AuditLog::SEVERITY_LOW,
            ['admin_access']
        );

        return $next($request);
    }

    /**
     * Handle unauthorized access
     */
    private function unauthorized(Request $request, string $message): Response
    {
        // Log unauthorized access attempt
        AuditLog::logAction(
            'admin_access_denied',
            null,
            [
                'route' => $request->route()?->getName(),
                'url' => $request->url(),
                'method' => $request->method(),
                'reason' => $message,
            ],
            AuditLog::SEVERITY_MEDIUM,
            ['security', 'admin_access']
        );

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => $message,
            ], 403);
        }

        return redirect()->back()->with('error', $message);
    }
}

class AdminPermissionMiddleware
{
    /**
     * Handle permission-based admin access
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!Auth::check() || !Auth::user()->hasAdminPermission($permission)) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => "Permission '{$permission}' required.",
            ], 403);
        }

        return $next($request);
    }
}

class AdminRoleMiddleware
{
    /**
     * Handle role-based admin access
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $user = Auth::user();

        foreach ($roles as $role) {
            if ($user->hasAdminRole($role)) {
                return $next($request);
            }
        }

        return response()->json([
            'error' => 'Forbidden',
            'message' => 'Required admin role: ' . implode(' or ', $roles),
        ], 403);
    }
}

class SuperAdminMiddleware
{
    /**
     * Handle super admin only access
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Super admin access required.',
            ], 403);
        }

        return $next($request);
    }
}