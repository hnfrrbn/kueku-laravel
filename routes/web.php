<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminTestimonialController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

// Public Storefront & Real-time Storefront API
Route::get('/', [StorefrontController::class, 'index'])->name('storefront');

Route::prefix('api')->group(function (): void {
    Route::get('/products', [StorefrontController::class, 'products'])->name('api.products');
    Route::post('/orders', [StorefrontController::class, 'storeOrder'])
        ->middleware('throttle:checkout-orders')
        ->name('api.orders.store');
    Route::get('/orders/{orderCode}', [StorefrontController::class, 'trackOrder'])
        ->middleware('throttle:track-orders')
        ->name('api.orders.track');
    Route::post('/orders/{orderCode}/confirm-wa', [StorefrontController::class, 'confirmWa'])
        ->middleware('throttle:track-orders')
        ->name('api.orders.confirm-wa');
    Route::post('/orders/{orderCode}/expire', [StorefrontController::class, 'expireOrder'])
        ->middleware('throttle:track-orders')
        ->name('api.orders.expire');
});

// Admin Authentication
Route::prefix('admin')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:admin-login')
        ->name('admin.login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    // Protected Admin Routes
    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        Route::prefix('api')->group(function (): void {
            Route::get('/dashboard', [AdminDashboardController::class, 'data'])->name('admin.api.dashboard');
            Route::get('/reports/export-excel', [AdminDashboardController::class, 'exportExcel'])->name('admin.api.reports.export-excel');

            Route::post('/orders', [AdminOrderController::class, 'storeManual'])->name('admin.api.orders.store');
            Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('admin.api.orders.status');
            Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('admin.api.orders.destroy');

            Route::post('/products/upload-image', [AdminProductController::class, 'uploadImage'])->name('admin.api.products.upload');
            Route::post('/products', [AdminProductController::class, 'store'])->name('admin.api.products.store');
            Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('admin.api.products.update');
            Route::patch('/products/{product}/toggle', [AdminProductController::class, 'toggle'])->name('admin.api.products.toggle');
            Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('admin.api.products.destroy');

            Route::post('/testimonials', [AdminTestimonialController::class, 'store'])->name('admin.api.testimonials.store');
            Route::put('/testimonials/{testimonial}', [AdminTestimonialController::class, 'update'])->name('admin.api.testimonials.update');
            Route::delete('/testimonials/{testimonial}', [AdminTestimonialController::class, 'destroy'])->name('admin.api.testimonials.destroy');

            Route::put('/settings', [AdminSettingController::class, 'update'])->name('admin.api.settings.update');
            Route::patch('/settings/store-status', [AdminSettingController::class, 'toggleStoreStatus'])->name('admin.api.settings.store-status');
            Route::post('/settings/qris', [AdminSettingController::class, 'uploadQris'])->name('admin.api.settings.qris');
            Route::post('/change-password', [AdminSettingController::class, 'changePassword'])->name('admin.api.change-password');
            Route::post('/maintenance/clear-sample-orders', [AdminSettingController::class, 'clearSampleOrders'])->name('admin.api.maintenance.clear-sample-orders');
        });
    });
});
