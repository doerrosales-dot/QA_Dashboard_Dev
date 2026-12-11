<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireDeskLogin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! filled(config('desk.password'))) {
            $request->session()->forget('desk.authenticated');

            return redirect()->guest(route('login', absolute: false));
        }

        if ($request->session()->get('desk.authenticated') === true) {
            return $next($request);
        }

        return redirect()->guest(route('login', absolute: false));
    }
}
