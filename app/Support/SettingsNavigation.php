<?php

namespace App\Support;

use App\Models\LookupValue;

/**
 * Boomstructuur van de systeeminstellingen, met submenu's:
 *   Functionele instellingen → pagina's (+ submenu Algemene opzoeklijsten)
 *   Module-instellingen → Meldingenbeheer → pagina's (+ submenu Opzoeklijsten), Takenbord, Planbord, …
 *
 * Knoop = groep ['key','title','items' => […]] of pagina ['key','title','icon','type','permission','keywords', …].
 */
class SettingsNavigation
{
    /** @return list<array<string, mixed>> */
    public static function tree(): array
    {
        $lookups = fn (string $module, string $permission) => collect(LookupValue::LISTS)
            ->filter(fn ($l) => $l['module'] === $module)
            ->map(fn ($l, $key) => self::page('opzoeklijst-'.str_replace('_', '-', $key), __($l['label']), 'list', 'lookups', $permission, 'opzoeklijst keuzelijst '.$l['label'], ['list' => $key]))
            ->values()->all();

        return [
            self::group('functioneel', __('Functional settings'), [
                self::page('algemeen', __('General'), 'settings', 'form', 'admin.settings', 'bedrijfsnaam eigen organisatie rapport naamweergave voornaam achternaam'),
                self::page('functies', __('Features (on/off)'), 'modules', 'schema', 'admin.modules', 'functies modules aan uit uitzetten wijzigingen problemen kennis kennissysteem asset management objecten'),
                self::page('huisstijl', __('Look & feel (branding)'), 'palette', 'branding', 'admin.branding', 'kleur logo thema branding huisstijl inlogscherm welkom'),
                self::page('inloggen', __('Login settings'), 'permission', 'schema', 'admin.login', 'inloggen wachtwoord tweestapsverificatie 2fa sessie uitloggen blokkeren beveiliging'),
                self::page('e-mail', __('Email settings'), 'mail', 'schema', 'admin.mail', 'mail afzender domeinen omleiden test'),
                self::page('land-en-taal', __('Country and language'), 'globe', 'schema', 'admin.settings', 'taal tijdzone week werktijden werkdagen kantooruren'),
                self::page('aanmelderblok', __('Requester block'), 'users', 'caller-block', 'admin.persons', 'aanmelder melding velden telefoon e-mail nummer organisatie bewerkbaar profielfoto avatar initialen'),
                self::page('verantwoord-datagebruik', __('Responsible data use'), 'shield', 'schema', 'admin.privacy', 'avg privacy anonimiseren bewaartermijn bijlagen bestandstypen'),
                self::page('dataopslag', __('Data storage dashboard'), 'shield', 'storage', 'admin.privacy', 'opslag bijlagen e-mails ruimte avg bewaartermijn anonimiseren dashboard'),
                self::page('takennotificaties', __('Task notifications'), 'bell', 'schema', 'admin.settings', 'notificaties belletje browser'),
                self::page('mobiel', __('Mobile app'), 'smartphone', 'schema', 'admin.mobile', 'mobiel app telefoon tablet pwa pincode gedeeld apparaat scannen assets aanmaken'),
                self::page('servicewindows', __('Service window management'), 'planning', 'schema', 'admin.settings', 'servicewindow onderhoud venster'),
                self::page('overzetten', __('Export / import configuration'), 'settings', 'transfer', 'admin.transfer', 'exporteren importeren overzetten delen klant categorieën opzoeklijsten matrix inrichting kopiëren'),
                self::page('omgeving-exporteren', __('Export environment'), 'download', 'environment-export', 'admin.environment_export', 'exporteren verhuizen back-up selfhosted eigen server overstappen alles'),
                self::group('algemene-opzoeklijsten', __('General lookup lists'), $lookups('general', 'admin.settings')),
            ]),
            self::group('modules', __('Module settings'), [
                self::group('meldingenbeheer', __('Ticket management'), [
                    self::page('meldingen-algemeen', __('General'), 'ticket', 'form', 'tickets.settings', 'streefdatum on hold sla escalatie reden major extern nummer'),
                    self::page('meldingen-eerstelijns', __('First-line tickets'), 'ticket', 'ticket-fields', 'tickets.settings', 'velden zichtbaar verplicht gereed afmelden behandelaar automatisch bestede tijd eerstelijns', ['line' => 1]),
                    self::page('meldingen-tweedelijns', __('Second-line tickets'), 'ticket', 'ticket-fields', 'tickets.settings', 'velden zichtbaar verplicht gereed afmelden behandelaar automatisch bestede tijd tweedelijns', ['line' => 2]),
                    self::page('meldingen-deelmeldingen', __('Sub-tickets'), 'ticket', 'schema', 'tickets.settings', 'deelmelding deelmeldingen doorlooptijd opsplitsen'),
                    self::page('meldingen-nummering', __('Numbering'), 'hash', 'numbering', 'tickets.settings', 'meldingnummer volgnummer formaat'),
                    self::page('prioriteitenmatrix', __('Priority matrix'), 'grid', 'matrix', 'tickets.settings', 'impact urgentie prioriteit doorlooptijd sla'),
                    self::page('categorieen', __('Categories and subcategories'), 'tree', 'categories', 'tickets.settings', 'categorie subcategorie standaard behandelaarsgroep bak automatisch toewijzen'),
                    self::group('meldingen-opzoeklijsten', __('Lookup lists'), $lookups('tickets', 'tickets.settings')),
                ]),
                self::group('wijzigingsbeheer', __('Change management'), [
                    self::page('wijzigingen-algemeen', __('General'), 'change', 'schema', 'changes.settings', 'wijziging bestede tijd tijdregistratie kosten begroting evaluatie coördinator behandelaarsgroep goedkeuren fasen autorisatie afwijzen activiteiten'),
                    self::page('wijzigingen-velden', __('Fields'), 'change', 'change-fields', 'changes.settings', 'wijziging activiteit velden zichtbaar verplicht verbergen eenvoudig uitgebreid sluiten afronden bestede tijd kosten'),
                    self::page('wijzigingen-nummering', __('Change numbering'), 'hash', 'numbering', 'changes.settings', 'wijzigingnummer volgnummer formaat nummering'),
                    self::page('activiteiten-nummering', __('Activity numbering'), 'hash', 'numbering', 'changes.settings', 'activiteitnummer volgnummer formaat nummering'),
                    self::group('wijzigingen-opzoeklijsten', __('Lookup lists'), $lookups('changes', 'changes.settings')),
                ]),
                self::group('probleembeheer', __('Problem management'), [
                    self::page('problemen-nummering', __('Numbering'), 'hash', 'numbering', 'problems.settings', 'probleemnummer volgnummer formaat nummering'),
                    self::group('problemen-opzoeklijsten', __('Lookup lists'), $lookups('problems', 'problems.settings')),
                ]),
                self::group('takenbeheer', __('Tasks'), [
                    self::page('taken-algemeen', __('General'), 'task', 'schema', 'tasks.settings', 'taken taak operationeel beheer reeks takenreeks vooruit plannen bestede tijd tijdregistratie gereed overgeslagen afwijking reden verplicht'),
                    self::page('taken-nummering', __('Numbering'), 'hash', 'numbering', 'tasks.settings', 'taaknummer volgnummer formaat nummering'),
                    self::group('taken-opzoeklijsten', __('Lookup lists'), $lookups('tasks', 'tasks.settings')),
                ]),
                self::group('asset-management', __('Asset management'), [
                    self::page('assets-algemeen', __('General'), 'asset', 'schema', 'assets.settings', 'asset middel status automatisch operationeel storing'),
                ]),
                self::group('contractbeheer', __('Contract management'), [
                    self::page('contracten', __('General'), 'contract', 'schema', 'contracts.settings', 'contract contracten herinnering verlopen einddatum opzegtermijn verlengen'),
                    self::page('overeenkomsten', __('Agreements'), 'contract', 'schema', 'contracts.settings', 'overeenkomst bruikleen leenlaptop ondertekenen uitreiken innemen assetsoort verplicht waarschuwen sjabloon'),
                    self::group('contracten-opzoeklijsten', __('Lookup lists'), $lookups('contracts', 'contracts.settings')),
                ]),
                self::group('kennisbeheer', __('Knowledge management (settings)'), [
                    self::page('kennis-algemeen', __('General'), 'knowledge', 'schema', 'knowledge.settings', 'kennisitem kennis nummering voorvoegsel nummer status controle gemarkeerd verouderd'),
                ]),
                self::group('selfserviceportal-groep', __('Self-service portal (settings group)'), [
                    self::page('selfserviceportal', __('General'), 'globe', 'schema', 'portal.settings', 'ssp selfservice portaal aanmelders inloggen melden website'),
                    self::page('portaal-zoektermen', __('Search terms'), 'search', 'search-terms', 'portal.settings', 'zoektermen zoeken portaal statistiek kennisitems zonder resultaat'),
                ]),
                self::group('ondersteunende-bestanden', __('Supporting files'), [
                    self::page('personen', __('Persons'), 'users', 'persons', 'admin.persons', 'personeelsnummer klantnummer nummering automatisch volgnummer cijfers naamweergave voornaam achternaam velden zichtbaar verplicht e-mail uniek standaard soort taal selfserviceportaal toegang mijn aanvragen objecten vrije velden privé contract'),
                ]),
                self::group('takenbord', __('Task board'), [
                    self::page('takenbord', __('General'), 'taskboard', 'schema', 'tickets.settings', 'takenbord gereedgemelde'),
                ]),
                self::group('planbord-groep', __('Planner'), [
                    self::page('planbord', __('General'), 'planning', 'planning', 'planning.settings', 'planbord standaarddagindeling dienst werkdagen zichtbare tijd gereedgemelde rooster'),
                    self::page('afspraken-nummering', __('Appointment numbering'), 'hash', 'numbering', 'planning.settings', 'afspraaknummer volgnummer formaat nummering'),
                ]),
            ]),
        ];
    }

    protected static function group(string $key, string $title, array $items): array
    {
        return ['key' => $key, 'title' => $title, 'items' => $items];
    }

    protected static function page(string $key, string $title, string $icon, string $type, string $permission, string $keywords, array $extra = []): array
    {
        return ['key' => $key, 'title' => $title, 'icon' => $icon, 'type' => $type, 'permission' => $permission, 'keywords' => $keywords] + $extra;
    }

    /** Alle pagina's (plat), met de titel van de groep waar ze direct onder staan. @return list<array<string, mixed>> */
    public static function pages(?array $nodes = null, ?string $groupTitle = null): array
    {
        $out = [];
        foreach ($nodes ?? self::tree() as $node) {
            if (isset($node['items'])) {
                array_push($out, ...self::pages($node['items'], $node['title']));
            } else {
                $out[] = $node + ['group' => $groupTitle];
            }
        }

        return $out;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $key): ?array
    {
        return collect(self::pages())->firstWhere('key', $key);
    }

    /** Boom gefilterd op rechten (lege groepen verdwijnen). */
    public static function filtered(callable $allowed, ?array $nodes = null): array
    {
        $out = [];
        foreach ($nodes ?? self::tree() as $node) {
            if (isset($node['items'])) {
                $items = self::filtered($allowed, $node['items']);
                if ($items) {
                    $out[] = [...$node, 'items' => $items];
                }
            } elseif ($allowed($node) && ! Modules::blocksUrl('instellingen/'.$node['key'])) {
                $out[] = $node;
            }
        }

        return $out;
    }
}
