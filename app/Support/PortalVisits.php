<?php

namespace App\Support;

use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Gebruik van de selfserviceportal bijhouden (Rapportages → Gebruik selfserviceportal): per persoon per dag per soort
 * pagina een teller. Geen IP-adres, browser of exacte tijden. Niet als een behandelaar meekijkt.
 */
class PortalVisits
{
    /** Routenaam → soort pagina */
    public const PAGES = [
        'portal.home' => 'start',
        'portal.knowledge' => 'knowledge', 'portal.knowledge.show' => 'knowledge', 'portal.news' => 'knowledge',
        'portal.services' => 'service', 'portal.service' => 'service', 'portal.form' => 'service',
        'portal.tickets' => 'tickets', 'portal.tickets.show' => 'tickets', 'portal.tickets.create' => 'tickets',
        'portal.changes.show' => 'tickets', 'portal.approvals' => 'tickets',
        'portal.search' => 'search',
        'portal.assets' => 'assets',
        'portal.disruptions' => 'disruptions',
    ];

    /** Engelse brontekst; vertaald bij tonen met __(). */
    public const LABELS = ['start' => 'Home page', 'knowledge' => 'Knowledge base and news', 'service' => 'Services and forms',
        'tickets' => 'My tickets and requests', 'search' => 'Search', 'assets' => 'My objects', 'disruptions' => 'Disruptions'];

    public static function record(Request $request, ?Person $person, ?string $via): void
    {
        $page = self::PAGES[(string) $request->route()?->getName()] ?? null;
        // Alleen echte bezoekers: geen behandelaar die zijn eigen portaal bekijkt, geen herladen van een deel
        if (! $page || ! $person || $via || ! $request->isMethod('GET') || $request->header('X-Inertia-Partial-Data')) {
            return;
        }
        // Alleen als de omgeving het heeft aangezet (Verantwoord datagebruik), standaard uit
        if (! (SettingsSchema::values('verantwoord-datagebruik')['portal_visits_enabled'] ?? false)) {
            return;
        }
        try {
            DB::table('portal_visits')->upsert(
                [['date' => now()->toDateString(), 'person_id' => $person->id, 'organisation_id' => $person->organisation_id,
                    'location_id' => $person->location_id, 'page' => $page, 'views' => 1]],
                ['date', 'person_id', 'page'],
                ['views' => DB::raw('portal_visits.views + 1')],
            );
        } catch (Throwable $e) {
            Log::warning('Portaalbezoek niet vastgelegd: '.$e->getMessage());
        }
    }
}
