<?php

namespace App\Actions\Tenants;

use App\Contracts\TenantHosting;
use App\Events\TenantProvisioned;
use App\Models\Setting;
use App\Models\Tenant;
use App\Support\Audit;
use App\Support\Locales;

/**
 * Maakt een nieuwe omgeving aan: database + migraties (via tenancy-events), subdomein en de lege
 * standaardinrichting met DefaultUser1 (zie SeedTenantDefaults). De inloggegevens van DefaultUser1 komen
 * terug, zodat het beheerportaal ze één keer kan tonen om aan de klant te leveren.
 */
class CreateTenant
{
    /**
     * @param  array{name: string, slug: string, mode: string, primary_color?: string|null, kind?: string, locale?: string|null}  $data  locale = taal van de standaardinrichting (leeg = hoofdtaal)
     * @return array{tenant: Tenant, login: string, password: string}
     */
    public function __invoke(array $data): array
    {
        $tenant = Tenant::create([
            'id' => $data['slug'],
            'name' => $data['name'],
            'mode' => $data['mode'],
            'status' => 'active',
            'primary_color' => $data['primary_color'] ?? '#f26514',
            'kind' => $kind = ($data['kind'] ?? 'production'),
            // Bv. de server waar hij komt (TicketFox Cloud)
            ...app(TenantHosting::class)->placement($kind),
        ]);

        try {
            $tenant->domains()->create(['domain' => $data['slug']]);
            // Standaardinrichting hoort niet in de auditlog (regels "aangemaakt door Systeem")
            $locale = $data['locale'] ?? null;
            $account = $tenant->run(fn () => Audit::mute(function () use ($tenant, $locale) {
                // Gekozen taal wordt de hoofdtaal van de omgeving (anders die van de installatie)
                if ($locale !== null && Locales::isSupported($locale)) {
                    Setting::put('locale.settings', ['language' => $locale] + (array) (Setting::get('locale.settings', []) ?? []));
                    app()->setLocale($locale);
                }
                $account = app(SeedTenantDefaults::class)($locale);
                // Bv. een welkomstbericht (TicketFox Cloud)
                TenantProvisioned::dispatch($tenant, $locale);

                return $account;
            }));
        } catch (\Throwable $e) {
            // Half aangemaakte omgeving opruimen (verwijdert ook de database)
            $tenant->delete();

            throw $e;
        }

        return ['tenant' => $tenant, 'login' => $account['login'], 'password' => $account['password']];
    }
}
