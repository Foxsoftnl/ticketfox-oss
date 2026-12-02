<?php

namespace App\Support;

use App\Models\Person;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Welke taal iemand te zien krijgt.
 *
 * De organisatie kiest een hoofdtaal en welke talen beschikbaar zijn (Instellingen → Land en taal). Daarbinnen:
 *   1. behandelaar: eigen keuze in het profiel
 *   2. persoon in de selfserviceportal: taal op de persoonskaart (kiest hij zelf in het portaal)
 *   3. niet ingelogd: keuze in deze sessie, anders de taal van de browser
 *   4. anders de hoofdtaal
 *
 * Brontekst in de code is Engels; andere talen staan in lang/<taal>.json (zie docs/VERTALEN.md).
 */
class Locales
{
    /** Talen waarvoor TicketFox een vertaling heeft, met de naam in die taal zelf (zo herkent iedereen de eigen taal). */
    public const SUPPORTED = ['nl' => 'Nederlands', 'en' => 'English'];

    public const SESSION_KEY = 'locale';

    /** @var array<string, true> omgevingen waarvan vaststaat dat de settings-tabel bestaat */
    protected static array $hasSettings = [];

    public static function isSupported(?string $locale): bool
    {
        return $locale !== null && isset(self::SUPPORTED[$locale]);
    }

    /**
     * Taal van de installatie (APP_LOCALE), zoals die bij het opstarten was. config('app.locale') zelf verandert per
     * verzoek (app()->setLocale()), daarom bewaart AppServiceProvider de oorspronkelijke waarde.
     */
    public static function installDefault(): string
    {
        $locale = config('app.install_locale') ?? config('app.locale');

        return self::isSupported($locale) ? $locale : 'nl';
    }

    /**
     * Hoofdtaal van de organisatie. Leest de instelling rechtstreeks (niet via SettingsSchema, dat zelf vertaalt en
     * deze methode weer nodig heeft) en werkt ook in een migratie waarin de settings-tabel nog niet bestaat of leeg is:
     * dan de taal van de installatie.
     */
    public static function default(): string
    {
        if (! tenant()) {
            return self::installDefault();
        }

        return self::settingLanguage() ?? self::installDefault();
    }

    /** Gekozen hoofdtaal in de instellingen van deze omgeving, of null (nog niet gekozen / geen settings-tabel). */
    public static function settingLanguage(): ?string
    {
        $language = self::localeSettings()['language'] ?? null;

        return is_string($language) && self::isSupported($language) ? $language : null;
    }

    /**
     * Instelling locale.settings, of leeg als de settings-tabel (nog) niet bestaat. Eerst kijken of de tabel er is in
     * plaats van een fout af te vangen: in PostgreSQL breekt een mislukte query de lopende (migratie)transactie af.
     *
     * @return array<string, mixed>
     */
    protected static function localeSettings(): array
    {
        $key = (string) tenant('id');
        if (! isset(self::$hasSettings[$key])) {
            if (! Schema::hasTable('settings')) {
                return [];
            }
            self::$hasSettings[$key] = true;
        }

        return (array) (Setting::get('locale.settings', []) ?? []);
    }

    /**
     * Talen die de organisatie aanbiedt (hoofdtaal altijd eerst).
     *
     * @return list<string>
     */
    public static function available(): array
    {
        $default = self::default();
        if (! tenant()) {
            return [$default];
        }
        $chosen = (array) (self::localeSettings()['languages'] ?? []);
        $extra = array_values(array_filter($chosen, fn ($l) => is_string($l) && $l !== $default && self::isSupported($l)));

        return [$default, ...$extra];
    }

    /** Geeft $locale terug als de organisatie die aanbiedt, anders null. */
    public static function allowed(?string $locale): ?string
    {
        return $locale !== null && in_array($locale, self::available(), true) ? $locale : null;
    }

    /** Taal voor dit verzoek. */
    public static function forRequest(Request $request): string
    {
        $user = Auth::guard('web')->user();
        if ($user instanceof User) {
            return self::allowed($user->preference('language')) ?? self::default();
        }

        if (tenant()) {
            $person = Auth::guard('portal')->user();
            if ($person instanceof Person) {
                return self::allowed($person->language) ?? self::default();
            }
        }

        if ($request->hasSession() && ($chosen = self::allowed($request->session()->get(self::SESSION_KEY)))) {
            return $chosen;
        }

        return self::fromBrowser($request) ?? self::default();
    }

    /** Taal voor mail of andere berichten aan een persoon. */
    public static function forPerson(?Person $person): string
    {
        return self::allowed($person?->language) ?? self::default();
    }

    /** Taal voor berichten aan een behandelaar (meldingen, uitnodigingen). */
    public static function forUser(?User $user): string
    {
        return self::allowed($user?->preference('language')) ?? self::default();
    }

    /** Eerste taal uit Accept-Language die de organisatie aanbiedt. */
    public static function fromBrowser(Request $request): ?string
    {
        foreach ($request->getLanguages() as $language) {
            if ($found = self::allowed(strtolower(substr($language, 0, 2)))) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Keuzelijst voor de taalkiezer; leeg als er maar één taal is (dan toont het scherm geen keuze).
     *
     * @return list<array{value: string, label: string}>
     */
    public static function choices(): array
    {
        $available = self::available();
        if (count($available) < 2) {
            return [];
        }

        return array_map(fn ($l) => ['value' => $l, 'label' => self::SUPPORTED[$l]], $available);
    }

    /** @return list<array{value: string, label: string}> */
    public static function supportedOptions(): array
    {
        return array_map(fn ($l, $name) => ['value' => $l, 'label' => $name], array_keys(self::SUPPORTED), self::SUPPORTED);
    }
}
