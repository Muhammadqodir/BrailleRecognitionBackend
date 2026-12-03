<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A public page asked for on an old address (braillerecognition.alfocus.uz,
 * www.) is sent to the same path on config('site.host') with a 301, so search
 * engines move their ranking to one address. Only GET and HEAD: the API, the
 * admin and form posts are left where they are.
 */
class CanonicalSiteHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getHost(), config('site.legacy_hosts'), true)
            && in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return redirect()->away('https://'.config('site.host').$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
