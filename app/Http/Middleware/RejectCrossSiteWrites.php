<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RejectCrossSiteWrites
{
    /**
     * Refuse cross-site state changes without comparing Origin to the proxy host.
     *
     * A missing Sec-Fetch-Site header is allowed when Origin is present. A missing
     * header with a missing or null Origin is refused.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $site = $request->headers->get('Sec-Fetch-Site');

        if (is_string($site) && ! in_array(strtolower($site), ['same-origin', 'none'], true)) {
            abort(403);
        }

        if ($site === null) {
            $origin = $request->headers->get('Origin');

            if ($origin === null || $origin === 'null') {
                abort(403);
            }
        }

        return $next($request);
    }
}
