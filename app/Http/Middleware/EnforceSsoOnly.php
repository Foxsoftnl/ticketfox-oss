<?php

namespace App\Http\Middleware;

use App\Services\Auth\SsoService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** "Alleen via SSO" voor behandelaars: geen passkeys en geen wachtwoord-reset meer (wachtwoordlogin zelf: zie FortifyServiceProvider). */
class EnforceSsoOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (tenant() && $request->is('passkeys/login', 'passkeys/login/*', 'forgot-password', 'reset-password', 'reset-password/*')
            && app(SsoService::class)->mode('behandelaar') === 'only') {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Sign-in is via single sign-on.')], 403);
            }

            return redirect('/login?als=behandelaar')->with('sso_error', __('Sign-in is via :provider.', ['provider' => app(SsoService::class)->label()]));
        }

        return $next($request);
    }
}
