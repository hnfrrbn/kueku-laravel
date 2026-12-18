<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! app()->runningInConsole()) {
            $request = request();
            $forwardedProto = strtolower((string) $request->headers->get('x-forwarded-proto', ''));
            $host = strtolower((string) ($request->headers->get('x-forwarded-host') ?: $request->getHost()));

            if (str_contains($forwardedProto, 'https') || str_ends_with($host, '.trycloudflare.com')) {
                URL::forceScheme('https');
            }
        }

        RateLimiter::for('admin-login', function (Request $request): Limit {
            return Limit::perMinute(5)
                ->by('admin-login|'.$request->ip())
                ->response(function () {
                    return response()->view('errors.429', [
                        'message' => 'Terlalu banyak percobaan login admin. Mohon tunggu 1 menit sebelum mencoba kembali.',
                    ], 429);
                });
        });

        RateLimiter::for('checkout-orders', function (Request $request): Limit {
            return Limit::perMinute(10)
                ->by('checkout-orders|'.$request->ip())
                ->response(function () {
                    return response()->json([
                        'error' => 'Terlalu banyak permintaan pembuatan pesanan. Mohon tunggu sebentar sebelum mencoba lagi.',
                    ], 429);
                });
        });

        RateLimiter::for('track-orders', function (Request $request): Limit {
            return Limit::perMinute(20)
                ->by('track-orders|'.$request->ip())
                ->response(function () {
                    return response()->json([
                        'error' => 'Terlalu banyak permintaan pelacakan pesanan. Mohon tunggu sebentar.',
                    ], 429);
                });
        });
    }
}
