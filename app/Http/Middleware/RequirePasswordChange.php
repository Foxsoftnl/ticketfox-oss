<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Ingelogd met een eenmalig wachtwoord: eerst een eigen wachtwoord kiezen, daarna pas verder. */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->password_must_change || $request->routeIs('password.choose*', 'logout')) {
            return $next($request);
        }
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            abort(403, __('Choose a new password first.'));
        }

        return redirect()->route('password.choose');
    }
}
