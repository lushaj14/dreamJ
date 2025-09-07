<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminConfig;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    /**
     * Get admin dashboard overview
     */
    public function dashboard(): JsonResponse
    {
        $this->authorize('viewAny', AdminController::class);

        $overview = $this->getDashboardStats();

        return response()->json([
            'overview' => $overview,
            'user' => auth()->user()->load('adminRoles'),
            'permissions' => $this->getUserPermissions(),
        ]);
    }

    /**
     * Get system status and health checks
     */
    public function systemStatus(): JsonResponse
    {
        $this->authorize('manageSettings', AdminController::class);

        $status = [
            'database' => $this->checkDatabaseHealth(),
            'cache' => $this->checkCacheHealth(),
            'queue' => $this->checkQueueHealth(),
            'storage' => $this->checkStorageHealth(),
            'maintenance_mode' => app()->isDownForMaintenance(),
            'last_migration' => $this->getLastMigration(),
        ];

        return response()->json([
            'status' => $status,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get public configuration for mobile/web clients
     */
    public function publicConfig(): JsonResponse
    {
        $config = AdminConfig::getPublicConfigs();

        // Add feature flags
        $config['feature_flags'] = [
            'community_enabled' => AdminConfig::get('features.community_enabled', true),
            'ads_enabled' => AdminConfig::get('ads.banner_journal_enabled', true),
            'ai_analysis_enabled' => AdminConfig::get('features.ai_analysis_enabled', true),
            'premium_features_enabled' => AdminConfig::get('features.premium_features_enabled', true),
        ];

        // Add ads configuration
        $config['ads'] = [
            'banner_journal_enabled' => AdminConfig::get('ads.banner_journal_enabled', true),
            'banner_community_enabled' => AdminConfig::get('ads.banner_community_enabled', true),
            'native_community_frequency' => AdminConfig::get('ads.native_community_frequency', 8),
            'interstitial_daily_cap' => AdminConfig::get('ads.interstitial_daily_cap', 2),
            'rewarded_daily_cap' => AdminConfig::get('ads.rewarded_daily_cap', 3),
        ];

        return response()->json($config);
    }

    /**
     * Toggle maintenance mode
     */
    public function toggleMaintenance(Request $request): JsonResponse
    {
        $this->authorize('toggleMaintenance', AdminController::class);

        $enable = $request->boolean('enable');
        
        if ($enable) {
            \Artisan::call('down', [
                '--secret' => config('app.key'),
                '--render' => 'errors::503',
            ]);
        } else {
            \Artisan::call('up');
        }

        // Log maintenance mode change
        AuditLog::logSystemAction(
            $enable ? 'maintenance_enabled' : 'maintenance_disabled',
            [
                'enabled' => $enable,
                'secret' => $enable ? config('app.key') : null,
            ]
        );

        return response()->json([
            'maintenance_mode' => $enable,
            'message' => $enable ? 'Maintenance mode enabled' : 'Maintenance mode disabled',
        ]);
    }

    /**
     * Clear application caches
     */
    public function clearCaches(Request $request): JsonResponse
    {
        $this->authorize('manageSettings', AdminController::class);

        $caches = $request->get('caches', ['config', 'cache', 'view', 'route']);
        $cleared = [];

        foreach ($caches as $cache) {
            try {
                match ($cache) {
                    'config' => \Artisan::call('config:clear'),
                    'cache' => \Artisan::call('cache:clear'),
                    'view' => \Artisan::call('view:clear'),
                    'route' => \Artisan::call('route:clear'),
                    'admin_config' => AdminConfig::clearCache(),
                };
                $cleared[] = $cache;
            } catch (\Exception $e) {
                // Log error but continue
            }
        }

        // Log cache clearing
        AuditLog::logSystemAction('caches_cleared', [
            'caches' => $cleared,
        ]);

        return response()->json([
            'cleared' => $cleared,
            'message' => 'Selected caches cleared successfully',
        ]);
    }

    /**
     * Get dashboard statistics
     */
    private function getDashboardStats(): array
    {
        return [
            'users' => [
                'total' => DB::table('users')->count(),
                'active_today' => DB::table('users')->where('last_active_at', '>=', now()->subDay())->count(),
                'premium' => DB::table('users')->where('subscription_status', 'premium')->count(),
            ],
            'dreams' => [
                'total' => DB::table('dreams')->count(),
                'today' => DB::table('dreams')->whereDate('created_at', now())->count(),
                'analyzed' => DB::table('dreams')->whereNotNull('analyzed_at')->count(),
            ],
            'community' => [
                'posts' => DB::table('community_posts')->count(),
                'flagged' => DB::table('community_posts')->where('is_flagged', true)->count(),
                'pending' => DB::table('community_posts')->where('moderation_status', 'pending')->count(),
            ],
            'ads' => [
                'revenue_today' => DB::table('ad_revenues')->whereDate('date', now())->sum('revenue_usd'),
                'impressions_today' => DB::table('ads_events')->whereDate('created_at', now())->where('event_type', 'impression')->count(),
            ],
        ];
    }

    /**
     * Get current user's admin permissions
     */
    private function getUserPermissions(): array
    {
        $user = auth()->user();
        $permissions = [];

        if ($user->isSuperAdmin()) {
            return ['*'];
        }

        foreach ($user->adminRoles as $role) {
            $permissions = array_merge($permissions, $role->permissions);
        }

        return array_unique($permissions);
    }

    /**
     * Check database health
     */
    private function checkDatabaseHealth(): array
    {
        try {
            DB::connection()->getPdo();
            return ['status' => 'healthy', 'message' => 'Connected'];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Check cache health
     */
    private function checkCacheHealth(): array
    {
        try {
            cache()->put('health_check', 'ok', 10);
            $value = cache()->get('health_check');
            return ['status' => $value === 'ok' ? 'healthy' : 'error'];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Check queue health
     */
    private function checkQueueHealth(): array
    {
        try {
            $failed = DB::table('failed_jobs')->count();
            $pending = DB::table('jobs')->count();
            
            return [
                'status' => 'healthy',
                'pending_jobs' => $pending,
                'failed_jobs' => $failed,
            ];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Check storage health
     */
    private function checkStorageHealth(): array
    {
        try {
            $diskSpace = disk_free_space(storage_path());
            $diskTotal = disk_total_space(storage_path());
            
            return [
                'status' => 'healthy',
                'free_space' => $diskSpace,
                'total_space' => $diskTotal,
                'usage_percent' => round(($diskTotal - $diskSpace) / $diskTotal * 100, 2),
            ];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Get last migration timestamp
     */
    private function getLastMigration(): ?string
    {
        try {
            $migration = DB::table('migrations')->orderBy('id', 'desc')->first();
            return $migration?->migration;
        } catch (\Exception $e) {
            return null;
        }
    }
}