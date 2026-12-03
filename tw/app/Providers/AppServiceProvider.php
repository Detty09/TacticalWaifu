<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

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
        Model::shouldBeStrict(! $this->app->isProduction());

        RateLimiter::for('character-find', function (Request $request) {
            return [
                Limit::perMinute(10)->by('find-ip:' . $request->ip()),
                Limit::perMinute(5)->by('find-uuid:' . $request->input('uuid') . '|' . $request->ip()),
            ];
        });

        RateLimiter::for('character-store', function (Request $request) {
            return [
                Limit::perMinute(5)->by('store-minute:' . $request->ip()),
                Limit::perHour(20)->by('store-hour:' . $request->ip()),
            ];
        });
    }
}
