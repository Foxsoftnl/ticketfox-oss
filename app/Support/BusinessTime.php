<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Rekenen in werktijd (standaard ma–vr 08:30–17:00, instelbaar via Instellingen → Land en taal).
 * Een doorlooptijd van 480 minuten = één werkdag.
 */
class BusinessTime
{
    public static function config(): array
    {
        // Werktijden komen uit Instellingen → Land en taal
        $l = SettingsSchema::values('land-en-taal');

        return [
            'start' => $l['work_start'] ?? '08:30',
            'end' => $l['work_end'] ?? '17:00',
            'days' => array_map('intval', $l['work_days'] ?? [1, 2, 3, 4, 5]),
            'closed' => self::closedDates($l),
        ];
    }

    /** @var array<string, array<string, string>> sluitingsdagen per jaar (cache per request) */
    protected static array $holidayCache = [];

    /**
     * Gesloten dagen (Y-m-d => omschrijving): Nederlandse feestdagen (instelbaar) + eigen sluitingsdagen.
     * Wordt per jaar berekend voor het lopende jaar en de twee jaren eromheen.
     *
     * @return array<string, string>
     */
    public static function closedDates(?array $l = null): array
    {
        $l ??= SettingsSchema::values('land-en-taal');
        $key = md5(json_encode([app()->getLocale(), $l['dutch_holidays'] ?? true, $l['liberation_day'] ?? 'lustrum', $l['good_friday'] ?? false, $l['closed_days'] ?? []]));
        if (isset(self::$holidayCache[$key])) {
            return self::$holidayCache[$key];
        }
        $out = [];
        if ($l['dutch_holidays'] ?? true) {
            $year = (int) now()->format('Y');
            for ($y = $year - 1; $y <= $year + 2; $y++) {
                $out += self::dutchHolidays($y, (string) ($l['liberation_day'] ?? 'lustrum'), (bool) ($l['good_friday'] ?? false));
            }
        }
        foreach ((array) ($l['closed_days'] ?? []) as $row) {
            if (! empty($row['date'])) {
                $out[substr((string) $row['date'], 0, 10)] = (string) ($row['name'] ?? __('Closed day'));
            }
        }

        return self::$holidayCache[$key] = $out;
    }

    /** @return array<string, string> */
    public static function dutchHolidays(int $y, string $liberation = 'lustrum', bool $goodFriday = false): array
    {
        $easter = self::easter($y);
        $kings = Carbon::createMidnightDate($y, 4, 27);
        if ($kings->isSunday()) {
            $kings = $kings->subDay();
        }
        $days = [
            "{$y}-01-01" => __("New Year's Day"),
            $easter->format('Y-m-d') => __('Easter Sunday'),
            $easter->copy()->addDay()->format('Y-m-d') => __('Easter Monday'),
            $kings->format('Y-m-d') => __("King's Day"),
            $easter->copy()->addDays(39)->format('Y-m-d') => __('Ascension Day'),
            $easter->copy()->addDays(49)->format('Y-m-d') => __('Whit Sunday'),
            $easter->copy()->addDays(50)->format('Y-m-d') => __('Whit Monday'),
            "{$y}-12-25" => __('Christmas Day'),
            "{$y}-12-26" => __('Boxing Day'),
        ];
        if ($goodFriday) {
            $days[$easter->copy()->subDays(2)->format('Y-m-d')] = __('Good Friday');
        }
        if ($liberation === 'always' || ($liberation === 'lustrum' && $y % 5 === 0)) {
            $days["{$y}-05-05"] = __('Liberation Day');
        }

        return $days;
    }

    /** Paaszondag (Gregoriaans, anonieme rekenmethode; geen PHP-extensie nodig). */
    public static function easter(int $y): Carbon
    {
        $a = $y % 19;
        $b = intdiv($y, 100);
        $c = $y % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::createMidnightDate($y, $month, $day);
    }

    /** Is dit een werkdag (juiste weekdag en geen feest-/sluitingsdag)? */
    public static function isWorkday(CarbonInterface $day, ?array $cfg = null): bool
    {
        $cfg ??= self::config();

        return in_array($day->dayOfWeekIso, $cfg['days'], true) && ! isset($cfg['closed'][$day->format('Y-m-d')]);
    }

    public static function addMinutes(CarbonInterface $from, int $minutes): CarbonInterface
    {
        $cfg = self::config();
        [$sh, $sm] = array_map('intval', explode(':', $cfg['start']));
        [$eh, $em] = array_map('intval', explode(':', $cfg['end']));
        $t = $from->copy()->seconds(0);
        $remaining = max(0, $minutes);

        for ($guard = 0; $guard < 3700; $guard++) {
            $dayStart = $t->copy()->setTime($sh, $sm);
            $dayEnd = $t->copy()->setTime($eh, $em);

            if (! self::isWorkday($t, $cfg) || $t->gte($dayEnd)) {
                $t = $t->copy()->addDay()->setTime($sh, $sm);

                continue;
            }
            if ($t->lt($dayStart)) {
                $t = $dayStart;
            }
            $available = (int) $t->diffInMinutes($dayEnd);
            if ($remaining <= $available) {
                return $t->copy()->addMinutes($remaining);
            }
            $remaining -= $available;
            $t = $t->copy()->addDay()->setTime($sh, $sm);
        }

        return $t;
    }

    /** Aantal werkminuten tussen twee momenten (voor gerealiseerde doorlooptijd). */
    public static function minutesBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        if ($to->lte($from)) {
            return 0;
        }
        $cfg = self::config();
        [$sh, $sm] = array_map('intval', explode(':', $cfg['start']));
        [$eh, $em] = array_map('intval', explode(':', $cfg['end']));
        $total = 0;
        $day = $from->copy()->startOfDay();
        for ($guard = 0; $guard < 3700 && $day->lte($to); $guard++, $day = $day->copy()->addDay()) {
            if (! self::isWorkday($day, $cfg)) {
                continue;
            }
            $start = max($day->copy()->setTime($sh, $sm)->getTimestamp(), $from->getTimestamp());
            $end = min($day->copy()->setTime($eh, $em)->getTimestamp(), $to->getTimestamp());
            if ($end > $start) {
                $total += intdiv($end - $start, 60);
            }
        }

        return $total;
    }
}
