<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DreamController;
use App\Http\Controllers\Api\V1\AnalysisController;
use App\Http\Controllers\Api\V1\CommunityController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\InsightsController;
use App\Http\Controllers\Api\V1\ShareCardController;
use App\Http\Controllers\Api\V1\PrivacyController;
use App\Http\Controllers\AdsConfigController;
use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Health check endpoint
Route::get('/health', [HealthController::class, 'check'])->name('health.check');

// API v1 routes
Route::prefix('v1')->group(function () {
    
    // Authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
        Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('auth.logout');
        Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('auth:sanctum')->name('auth.refresh');
        Route::get('/user', [AuthController::class, 'user'])->middleware('auth:sanctum')->name('auth.user');
    });

    // Dream routes (protected)
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::apiResource('dreams', DreamController::class);
        Route::get('dreams/search', [DreamController::class, 'search'])->name('dreams.search');
        Route::get('dreams/stats', [DreamController::class, 'stats'])->name('dreams.stats');
        Route::post('dreams/{dream}/analyze', [DreamController::class, 'analyze'])->name('dreams.analyze');
    });

    // Analysis routes (protected)
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('dreams/{dream}/analysis', [AnalysisController::class, 'show'])->name('analysis.show');
        Route::get('dreams/{dream}/links', [AnalysisController::class, 'links'])->name('analysis.links');
        Route::post('dreams/{dream}/links/{linkedDream}/verify', [AnalysisController::class, 'verifyLink'])->name('analysis.verify-link');
    });

    // Share Card routes
    Route::prefix('share-cards')->group(function () {
        Route::post('/', [ShareCardController::class, 'store'])->middleware('auth:sanctum')->name('share-cards.store');
        Route::get('/{slug}', [ShareCardController::class, 'show'])->name('share-cards.show');
        Route::get('/', [ShareCardController::class, 'index'])->name('share-cards.index');
        Route::post('/{shareCard}/like', [ShareCardController::class, 'like'])->middleware('auth:sanctum')->name('share-cards.like');
    });

    // Public share route (simplified URL)
    Route::get('share/{slug}', [ShareCardController::class, 'show'])->name('share.public');

    // Insights routes (protected)
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('insights/yearly', [InsightsController::class, 'yearly'])->name('insights.yearly');
        Route::get('insights/trends', [InsightsController::class, 'trends'])->name('insights.trends');
        Route::get('insights/monthly/{month}', [InsightsController::class, 'monthly'])->name('insights.monthly');
        Route::get('insights/weekly/{week}', [InsightsController::class, 'weekly'])->name('insights.weekly');
    });

    // Community routes
    Route::prefix('community')->group(function () {
        Route::get('feed', [CommunityController::class, 'feed'])->name('community.feed');
        Route::middleware(['auth:sanctum'])->group(function () {
            Route::apiResource('posts', CommunityController::class);
            Route::post('posts/{post}/react', [CommunityController::class, 'react'])->name('community.react');
            Route::delete('posts/{post}/react', [CommunityController::class, 'unreact'])->name('community.unreact');
        });
    });

    // Billing routes (protected)
    Route::middleware(['auth:sanctum'])->prefix('billing')->group(function () {
        Route::post('stripe/session', [BillingController::class, 'createStripeSession'])->name('billing.stripe.session');
        Route::post('iap/ios/verify', [BillingController::class, 'verifyIosReceipt'])->name('billing.ios.verify');
        Route::post('iap/android/verify', [BillingController::class, 'verifyAndroidPurchase'])->name('billing.android.verify');
        Route::get('subscription', [BillingController::class, 'subscription'])->name('billing.subscription');
        Route::post('subscription/cancel', [BillingController::class, 'cancelSubscription'])->name('billing.cancel');
    });

    // Webhook routes (public, but secured by signature verification)
    Route::prefix('webhooks')->group(function () {
        Route::post('stripe', [BillingController::class, 'stripeWebhook'])->name('webhooks.stripe');
        Route::post('appstore', [BillingController::class, 'appStoreWebhook'])->name('webhooks.appstore');
        Route::post('play', [BillingController::class, 'googlePlayWebhook'])->name('webhooks.play');
    });

    // Privacy routes (protected)
    Route::middleware(['auth:sanctum'])->prefix('privacy')->group(function () {
        Route::post('export', [PrivacyController::class, 'exportData'])->name('privacy.export');
        Route::post('delete', [PrivacyController::class, 'deleteAccount'])->name('privacy.delete');
        Route::post('consent', [PrivacyController::class, 'updateConsent'])->name('privacy.consent');
        Route::get('data-summary', [PrivacyController::class, 'dataSummary'])->name('privacy.data-summary');
    });

    // Ads routes
    Route::prefix('ads')->group(function () {
        Route::get('config', [AdsConfigController::class, 'getConfig'])->name('ads.config');
        Route::middleware(['auth:sanctum'])->group(function () {
            Route::post('event', [AdsConfigController::class, 'logEvent'])->middleware('throttle:ads-events')->name('ads.event');
            Route::post('consent', [AdsConfigController::class, 'updateConsent'])->name('ads.consent');
            Route::get('analytics', [AdsConfigController::class, 'getAnalytics'])->name('ads.analytics');
            Route::get('house-ads', [AdsConfigController::class, 'getHouseAds'])->name('ads.house-ads');
        });
    });
});

// Rate limiting middleware groups
Route::middleware(['throttle:60,1'])->group(function () {
    // Standard API rate limiting: 60 requests per minute per user
});

Route::middleware(['throttle:ads-events:100,1'])->group(function () {
    // Ads events: 100 requests per minute per IP
});

Route::middleware(['throttle:billing:10,1'])->group(function () {
    // Billing operations: 10 requests per minute per user
});