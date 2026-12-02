<?php

namespace App\Http\Middleware;

use App\Support\InstallationPort;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Beheerpagina van een eigen installatie: alleen op de beheerpoort, en (behalve het inlogscherm) alleen na het
 * beheerwachtwoord.
 */
class ManagerAccess
{
    public function handle(Request $request, Closure $next, string $mode = 'auth'): Response
    {
        abort_unless(InstallationPort::of($request) === InstallationPort::MANAGER, 404);
        if ($mode === 'auth' && ! $request->session()->get('manager.auth')) {
            return redirect()->route('manager.login');
        }

        return $next($request);
    }
}
