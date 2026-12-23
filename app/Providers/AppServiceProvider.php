<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('ceo-schedule-login', function (Request $request): Limit {
            return Limit::perMinute(5)
                ->by($request->ip())
                ->response(fn (Request $request, array $headers) => response()
                    ->view('ceo-schedule.rate-limited', [
                        'retryAfter' => max(1, (int) ($headers['Retry-After'] ?? 60)),
                    ], 429)
                    ->withHeaders($headers));
        });
        RateLimiter::for('shop-create', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('shop-track', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('shop-track-phone', function (Request $request): array {
            $phone = preg_replace('/\D+/', '', (string) $request->input('customer_phone'));

            return [
                Limit::perMinute(20)->by('shop-track-ip:'.$request->ip()),
                Limit::perMinute(5)->by('shop-track-phone:'.$phone),
            ];
        });
        RateLimiter::for('shop-slip', fn (Request $request) => Limit::perMinutes(10, 5)->by($request->ip()));
        // Admin slip views are protected by the staff session and commonly make
        // two read requests (preview and expanded image). Do not share the very
        // restrictive public upload limiter with this authenticated workflow.
        RateLimiter::for('shop-review-slip', fn (Request $request) => Limit::perMinute(60)->by('shop-review-slip:'.$request->session()->getId()));
        RateLimiter::for('shop-media', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
    }
}
