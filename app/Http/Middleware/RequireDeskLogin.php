<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\DeskActor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireDeskLogin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authenticated = $request->session()->get('desk.authenticated') === true || Auth::check();

        if ($authenticated) {
            if (Auth::check() && blank($request->session()->get('desk.actor_name'))) {
                DeskActor::fromUser(Auth::user());
            }

            return $next($request);
        }

        if (! filled(config('desk.password')) && ! User::query()->exists()) {
            DeskActor::forget();
        }

        return redirect()->guest(route('login', absolute: false));
    }
}
