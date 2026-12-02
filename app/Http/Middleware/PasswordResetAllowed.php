<?php

namespace App\Http\Middleware;

use App\Support\SettingsSchema;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** "Functionaliteit wachtwoord resetten" voor behandelaars uit (Instellingen → Inloginstellingen): routes niet bereikbaar. */
class PasswordResetAllowed
{
    public const ROUTES = ['password.request', 'password.email', 'password.reset', 'password.update'];

    public function handle(Request $request, Closure $next): Response
    {
        if (tenant() && in_array($request->route()?->getName(), self::ROUTES, true)
            && ! (SettingsSchema::values('inloggen')['password_reset_operators'] ?? true)) {
            abort(404);
        }

        return $next($request);
    }
}
