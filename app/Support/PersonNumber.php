<?php

namespace App\Support;

use App\Models\Person;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Automatische personeels-/klantnummers, bv. formaat "{#######}" → "0000042", of "K{#####}" → "K00042".
 */
class PersonNumber
{
    public const DEFAULT = ['enabled' => false, 'format' => '{#######}', 'next' => 1];

    public static function config(): array
    {
        return array_merge(self::DEFAULT, Setting::get('persons.numbering', []) ?? []);
    }

    public static function enabled(): bool
    {
        return (bool) self::config()['enabled'];
    }

    public static function format(string $format, int $n): string
    {
        return preg_replace_callback('/\{(#+)\}/', fn ($m) => str_pad((string) $n, strlen($m[1]), '0', STR_PAD_LEFT), $format);
    }

    /** Volgende vrije nummer reserveren (veilig bij gelijktijdig aanmaken). */
    public static function next(): string
    {
        return DB::transaction(function () {
            DB::table('settings')->where('key', 'persons.numbering')->lockForUpdate()->first();
            $cfg = self::config();
            $n = max(1, (int) $cfg['next']);

            do {
                $number = self::format($cfg['format'], $n++);
            } while (Person::query()->whereRaw('lower(number) = ?', [mb_strtolower($number)])->exists());

            Setting::put('persons.numbering', array_merge($cfg, ['next' => $n]));

            return $number;
        });
    }

    /** Personen zonder nummer alsnog een nummer geven (oudste eerst). Geeft het aantal terug. */
    public static function backfill(): int
    {
        if (! self::enabled()) {
            return 0;
        }
        $count = 0;
        Person::query()->where(fn ($q) => $q->whereNull('number')->orWhere('number', ''))->orderBy('id')->select('id')
            ->each(function (Person $p) use (&$count) {
                Person::whereKey($p->id)->update(['number' => self::next()]);
                $count++;
            });

        return $count;
    }
}
