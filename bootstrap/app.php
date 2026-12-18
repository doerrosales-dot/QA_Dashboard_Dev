<?php

use App\Http\Middleware\ApplyQaExecutionMode;
use App\Http\Middleware\EnsureDeskAdmin;
use App\Http\Middleware\RejectCrossSiteWrites;
use App\Http\Middleware\RequireDeskLogin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->booting(function () {
        if (filled(config('app.key'))) {
            return;
        }

        $path = storage_path('framework/app.key');
        $key = null;

        if (is_file($path)) {
            $stored = trim((string) file_get_contents($path));

            if (preg_match('/^base64:[A-Za-z0-9+\/=]{40,88}$/', $stored) === 1) {
                $key = $stored;
            }
        }

        if ($key === null) {
            $key = 'base64:'.base64_encode(random_bytes(32));
            $directory = dirname($path);

            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            file_put_contents($path, $key, LOCK_EX);
        }

        config(['app.key' => $key]);
    })
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'auth.desk' => RequireDeskLogin::class,
            'desk.admin' => EnsureDeskAdmin::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login', absolute: false));

        $middleware->web(append: [
            ApplyQaExecutionMode::class,
            RejectCrossSiteWrites::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
