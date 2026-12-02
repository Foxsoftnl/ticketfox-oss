<?php

namespace App\Http\Middleware;

use App\Http\Controllers\PortalController;
use App\Models\Person;
use App\Models\User;
use App\Support\Audit;
use App\Support\PortalVisits;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Selfserviceportal: alleen ingelogde aanmelders die (nog) toegang hebben.
 *
 * Ingelogd als behandelaar met een gekoppelde persoonskaart: met dezelfde inlog door naar het portaal (als die persoon),
 * met bovenin een balk terug naar het behandelaarsgedeelte.
 */
class PortalAuthenticate
{
    public const VIA = 'portal_via';

    public function handle(Request $request, Closure $next): Response
    {
        $web = Auth::guard('web')->user();
        $person = Auth::guard('portal')->user();
        $person = $person instanceof Person ? $person : null;

        if (! $person && $web instanceof User && $web->can_login) {
            $own = $web->person;
            if ($own && PortalController::allowed($own)) {
                $this->login($request, $own);
                $person = $own;
            }
        }

        if (! PortalController::allowed($person)) {
            if ($person) {
                Auth::guard('portal')->logout();
            }

            return redirect()->guest('/portaal/inloggen');
        }
        // Eenmalig wachtwoord: eerst een eigen wachtwoord kiezen
        if (PortalController::mustChangePassword($person) && ! $request->routeIs('portal.password.choose*')) {
            return redirect()->route('portal.password.choose');
        }
        Auth::shouldUse('portal');

        $response = $next($request);
        // Gebruik van het portaal (alleen echte bezoekers, alleen geaggregeerd in Rapportages)
        if ($response->isSuccessful()) {
            $via = $request->session()->get(self::VIA);
            PortalVisits::record($request, $person, $via && (int) ($via['person_id'] ?? 0) === (int) $person?->id ? ($via['kind'] ?? null) : null);
        }

        return $response;
    }

    /** Portaal-sessie voor deze persoon zonder "laatst ingelogd" bij te werken. */
    protected function login(Request $request, Person $p): void
    {
        Audit::mute(fn () => Auth::guard('portal')->login($p));
        $request->session()->put(self::VIA, ['kind' => 'operator', 'person_id' => $p->id]);
    }
}
