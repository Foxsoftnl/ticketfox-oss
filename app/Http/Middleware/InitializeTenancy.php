<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\InstallationPort;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;
use Symfony\Component\HttpFoundation\Response;

/**
 * Welke omgeving hoort bij dit verzoek?
 *   - Eigen installatie (TICKETFOX_SINGLE=true): altijd de ene organisatie van deze installatie, op welk adres dan
 *     ook (servicedesk.bedrijf.nl, een IP-adres, achter een proxy). Nog geen organisatie: naar de installatiewizard.
 *   - TicketFox Cloud: via het subdomein (<naam>.ticketfox.cloud).
 */
class InitializeTenancy extends InitializeTenancyBySubdomain
{
    public function handle($request, Closure $next)
    {
        if (! config('ticketfox.single')) {
            return parent::handle($request, $next);
        }

        $port = InstallationPort::of($request);
        // Beheerpagina-poort: hier draait alleen de beheerpagina (routes/manager.php), niet de app
        if ($port === InstallationPort::MANAGER) {
            return $request->is('/') ? redirect('/beheer') : abort(404);
        }
        if ($port === InstallationPort::ACCEPTANCE) {
            $tenant = self::acceptanceTenant();
            abort_unless($tenant, 404, __('There is no acceptance environment yet. Create one on the management page.'));
            $this->tenancy->initialize($tenant);

            return $next($request);
        }

        $tenant = self::singleTenant();
        if (! $tenant) {
            return $this->notInstalled($request);
        }
        $this->tenancy->initialize($tenant);

        return $next($request);
    }

    /** De organisatie van deze installatie (de eerste productieomgeving). */
    public static function singleTenant(): ?Tenant
    {
        return Tenant::query()->where('kind', '!=', 'acceptance')->orderBy('created_at')->first()
            ?? Tenant::query()->orderBy('created_at')->first();
    }

    /** Acceptatieomgeving van deze installatie (als die er is). */
    public static function acceptanceTenant(): ?Tenant
    {
        return Tenant::query()->where('kind', 'acceptance')->orderBy('created_at')->first();
    }

    protected function notInstalled(Request $request): Response
    {
        // De installatiewizard (routes/setup.php) neemt het over zolang er nog geen organisatie is
        return app('router')->has('setup') ? redirect()->route('setup') : abort(503, __('TicketFox has not been set up yet.'));
    }
}
