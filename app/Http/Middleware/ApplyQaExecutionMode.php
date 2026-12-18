<?php

namespace App\Http\Middleware;

use App\Support\QaExecutionMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyQaExecutionMode
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        QaExecutionMode::applyToConfig();

        return $next($request);
    }
}
