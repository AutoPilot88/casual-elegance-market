<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {

        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(240)->by($r->ip()));
        RateLimiter::for('orders', fn (Request $r) => [
            Limit::perMinute(5)->by($r->ip()),
            Limit::perHour(30)->by($r->ip()),
        ]);
        RateLimiter::for('events', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
    }
}
