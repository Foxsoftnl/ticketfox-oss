<?php

namespace App\Http\Middleware;

use App\Http\Controllers\MobileController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Op een telefoon (of als je op dit apparaat "Mobiele weergave" koos) opent TicketFox de mobiele app (/m).
 * Alleen bij het laden van de pagina zelf, niet bij Inertia-navigatie binnen de werkplek.
 */
class RedirectPhonesToMobile
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->header('X-Inertia') && MobileController::wantsMobile($request)) {
            return redirect('/m');
        }

        return $next($request);
    }
}
