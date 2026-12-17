<?php

namespace App\Http\Middleware;

use App\Support\DeskActor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeskAdmin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! DeskActor::canManageUsers()) {
            abort(403, 'Admin panel access requires a QA Lead or Ops Approver desk role.');
        }

        return $next($request);
    }
}
