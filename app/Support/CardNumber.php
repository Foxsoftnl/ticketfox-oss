<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Instelbare nummering voor wijzigingen, activiteiten, problemen, taken en afspraken, met dezelfde bouwstenen als meldingen
 * ({YYYY} {YY} {MM} {DD} {###}). Bestaande nummers blijven staan; een nieuw formaat geldt voor nieuwe kaarten. Het
 * volgnummer groeit vanzelf door als het meer cijfers nodig heeft dan het aantal #.
 */
class CardNumber
{
    /** type => [instelling, standaardformaat, standaardreset, tabel, titel (Engelse brontekst, vertaald bij tonen), pagina in Instellingen] */
    public const TYPES = [
        'changes' => ['changes.numbering', 'W{YY}{MM} {###}', 'monthly', 'changes', 'Change numbers', 'wijzigingen-nummering'],
        'activities' => ['activities.numbering', 'A{YY}{MM} {###}', 'monthly', 'change_activities', 'Activity numbers', 'activiteiten-nummering'],
        'problems' => ['problems.numbering', 'P{YY}{MM} {###}', 'monthly', 'problems', 'Problem numbers', 'problemen-nummering'],
        'tasks' => ['tasks.numbering', 'T{YY}{MM} {###}', 'monthly', 'tasks', 'Task numbers', 'taken-nummering'],
        'appointments' => ['appointments.numbering', 'AP{YY}{MM} {####}', 'monthly', 'appointments', 'Appointment numbers', 'afspraken-nummering'],
    ];

    /** @return array{format: string, reset: string} */
    public static function config(string $type): array
    {
        [$key, $format, $reset] = self::TYPES[$type];
        $cfg = (array) Setting::get($key, []);

        return ['format' => (string) ($cfg['format'] ?? $format) ?: $format, 'reset' => (string) ($cfg['reset'] ?? $reset) ?: $reset];
    }

    public static function setting(string $type): string
    {
        return self::TYPES[$type][0];
    }

    /** Type bij een instellingenpagina (bv. "wijzigingen-nummering" → changes), of null. */
    public static function typeForPage(string $page): ?string
    {
        foreach (self::TYPES as $type => $def) {
            if ($def[5] === $page) {
                return $type;
            }
        }

        return null;
    }

    /** Volgende nummer reserveren (atomair; reset per dag/maand/jaar volgens de instelling). */
    public static function next(string $type, ?CarbonInterface $date = null): string
    {
        $date ??= now();
        $cfg = self::config($type);
        $table = self::TYPES[$type][3];
        $scope = $type.':'.match ($cfg['reset']) {
            'daily' => $date->format('Ymd'),
            'monthly' => $date->format('Ym'),
            'yearly' => $date->format('Y'),
            default => 'all',
        };
        $bump = fn () => (int) DB::selectOne(
            'INSERT INTO ticket_sequences (scope, last) VALUES (?, 1)
             ON CONFLICT (scope) DO UPDATE SET last = ticket_sequences.last + 1
             RETURNING last',
            [$scope]
        )->last;

        $number = TicketNumber::format($cfg['format'], $bump(), $date);
        // Bestaat al (nummers van vóór deze instelling, of formaat zonder datum met reset): doorschuiven
        while (DB::table($table)->where('number', $number)->exists()) {
            $number = TicketNumber::format($cfg['format'], $bump(), $date);
        }

        return $number;
    }

    /**
     * Zoekpatroon voor nummers van dit type, alleen in het ingestelde formaat (met 3 of meer cijfers waar ### staat).
     * Na het wijzigen van de nummering worden oude nummers niet meer herkend in teksten en mail; zoeken op het volledige
     * nummer blijft werken.
     *
     * @return list<string>
     */
    public static function patterns(string $type): array
    {
        return [TicketNumber::pattern(self::config($type)['format'])];
    }
}
