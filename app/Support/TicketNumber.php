<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Meldingnummers volgens het ingestelde formaat, bv. "{YY} {MM} {DD} {###}" → "26 11 23 001".
 */
class TicketNumber
{
    /** Engelse brontekst; vertaald via tokens(). */
    public const TOKENS = [
        '{YYYY}' => 'Year (2026)',
        '{YY}' => 'Year (26)',
        '{MM}' => 'Month (11)',
        '{DD}' => 'Day (23)',
        '{###}' => 'Sequence number (number of # = number of digits)',
    ];

    /** @return array<string, string> bouwsteen => vertaald label */
    public static function tokens(): array
    {
        return array_map(fn (string $label) => __($label), self::TOKENS);
    }

    /**
     * Zoekpatroon (regex) voor nummers in dit formaat, bv. in het onderwerp van een mail.
     * Spaties mogen ontbreken; het volgnummer mag langer zijn dan het aantal # (na veel meldingen).
     */
    public static function pattern(string $format): string
    {
        $parts = preg_split('/(\{YYYY\}|\{YY\}|\{MM\}|\{DD\}|\{#+\})/', $format, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $re = '';
        foreach ($parts as $part) {
            $re .= match (true) {
                $part === '{YYYY}' => '\d{4}',
                in_array($part, ['{YY}', '{MM}', '{DD}'], true) => '\d{2}',
                (bool) preg_match('/^\{(#+)\}$/', $part, $m) => '\d{'.strlen($m[1]).',}',
                default => implode('\s*', array_map(fn ($c) => preg_quote($c, '/'), preg_split('/\s+/', $part))),
            };
        }

        return '/(?<![A-Za-z0-9])('.$re.')(?![A-Za-z0-9])/i';
    }

    public static function format(string $format, int $sequence, ?CarbonInterface $date = null): string
    {
        $date ??= now();
        $out = strtr($format, [
            '{YYYY}' => $date->format('Y'),
            '{YY}' => $date->format('y'),
            '{MM}' => $date->format('m'),
            '{DD}' => $date->format('d'),
        ]);

        return preg_replace_callback('/\{(#+)\}/', fn ($m) => str_pad((string) $sequence, strlen($m[1]), '0', STR_PAD_LEFT), $out);
    }

    /** Volgende meldingnummer reserveren (atomair, met dag/maand/jaar-reset volgens instelling). */
    public static function next(?CarbonInterface $date = null): string
    {
        $date ??= now();
        $cfg = Setting::get('tickets.numbering', ['format' => '{YY} {MM} {DD} {###}', 'reset' => 'daily']);
        $scope = match ($cfg['reset'] ?? 'daily') {
            'daily' => $date->format('Ymd'),
            'monthly' => $date->format('Ym'),
            'yearly' => $date->format('Y'),
            default => 'all',
        };

        $last = DB::selectOne(
            'INSERT INTO ticket_sequences (scope, last) VALUES (?, 1)
             ON CONFLICT (scope) DO UPDATE SET last = ticket_sequences.last + 1
             RETURNING last',
            [$scope]
        )->last;

        $number = self::format($cfg['format'], (int) $last, $date);

        // Vangnet: formaat zonder datum + reset kan dubbel opleveren → doorschuiven
        while (Ticket::where('number', $number)->exists()) {
            $last = DB::selectOne('UPDATE ticket_sequences SET last = last + 1 WHERE scope = ? RETURNING last', [$scope])->last;
            $number = self::format($cfg['format'], (int) $last, $date);
        }

        return $number;
    }

    public static function preview(): string
    {
        $cfg = Setting::get('tickets.numbering', ['format' => '{YY} {MM} {DD} {###}']);

        return self::format($cfg['format'], 1);
    }
}
