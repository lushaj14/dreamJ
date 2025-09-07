<?php

use App\Http\Controllers\AdsConfigController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Ads API Routes
|--------------------------------------------------------------------------
|
| Here are all the routes related to ads configuration, event tracking,
| and analytics. These routes handle ad serving logic and telemetry.
|
*/

Route::prefix('ads')->name('ads.')->group(function () {
    
    // Public routes (no authentication required)
    Route::get('config', [AdsConfigController::class, 'getConfig'])->name('config');
    
    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {
        
        // Ad event tracking
        Route::post('event', [AdsConfigController::class, 'logEvent'])->name('event');
        
        // User consent management
        Route::post('consent', [AdsConfigController::class, 'updateConsent'])->name('consent');
        
        // User analytics (for debug/admin purposes)
        Route::get('analytics', [AdsConfigController::class, 'getAnalytics'])->name('analytics');
        
        // House ads
        Route::get('house-ads', [AdsConfigController::class, 'getHouseAds'])->name('house-ads');
    });
});