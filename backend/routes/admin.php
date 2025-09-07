<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AdsConfigController;
use App\Http\Controllers\Admin\CommunityModerationController;
use App\Http\Controllers\Admin\GrowthConfigController;
use App\Http\Controllers\Admin\UserManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
|
| All routes are protected by admin middleware and require appropriate permissions
|
*/

Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
    
    // Main admin dashboard and system
    Route::controller(AdminController::class)->group(function () {
        Route::get('/dashboard', 'dashboard')->name('admin.dashboard');
        Route::get('/system/status', 'systemStatus')->name('admin.system.status');
        Route::get('/config/public', 'publicConfig')->name('admin.config.public');
        Route::post('/system/maintenance', 'toggleMaintenance')->name('admin.system.maintenance');
        Route::post('/system/cache/clear', 'clearCaches')->name('admin.system.cache.clear');
    });

    // User Management
    Route::prefix('users')->controller(UserManagementController::class)->group(function () {
        Route::get('/', 'index')->name('admin.users.index');
        Route::post('/', 'store')->name('admin.users.store');
        Route::get('/statistics', 'statistics')->name('admin.users.statistics');
        Route::get('/admin-roles', 'adminRoles')->name('admin.users.admin-roles');
        Route::get('/{user}', 'show')->name('admin.users.show');
        Route::put('/{user}', 'update')->name('admin.users.update');
        Route::delete('/{user}', 'destroy')->name('admin.users.destroy');
        Route::post('/{user}/ban', 'ban')->name('admin.users.ban');
        Route::post('/{user}/unban', 'unban')->name('admin.users.unban');
        Route::post('/restore/{userId}', 'restore')->name('admin.users.restore');
        Route::get('/{user}/export-data', 'exportData')->name('admin.users.export-data');
        Route::post('/{user}/purge-data', 'purgeData')->name('admin.users.purge-data');
    });

    // Community Moderation  
    Route::prefix('moderation')->controller(CommunityModerationController::class)->group(function () {
        Route::get('/queue', 'queue')->name('admin.moderation.queue');
        Route::get('/posts', 'posts')->name('admin.moderation.posts');
        Route::get('/statistics', 'statistics')->name('admin.moderation.statistics');
        Route::post('/bulk-moderate', 'bulkModerate')->name('admin.moderation.bulk');
        Route::get('/export-report', 'exportReport')->name('admin.moderation.export');
        Route::get('/users/{user}/activity', 'userActivity')->name('admin.moderation.user-activity');
        Route::get('/posts/{post}', 'show')->name('admin.moderation.posts.show');
        Route::post('/posts/{post}/approve', 'approve')->name('admin.moderation.posts.approve');
        Route::post('/posts/{post}/reject', 'reject')->name('admin.moderation.posts.reject');
        Route::post('/posts/{post}/flag', 'flag')->name('admin.moderation.posts.flag');
        Route::post('/posts/{post}/unflag', 'unflag')->name('admin.moderation.posts.unflag');
    });

    // Ads Configuration
    Route::prefix('ads')->controller(AdsConfigController::class)->group(function () {
        Route::get('/', 'index')->name('admin.ads.index');
        Route::put('/', 'update')->name('admin.ads.update');
        Route::get('/analytics', 'analytics')->name('admin.ads.analytics');
        Route::get('/trends', 'trends')->name('admin.ads.trends');
        Route::post('/test-config', 'testConfig')->name('admin.ads.test-config');
        Route::get('/export', 'export')->name('admin.ads.export');
        Route::post('/reset-defaults', 'resetToDefaults')->name('admin.ads.reset-defaults');
    });

    // Growth Configuration
    Route::prefix('growth')->controller(GrowthConfigController::class)->group(function () {
        Route::get('/', 'index')->name('admin.growth.index');
        Route::put('/', 'update')->name('admin.growth.update');
        Route::get('/referral-stats', 'referralStats')->name('admin.growth.referral-stats');
        Route::get('/gamification-stats', 'gamificationStats')->name('admin.growth.gamification-stats');
        Route::post('/ab-tests', 'createABTest')->name('admin.growth.ab-tests.create');
        Route::get('/ab-tests/{testId}/results', 'abTestResults')->name('admin.growth.ab-tests.results');
        Route::get('/export', 'export')->name('admin.growth.export');
    });

    // Analytics Dashboard
    Route::prefix('analytics')->controller(AnalyticsController::class)->group(function () {
        Route::get('/dashboard', 'dashboard')->name('admin.analytics.dashboard');
        Route::get('/users', 'users')->name('admin.analytics.users');
        Route::get('/engagement', 'engagement')->name('admin.analytics.engagement');
        Route::get('/revenue', 'revenue')->name('admin.analytics.revenue');
        Route::get('/retention', 'retention')->name('admin.analytics.retention');
        Route::post('/export', 'export')->name('admin.analytics.export');
    });

    // Audit Logs (Read-only)
    Route::prefix('audit')->group(function () {
        Route::get('/logs', function () {
            // This would be implemented as a separate controller or resource
            // For now, return placeholder
            return response()->json(['message' => 'Audit logs endpoint - to be implemented with Filament']);
        })->name('admin.audit.logs');
    });
});

/*
|--------------------------------------------------------------------------
| Public Admin Config API
|--------------------------------------------------------------------------
|
| These routes are accessible without authentication and provide public 
| configuration for mobile/web clients
|
*/

// Public configuration endpoint for mobile/web apps
Route::get('/config/public', [AdminController::class, 'publicConfig'])
     ->name('config.public');

// Remote ads configuration endpoint
Route::get('/ads/config', function () {
    return response()->json([
        'placements' => [
            'banner_journal_enabled' => \App\Models\AdminConfig::get('ads.banner_journal_enabled', true),
            'banner_community_enabled' => \App\Models\AdminConfig::get('ads.banner_community_enabled', true),
            'native_community_frequency' => \App\Models\AdminConfig::get('ads.native_community_frequency', 8),
            'interstitial_daily_cap' => \App\Models\AdminConfig::get('ads.interstitial_daily_cap', 2),
            'rewarded_daily_cap' => \App\Models\AdminConfig::get('ads.rewarded_daily_cap', 3),
        ],
        'feature_flags' => [
            'community_enabled' => \App\Models\AdminConfig::get('features.community_enabled', true),
            'ai_analysis_enabled' => \App\Models\AdminConfig::get('features.ai_analysis_enabled', true),
            'premium_features_enabled' => \App\Models\AdminConfig::get('features.premium_features_enabled', true),
        ],
        'updated_at' => now()->toISOString(),
    ]);
})->name('ads.config');