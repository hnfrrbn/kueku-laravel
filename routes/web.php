<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminPromoController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

// Public Storefront & Real-time Storefront API
Route::get('/', [StorefrontController::class, 'index'])->name('storefront');

Route::prefix('api')->group(function (): void {
    Route::get('/products', [StorefrontController::class, 'products'])->name('api.products');
    Route::post('/promos/validate', [StorefrontController::class, 'validatePromo'])->name('api.promos.validate');
    Route::post('/orders', [StorefrontController::class, 'storeOrder'])->name('api.orders.store');
    Route::get('/orders/{orderCode}', [StorefrontController::class, 'trackOrder'])->name('api.orders.track');
    Route::post('/orders/{orderCode}/confirm-wa', [StorefrontController::class, 'confirmWa'])->name('api.orders.confirm-wa');
    Route::post('/orders/{orderCode}/expire', [StorefrontController::class, 'expireOrder'])->name('api.orders.expire');
});

// Admin Authentication
Route::prefix('admin')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    // Protected Admin Routes
    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        Route::prefix('api')->group(function (): void {
            Route::get('/dashboard', [AdminDashboardController::class, 'data'])->name('admin.api.dashboard');

            Route::post('/orders', [AdminOrderController::class, 'storeManual'])->name('admin.api.orders.store');
            Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('admin.api.orders.status');
            Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('admin.api.orders.destroy');

            Route::post('/products/upload-image', [AdminProductController::class, 'uploadImage'])->name('admin.api.products.upload');
            Route::post('/products', [AdminProductController::class, 'store'])->name('admin.api.products.store');
            Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('admin.api.products.update');
            Route::patch('/products/{product}/toggle', [AdminProductController::class, 'toggle'])->name('admin.api.products.toggle');
            Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('admin.api.products.destroy');

            Route::post('/promos', [AdminPromoController::class, 'store'])->name('admin.api.promos.store');
            Route::patch('/promos/{promo}/toggle', [AdminPromoController::class, 'toggle'])->name('admin.api.promos.toggle');
            Route::delete('/promos/{promo}', [AdminPromoController::class, 'destroy'])->name('admin.api.promos.destroy');

            Route::put('/settings', [AdminSettingController::class, 'update'])->name('admin.api.settings.update');
            Route::post('/settings/qris', [AdminSettingController::class, 'uploadQris'])->name('admin.api.settings.qris');
            Route::post('/change-password', [AdminSettingController::class, 'changePassword'])->name('admin.api.change-password');
        });
    });
});
