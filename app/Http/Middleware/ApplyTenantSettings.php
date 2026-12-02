<?php

namespace App\Http\Middleware;

use App\Support\SettingsSchema;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Instellingen van de omgeving toepassen op elk verzoek:
 * tijdzone (Land en taal), sessieduur en verplichte tweestapsverificatie (Inloginstellingen).
 */
class ApplyTenantSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! tenant()) {
            return $next($request);
        }

        $locale = SettingsSchema::values('land-en-taal');
        if (! empty($locale['timezone'])) {
            config(['app.timezone' => $locale['timezone']]);
            date_default_timezone_set($locale['timezone']);
        }

        $auth = SettingsSchema::values('inloggen');
        config(['session.lifetime' => (int) ($auth['session_minutes'] ?? 480)]);

        // Tweestapsverificatie verplicht: behandelaar zonder 2FA mag alleen naar beveiligingsinstellingen en uitloggen
        // (niet bij inloggen via SSO: daar regelt de identity provider de tweede factor)
        $user = $request->user();
        if ($user && ($auth['require_2fa'] ?? false) && ! $user->two_factor_confirmed_at && ! $request->session()->get('auth.via_sso')
            && ! $request->is('settings/security', 'settings/security/*', 'user/*', 'logout', 'two-factor-challenge')) {
            if ($request->header('X-Inertia')) {
                return Inertia::location('/settings/security?verplicht=1');
            }

            return redirect('/settings/security?verplicht=1');
        }

        return $next($request);
    }
}
