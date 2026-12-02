<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Installatiewizard alleen zolang er nog geen organisatie is; daarna naar de app zelf. */
class EnsureNotInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        return InitializeTenancy::singleTenant() ? redirect('/') : $next($request);
    }
}
