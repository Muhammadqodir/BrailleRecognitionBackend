<?php

namespace App\Providers;

use App\Support\VisitorIp;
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
        $this->configureRateLimiters();
    }

    /**
     * API rate limits.
     *
     * Laravel 11 ships no default limiter, so without these the whole API is
     * unthrottled: credentials could be brute forced, anonymous accounts minted
     * without bound (each one grants free scans), and the public analytics
     * endpoint flooded. Keyed by user id when we know it, falling back to IP.
     */
    private function configureRateLimiters(): void
    {
        // General ceiling for every authenticated call. Generous — real use
        // (history, subscription checks, recording a scan) stays well under it.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(90)
            ->by($request->user()?->id ?: $request->ip()));

        // The unauthenticated account surface: login, register, social sign-in,
        // anonymous mint, legacy-token exchange. Tight, per IP, because this is
        // the brute-force / account-farming surface.
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)
            ->by($request->ip()));

        // Analytics is intentionally unauthenticated; cap it per IP so a flood
        // cannot pollute the funnel or fill the table.
        RateLimiter::for('events', fn (Request $request) => Limit::perMinute(30)
            ->by($request->ip()));

        // The photo translator page. By the visitor's own address: that page is
        // behind Cloudflare, whose addresses many visitors share.
        RateLimiter::for('photo-token', fn (Request $request) => Limit::perMinute(30)
            ->by(VisitorIp::hash($request)));
        RateLimiter::for('photo-again', fn (Request $request) => Limit::perMinute(60)
            ->by(VisitorIp::hash($request)));
    }
}
