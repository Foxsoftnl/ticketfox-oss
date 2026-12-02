<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Functies aan/uit per omgeving (Instellingen → Functies): Wijzigingsbeheer, Probleembeheer, Kennissysteem,
 * Asset Management. Een uitgeschakelde functie is volledig weg: geen rechten, geen menu's/knoppen/velden,
 * niet in zoeken of het portaal, en elk adres ervan geeft "niet gevonden". Gegevens blijven bewaard,
 * zodat alles terugkomt als de functie weer aan gaat.
 */
class Modules
{
    /**
     * @var array<string, array{label: string, default?: bool, permissions: string, paths: list<string>}>
     *                                                                                                    permissions = voorvoegsel van de rechten (Permissions::catalog), paths = adressen (request()->is())
     */
    /** label = Engelse brontekst, vertaald bij tonen met __(). */
    public const ALL = [
        'changes' => [
            'label' => 'Change management',
            'permissions' => 'changes.',
            'paths' => ['wijzigingen', 'wijzigingen/*', 'activiteiten', 'activiteiten/*', 'wijzigingsagenda', 'wijzigingsagenda/*',
                'wijzigingssjablonen', 'wijzigingssjablonen/*', 'portaal/wijzigingen/*', 'instellingen/wijzigingen-*'],
        ],
        'problems' => [
            'label' => 'Problem management',
            'permissions' => 'problems.',
            'paths' => ['problemen', 'problemen/*'],
        ],
        'knowledge' => [
            'label' => 'Knowledge base (module)',
            'permissions' => 'knowledge.',
            'paths' => ['kennis', 'kennis/*', 'nieuws/*', 'portaal/kennis', 'portaal/kennis/*', 'portaal/nieuws', 'instellingen/kennis-*'],
        ],
        'assets' => [
            'label' => 'Asset management',
            'permissions' => 'assets.',
            'paths' => ['assets', 'assets/*', 'portaal/objecten', 'instellingen/assets-*'],
        ],
        // Nieuwe functies staan standaard uit ('default' => false): na een update verschijnt er niets wat de klant niet zelf aanzet
        'contracts' => [
            'label' => 'Contract management',
            'default' => false,
            'permissions' => 'contracts.',
            'paths' => ['contracten', 'contracten/*', 'instellingen/contracten', 'instellingen/opzoeklijst-contract-*', 'instellingen/overeenkomsten', 'overeenkomsten', 'overeenkomsten/*', 'overeenkomstsjablonen', 'overeenkomstsjablonen/*', 'portaal/overeenkomsten', 'portaal/overeenkomsten/*'],
        ],
        'tasks' => [
            'label' => 'Tasks',
            'default' => false,
            'permissions' => 'tasks.',
            'paths' => ['taken', 'taken/*', 'takenreeksen', 'takenreeksen/*', 'instellingen/taken-*', 'instellingen/opzoeklijst-task-*'],
        ],
        'mobile' => [
            'label' => 'Mobile app',
            'permissions' => 'mobile.',
            'paths' => ['m', 'm/*', 'weergave/mobiel', 'start', 'instellingen/mobiel'],
        ],
        'portal' => [
            'label' => 'Self-service portal',
            'permissions' => 'portal.',
            'paths' => ['portaaldiensten', 'portaaldiensten/*', 'portaaldesigner', 'portaaldesigner/*', 'instellingen/selfserviceportal', 'instellingen/portaal-*',
                'personen/*/inloglink', 'sso/portaal/*'],
        ],
    ];

    /** Adressen die bij een uitgeschakelde functie naar het (behandelaars)inlogscherm gaan i.p.v. "niet gevonden". */
    public const REDIRECTS = ['portal' => ['portaal', 'portaal/*']];

    public const SETTING = 'modules.enabled';

    /** @var array<string, array<string, bool>> per omgeving, één keer per verzoek gelezen */
    protected static array $cache = [];

    public static function enabled(string $module): bool
    {
        return self::states()[$module] ?? (self::ALL[$module]['default'] ?? true);
    }

    /** Standaardstand van een functie als de omgeving hem nog nooit heeft ingesteld. */
    public static function default(string $module): bool
    {
        return (bool) (self::ALL[$module]['default'] ?? true);
    }

    /** @return array<string, bool> */
    public static function states(): array
    {
        if (! function_exists('tenant') || ! tenant()) {
            return collect(self::ALL)->map(fn ($m) => (bool) ($m['default'] ?? true))->all();
        }

        // Rechtstreeks de instelling lezen (niet via het volledige instellingenschema: dat doet veel query's)
        if (! isset(self::$cache[$id = (string) tenant('id')])) {
            $saved = (array) Setting::get(self::SETTING, []);
            self::$cache[$id] = collect(self::ALL)->mapWithKeys(fn ($m, $key) => [$key => (bool) ($saved[$key] ?? ($m['default'] ?? true))])->all();
        }

        return self::$cache[$id];
    }

    /** Na wijzigen van de instelling (en tussen tests) opnieuw lezen. */
    public static function flush(): void
    {
        self::$cache = [];
    }

    /** @return list<string> uitgeschakelde functies */
    public static function disabled(): array
    {
        return array_keys(array_filter(self::states(), fn ($on) => ! $on));
    }

    /** Hoort dit recht (bv. "assets.type.3") bij een uitgeschakelde functie? */
    public static function blocksPermission(string $item): bool
    {
        foreach (self::disabled() as $module) {
            if (str_starts_with($item, self::ALL[$module]['permissions'])) {
                return true;
            }
        }

        return false;
    }

    /** Uitgeschakelde functie waarvan dit adres naar het inlogscherm moet (of null). */
    public static function redirectingPath(Request $request): ?string
    {
        foreach (self::disabled() as $module) {
            if (isset(self::REDIRECTS[$module]) && $request->is(...self::REDIRECTS[$module])) {
                return $module;
            }
        }

        return null;
    }

    /** Is dit pad (zonder / vooraan, bv. "instellingen/selfserviceportal") van een uitgeschakelde functie? */
    public static function blocksUrl(string $path): bool
    {
        foreach (self::disabled() as $module) {
            foreach ([...self::ALL[$module]['paths'], ...(self::REDIRECTS[$module] ?? [])] as $pattern) {
                if (Str::is($pattern, ltrim($path, '/'))) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Uitgeschakelde functie waar dit adres bij hoort (of null). */
    public static function blockingPath(Request $request): ?string
    {
        foreach (self::disabled() as $module) {
            if ($request->is(...self::ALL[$module]['paths'])) {
                return $module;
            }
        }

        return null;
    }
}
