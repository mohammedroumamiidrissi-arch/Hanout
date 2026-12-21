<?php

use App\Http\Controllers\Admin\BusinessController as AdminBusinessController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OfferController as AdminOfferController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OfferController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('app.status')->group(function () {

    // Public storefront
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category:slug}', [CategoryController::class, 'show']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);
    Route::get('/offers', [OfferController::class, 'index']);
    Route::get('/settings', [SettingController::class, 'index']);

    // Public checkout
    Route::middleware('throttle:20,1')->post('/checkout', [OrderController::class, 'store']);

    // Auth
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Admin (Sanctum-protected + stricter throttle)
    Route::middleware(['auth:sanctum', 'throttle:admin'])->prefix('admin')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::apiResource('categories', AdminCategoryController::class);
        Route::apiResource('products', AdminProductController::class);
        Route::apiResource('offers', AdminOfferController::class);
        Route::patch('products/{product}/toggle', [AdminProductController::class, 'toggle']);

        Route::get('stats', [AdminNotificationController::class, 'stats']);
        Route::get('business-stats', [AdminBusinessController::class, 'stats']);
        Route::get('notifications/low-stock', [AdminNotificationController::class, 'lowStock']);

        // Incoming orders + confirmation (deducts stock)
        Route::get('orders', [AdminOrderController::class, 'index']);
        Route::post('orders/{order}/confirm', [AdminOrderController::class, 'confirm']);
        Route::post('orders/{order}/cancel', [AdminOrderController::class, 'cancel']);

        // Store settings (social links, …)
        Route::get('settings', [AdminSettingController::class, 'index']);
        Route::put('settings', [AdminSettingController::class, 'update']);

        // File upload
        Route::post('media/upload', [AdminMediaController::class, 'upload']);
        Route::delete('media', [AdminMediaController::class, 'destroy']);
    });
});
