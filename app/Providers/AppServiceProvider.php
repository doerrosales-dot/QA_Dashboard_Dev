<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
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
        Vite::createAssetPathsUsing(function (string $path): string {
            return '/'.ltrim($path, '/');
        });

        RateLimiter::for('desk', function (Request $request) {
            return Limit::perMinute(120)->by((string) $request->ip())->response(function () {
                return response()->view('errors.429', [], 429);
            });
        });

        RateLimiter::for('sync', function (Request $request) {
            return Limit::perMinute(12)->by((string) $request->ip())->response(function () {
                return redirect()
                    ->to(route('cards.index', absolute: false))
                    ->withErrors([
                        'sync' => 'Sync was used too many times. Wait a minute and try again.',
                    ]);
            });
        });
    }
}
