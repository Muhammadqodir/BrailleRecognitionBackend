<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sets the language of a public page from its route: Route::middleware('site.locale:es'). */
class SiteLocale
{
    public function handle(Request $request, Closure $next, string $locale = 'en'): Response
    {
        app()->setLocale($locale);

        return $next($request);
    }
}
