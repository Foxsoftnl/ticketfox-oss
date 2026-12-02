<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Een behandelaar die gearchiveerd is of geen toegang meer heeft, blijft niet ingelogd: een lopende sessie stopt
 * bij het volgende verzoek (daarna stuurt de gewone inlogcontrole naar het inlogscherm).
 */
class LogoutDisabledOperator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if ($user instanceof User && ($user->archived_at || $user->can_login === false)) {
            Auth::guard('web')->logout();
        }

        return $next($request);
    }
}
