<?php

namespace App\Imports;

use Illuminate\Support\Carbon;

/** Celwaarden uit CSV/Excel omzetten (ja/nee, datums, getallen, keuzelijsten). */
class Values
{
    public const TRUE = ['1', 'ja', 'j', 'yes', 'y', 'true', 'waar', 'x', 'aan', 'on', '✓'];

    public const FALSE = ['0', 'nee', 'n', 'no', 'false', 'onwaar', 'uit', 'off', '-'];

    /** @return array{0: ?bool, 1: ?string} */
    public static function bool(string $v, string $label): array
    {
        $n = mb_strtolower(trim($v));

        return match (true) {
            in_array($n, self::TRUE, true) => [true, null],
            in_array($n, self::FALSE, true) => [false, null],
            default => [null, __(":label: ':value' is not yes/no.", ['label' => $label, 'value' => $v])],
        };
    }

    /** Datum als Y-m-d: 31-12-2026, 31/12/2026, 31.12.2026, 2026-12-31 of een Excel-datumgetal. @return array{0: ?string, 1: ?string} */
    public static function date(string $v, string $label, bool $withTime = false): array
    {
        $v = trim($v);
        $out = $withTime ? 'Y-m-d\TH:i' : 'Y-m-d';
        if (preg_match('/^\d{4,5}(\.\d+)?$/', $v) && (float) $v > 1000) {
            // Excel telt dagen vanaf 30-12-1899
            return [Carbon::create(1899, 12, 30)->addSeconds((int) round((float) $v * 86400))->format($out), null];
        }
        $formats = ['d-m-Y', 'j-n-Y', 'd/m/Y', 'j/n/Y', 'd.m.Y', 'Y-m-d', 'Y/m/d', 'd-m-y', 'j-n-y'];
        $time = ['', ' H:i', ' H:i:s', '\TH:i', '\TH:i:s'];
        foreach ($formats as $f) {
            foreach ($time as $t) {
                $d = \DateTime::createFromFormat('!'.$f.$t, $v);
                $errors = \DateTime::getLastErrors();
                if ($d && (! $errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                    return [Carbon::instance($d)->format($out), null];
                }
            }
        }

        return [null, __(":label: ':value' is not a valid date (use e.g. 31-12-2026).", ['label' => $label, 'value' => $v])];
    }

    /** @return array{0: int|float|null, 1: ?string} */
    public static function number(string $v, string $label): array
    {
        $n = str_replace([' ', "\u{a0}"], '', trim($v));
        // 1.234,5 (Nederlands) of 1,234.5 / 1234.5
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $n) || preg_match('/^-?\d+,\d+$/', $n)) {
            $n = str_replace(['.', ','], ['', '.'], $n);
        } else {
            $n = str_replace(',', '', $n);
        }

        return is_numeric($n) ? [$n + 0, null] : [null, __(":label: ':value' is not a number.", ['label' => $label, 'value' => $v])];
    }

    /**
     * Waarde uit een keuzelijst op waarde of omschrijving (hoofdletters maken niet uit).
     *
     * @param  list<array{value: string, label: string}>  $options
     * @return array{0: ?string, 1: ?string}
     */
    public static function option(string $v, array $options, string $label): array
    {
        $n = Lookups::norm($v);
        foreach ($options as $o) {
            if (Lookups::norm($o['label']) === $n || Lookups::norm((string) $o['value']) === $n) {
                return [(string) $o['value'], null];
            }
        }
        $choices = collect($options)->pluck('label')->filter()->take(8)->implode(', ');

        return [null, $choices
            ? __(":label: ':value' is not a valid choice (choose from: :choices).", ['label' => $label, 'value' => $v, 'choices' => $choices])
            : __(":label: ':value' is not a valid choice.", ['label' => $label, 'value' => $v])];
    }

    /** Waarde vergelijkbaar maken (database geeft soms 't'/1/true, datums met tijd). */
    public static function same(mixed $a, mixed $b): bool
    {
        return self::canon($a) === self::canon($b);
    }

    public static function canon(mixed $v): string
    {
        return match (true) {
            $v === null => '',
            is_bool($v) => $v ? '1' : '0',
            is_array($v) => (string) json_encode($v),
            $v instanceof \DateTimeInterface => $v->format('Y-m-d H:i:s'),
            default => preg_replace('/ 00:00:00$/', '', (string) $v),
        };
    }

    /** Leesbare waarde voor het voorbeeld en de resultaten. */
    public static function display(mixed $v): ?string
    {
        return match (true) {
            $v === null || $v === '' => null,
            is_bool($v) => $v ? __('Yes') : __('No'),
            $v instanceof \DateTimeInterface => $v->format('d-m-Y'),
            is_array($v) => json_encode($v, JSON_UNESCAPED_UNICODE),
            default => (string) $v,
        };
    }
}
