<?php

namespace App\Http\Middleware;

use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vangnet voor Instellingen → Functies: elk adres van een uitgeschakelde functie (ook in de selfserviceportal)
 * geeft "niet gevonden", ook als een oude link, bladwijzer of open tabblad ernaar verwijst.
 */
class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        // Selfserviceportal uit: portaaladressen (ook oude inloglinks) naar het behandelaarsinlogscherm
        if (Modules::redirectingPath($request)) {
            abort_unless($request->isMethod('GET'), 404);

            return redirect('/login');
        }
        if ($module = Modules::blockingPath($request)) {
            abort(404, __(':module is turned off in this environment.', ['module' => __(Modules::ALL[$module]['label'])]));
        }

        return $next($request);
    }
}
