<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Naamweergave instelbaar: "Jansen, Eva" (achternaam eerst) of "Eva Jansen".
 * Overal dezelfde functie gebruiken (personen, behandelaars, aanmelders, vermeldingen).
 */
class Names
{
    /** Engelse brontekst; vertaald bij tonen met __(). */
    public const FORMATS = [
        'last_first' => 'Last name, First name (Jansen, Eva)',
        'first_last' => 'First name Last name (Eva Jansen)',
    ];

    public static function format(?string $first, ?string $prefix, ?string $last): string
    {
        $first = trim((string) $first);
        $prefix = trim((string) $prefix);
        $last = trim((string) $last);

        if ((Setting::get('general', [])['name_format'] ?? 'last_first') === 'first_last') {
            return trim(implode(' ', array_filter([$first, $prefix, $last])));
        }
        $surname = trim(($prefix ? $prefix.' ' : '').$last);

        return $first !== '' ? ($surname !== '' ? "{$surname}, {$first}" : $first) : $surname;
    }
}
