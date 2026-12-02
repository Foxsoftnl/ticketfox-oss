<?php

namespace App\Http\Middleware;

use App\Support\IpAccess;
use App\Support\MaintenanceLock;
use App\Support\MaintenancePage;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blokkeert toegang tot gepauzeerde of gearchiveerde omgevingen, en (als ingesteld in het beheerportaal)
 * toegang vanaf IP-adressen buiten de toegestane netwerken van de klant.
 */
class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();

        if ($tenant && $tenant->status !== 'active') {
            abort(503, __('This environment is temporarily unavailable.'));
        }

        // Onderhoud met "omgeving afsluiten": iedereen de onderhoudspagina, behalve opgegeven IP-adressen
        if ($tenant && MaintenanceLock::blocks($request)) {
            return MaintenancePage::response($request, true);
        }

        if ($tenant && ! IpAccess::allows($request)) {
            abort(403, __('This environment can only be reached from the organisation\'s network. Your IP address: :ip.', ['ip' => $request->ip()]));
        }

        return $next($request);
    }
}
