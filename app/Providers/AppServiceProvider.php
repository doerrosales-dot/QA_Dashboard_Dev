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

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by((string) $request->ip())->response(function () {
                return response()->view('errors.429', [], 429);
            });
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

        RateLimiter::for('comments', function (Request $request) {
            return Limit::perMinute(20)->by((string) $request->ip())->response(function (Request $request) {
                $card = $request->route('card');
                $target = is_string($card) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $card) === 1
                    ? route('cards.show', ['card' => $card], false)
                    : route('cards.index', absolute: false);

                return redirect()
                    ->to($target)
                    ->withErrors([
                        'comment' => 'Comments were posted too quickly. Wait a minute and try again.',
                    ]);
            });
        });
    }
}
