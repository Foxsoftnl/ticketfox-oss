<?php

namespace App\Http\Middleware;

use App\Http\Controllers\SettingsController;
use App\Models\LookupValue;
use App\Models\Setting;
use App\Models\User;
use App\Support\CompanyName;
use App\Support\Locales;
use App\Support\LoginBranding;
use App\Support\Modules;
use App\Support\PlatformSettings;
use App\Support\SettingsSchema;
use App\Support\Terminology;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Taal van deze pagina en de keuze die de organisatie aanbiedt (leeg = maar één taal, geen taalkiezer)
            'locale' => fn () => app()->getLocale(),
            'languages' => fn () => tenant() ? Locales::choices() : [],
            'auth' => [
                // Alleen behandelaars; in de selfserviceportal is de ingelogde een persoon (die gegevens deelt het portaal zelf)
                'user' => $request->user() instanceof User ? $request->user() : null,
                // Voor een persoonlijke begroeting ("Welkom Eva"), los van de naamweergave
                'first_name' => $request->user() instanceof User ? ($request->user()->person?->first_name ?: $request->user()->name) : null,
            ],
            'preferences' => $request->user() instanceof User ? [
                'rail' => $request->user()->preference('rail', User::DEFAULT_RAIL),
                'rail_expanded' => (bool) $request->user()->preference('rail_expanded', false),
                'shortcuts' => $request->user()->preference('shortcuts', []),
                'workspace' => $request->user()->preference('workspace'),
                'standard_texts' => $request->user()->preference('standard_texts', []),
                'asset_view' => $request->user()->preference('asset_view', 'lijst'),
                'system_actions' => (bool) $request->user()->preference('system_actions', true),
                'compact' => (bool) $request->user()->preference('compact', false),
            ] : null,
            'tenant' => tenant() ? [
                'id' => tenant('id'),
                // Bedrijfsnaam uit Instellingen → Algemeen (anders de naam van de omgeving)
                'name' => CompanyName::get(),
                'mode' => tenant('mode'),
                'primary_color' => tenant('primary_color'),
                // Acceptatieomgeving: balk bovenin (kopie van productie, van wanneer)
                'acceptance' => tenant('kind') === 'acceptance' ? [
                    'refreshed_at' => tenant('refreshed_at')?->toIso8601String(),
                    // Eigen kleur: dan is de omgeving al herkenbaar en is de balk bovenin niet nodig
                    'own_color' => (bool) tenant('own_color'),
                ] : null,
                // Look & Feel: titel van de startpagina (anders de naam van de omgeving)
                'home_title' => Setting::get('branding.home_title') ?: CompanyName::get(),
                // Instellingen → Personen: naam van het nummerveld (bv. Klantnummer)
                'person_number_label' => Terminology::personNumber(),
            ] : null,
            // Inlogschermen (wachtwoord vergeten, tweestapsverificatie, …): eigen logo/foto van de omgeving
            'login' => fn () => tenant() && (! $request->user() && $request->is('login', 'forgot-password', 'reset-password/*', 'two-factor-challenge') || $request->is('wachtwoord-kiezen'))
                ? LoginBranding::shared() : null,
            // Wachtwoordbeleid (Instellingen → Inloggen): eisen tonen die afvinken tijdens het typen
            'passwordPolicy' => fn () => tenant() ? self::passwordPolicy() : null,
            // Actiebeheer "e-mail eerst tonen": mails die na het opslaan op de kaart moeten openen (eenmalig)
            // Tabbladen die na deze actie openen (bv. uitnodiging na aanmaken behandelaar)
            // Aangekondigd onderhoud (beheerportaal → Updates): widget op het dashboard en banner vanaf 30 min vooraf
            'maintenance' => fn () => tenant() && $request->user() instanceof User ? self::maintenanceForClient() : null,
            'openTabs' => fn () => $request->user() instanceof User && $request->hasSession() ? $request->session()->pull('open_tabs', []) : [],
            // Opzoeklijst "Reden voor archiveren" voor het archiveervenster (alle kaarten)
            'archiveReasons' => fn () => $request->user() instanceof User && tenant()
                ? LookupValue::query()->active()->where('list', 'archive_reasons')->orderBy('position')->orderBy('name')->get(['id', 'name'])
                    ->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all()
                : [],
            'mailReview' => fn () => $request->user() instanceof User && $request->hasSession() ? $request->session()->pull('mail_review', []) : [],
            'ui' => fn () => tenant() ? [
                // Look & Feel: eigen foto / voorletters / geen (oude instelling aanmelderblok blijft gelden tot opgeslagen)
                'avatars' => Setting::get('branding.avatars') ?: (SettingsController::callerBlock()['show_avatar'] ? 'auto' : 'off'),
                // Valuta (Instellingen → Land en taal): teken + voor of achter het bedrag
                // Instellingen → Algemeen → Gelijktijdig bewerken: laten zien wie dezelfde kaart open heeft
                'concurrent_warning' => (bool) ((Setting::get('general', []) ?? [])['concurrent_warning'] ?? true),
                'currency' => array_combine(['symbol', 'position'], explode('|', (string) (SettingsSchema::values('land-en-taal')['currency'] ?? '€|prefix')) + [1 => 'prefix']),
            ] : null,
            // Instellingen → Functies: welke functies aan staan (menu's, zijbalk, velden en knoppen verbergen)
            'modules' => fn () => Modules::states(),
            // Voor menu's/tegels: rechten per middelsoort tellen ook als "Asset Management" (de server controleert per soort)
            'permissions' => function () use ($request) {
                $user = $request->user();
                if (! $user instanceof User) {
                    return [];
                }
                $p = $user->permissions();
                foreach ($p as $item => $actions) {
                    if (str_starts_with($item, 'assets.type.')) {
                        $p['assets.assets'] = array_values(array_unique([...($p['assets.assets'] ?? []), ...$actions]));
                    }
                }

                return $p;
            },
            'flash' => [
                'replaced_tab' => fn () => $request->session()->get('replaced_tab'),
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                // Venster met uitleg en Sluiten (in plaats van een melding onderin): ['title' => …, 'message' => …]
                'notice' => fn () => $request->session()->get('notice'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /** @return array{min:int,mixed:bool,numbers:bool,symbols:bool,uncompromised:bool} */
    public static function passwordPolicy(): array
    {
        $c = SettingsSchema::values('inloggen');

        return ['min' => (int) $c['password_min'], 'mixed' => (bool) $c['password_mixed'], 'numbers' => (bool) $c['password_numbers'],
            'symbols' => (bool) $c['password_symbols'], 'uncompromised' => (bool) $c['password_uncompromised']];
    }

    /** Onderhoud zoals de browser het krijgt: zonder de lijst met IP-adressen. @return array<string, mixed>|null */
    public static function maintenanceForClient(): ?array
    {
        $m = self::maintenance();

        return $m ? array_diff_key($m, ['allowed_ips' => true]) + ['kind' => 'update', 'lock' => false] : null;
    }

    /** Aangekondigd onderhoud dat nog niet voorbij is (ook los opgevraagd door de banner, zie /onderhoud/status). @return array<string, mixed>|null */
    public static function maintenance(): ?array
    {
        $m = PlatformSettings::get('maintenance');
        if (empty($m['starts_at']) || empty($m['ends_at'])) {
            return null;
        }
        try {
            return now()->lt(Carbon::parse($m['ends_at'])) ? $m : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
