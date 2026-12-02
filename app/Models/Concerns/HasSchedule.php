<?php

namespace App\Models\Concerns;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Herhalingspatroon (takenreeksen): dagelijks, wekelijks (dagen), maandelijks / per kwartaal / jaarlijks (vaste dag of
 * bv. "eerste maandag" of "laatste vrijdag"), op een tijdstip, vanaf een startdatum tot eventueel een einddatum.
 * Kolommen: frequency, weekdays, month_mode, month_day, month_week, month_weekday, time, start_date, end_date.
 */
trait HasSchedule
{
    /** Labels zijn Engelse brontekst; vertalen bij tonen (__()). */
    public const FREQUENCIES = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'yearly' => 'Yearly'];

    public const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    public const WEEKS = [1 => 'first', 2 => 'second', 3 => 'third', 4 => 'fourth', -1 => 'last'];

    public const MONTHS = [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];

    /** Eerste moment strikt ná $after (en niet vóór de startdatum, niet ná de einddatum); null = geen meer. */
    public function nextAfter(CarbonInterface $after): ?CarbonImmutable
    {
        $tz = config('app.timezone');
        $after = CarbonImmutable::instance($after)->setTimezone($tz);
        [$h, $m] = array_map('intval', explode(':', $this->time ?: '08:00') + [1 => 0]);
        $start = CarbonImmutable::parse($this->start_date->format('Y-m-d'), $tz);
        $end = $this->end_date ? CarbonImmutable::parse($this->end_date->format('Y-m-d'), $tz)->endOfDay() : null;
        $day = $after->startOfDay()->max($start);
        // Hooguit iets meer dan een jaar vooruit zoeken (jaarlijks op 29 februari kan 4 jaar duren)
        for ($i = 0; $i < 1500; $i++, $day = $day->addDay()) {
            if ($end && $day->greaterThan($end)) {
                return null;
            }
            $at = $day->setTime($h, $m);
            if ($at->greaterThan($after) && $this->matches($day)) {
                return $at;
            }
        }

        return null;
    }

    /**
     * Alle momenten vanaf $from (inclusief) tot en met $until.
     *
     * @return list<CarbonImmutable>
     */
    public function occurrencesBetween(CarbonInterface $from, CarbonInterface $until, int $max = 2000): array
    {
        $out = [];
        $at = $this->nextAfter(CarbonImmutable::instance($from)->subSecond());
        while ($at && $at->lessThanOrEqualTo($until) && count($out) < $max) {
            $out[] = $at;
            $at = $this->nextAfter($at);
        }

        return $out;
    }

    /** Valt het schema op deze dag? */
    public function matches(CarbonInterface $day): bool
    {
        $anchor = (int) $this->start_date->format('n');

        return match ($this->frequency) {
            'daily' => true,
            'weekly' => in_array($day->isoWeekday(), array_map('intval', $this->weekdays ?: [1]), true),
            'monthly' => $this->matchesDayOfMonth($day),
            'quarterly' => (($day->month - $anchor) % 3 + 3) % 3 === 0 && $this->matchesDayOfMonth($day),
            'yearly' => $day->month === $anchor && $this->matchesDayOfMonth($day),
            default => false,
        };
    }

    protected function matchesDayOfMonth(CarbonInterface $day): bool
    {
        if ($this->month_mode === 'weekday') {
            if ($day->isoWeekday() !== (int) $this->month_weekday) {
                return false;
            }

            return (int) $this->month_week === -1 ? $day->day + 7 > $day->daysInMonth : (int) ceil($day->day / 7) === (int) $this->month_week;
        }

        // 31e (of 29/30) in een kortere maand: de laatste dag van die maand
        return $day->day === min(max(1, (int) $this->month_day), $day->daysInMonth);
    }

    /** Het schema in gewone taal, bv. "Elke maand op de 1e om 08:00". */
    public function describe(): string
    {
        $time = $this->time ?: '08:00';
        $dayOfMonth = $this->month_mode === 'weekday'
            ? __('on the :week :weekday', ['week' => __(self::WEEKS[(int) $this->month_week] ?? 'first'), 'weekday' => __(self::WEEKDAYS[(int) $this->month_weekday] ?? 'Monday')])
            : ((int) $this->month_day >= 31 ? __('on the last day') : __('on day :day', ['day' => (int) $this->month_day]));
        $anchor = $this->start_date ? (int) $this->start_date->format('n') : 1;
        $text = match ($this->frequency) {
            'daily' => __('Every day at :time', ['time' => $time]),
            'weekly' => __('Every week on :days at :time', ['days' => $this->weekdayList(), 'time' => $time]),
            'monthly' => __('Every month :day at :time', ['day' => $dayOfMonth, 'time' => $time]),
            'quarterly' => __('Every quarter :day at :time (:months)', ['day' => $dayOfMonth, 'time' => $time,
                'months' => implode(', ', array_map(fn ($k) => mb_substr(__(self::MONTHS[(($anchor - 1 + 3 * $k) % 12) + 1]), 0, 3), [0, 1, 2, 3]))]),
            'yearly' => __('Every year :day of :month at :time', ['day' => $dayOfMonth, 'month' => __(self::MONTHS[$anchor]), 'time' => $time]),
            default => '',
        };
        if ($this->end_date) {
            $text = __(':schedule, until :date', ['schedule' => $text, 'date' => $this->end_date->format('d-m-Y')]);
        }

        return $text;
    }

    protected function weekdayList(): string
    {
        $days = collect($this->weekdays ?: [1])->map(fn ($d) => (int) $d)->unique()->sort()
            ->map(fn ($d) => isset(self::WEEKDAYS[$d]) ? __(self::WEEKDAYS[$d]) : null)->filter()->values()->all();
        if (count($days) <= 1) {
            return $days[0] ?? __('Monday');
        }

        return __(':days and :last', ['days' => implode(', ', array_slice($days, 0, -1)), 'last' => end($days)]);
    }

    /** {maand} {jaar} {datum} {week} invullen voor het moment $at. */
    public static function fillPlaceholders(string $text, CarbonInterface $at): string
    {
        return strtr($text, [
            '{maand}' => __(self::MONTHS[$at->month]), '{jaar}' => (string) $at->year,
            '{datum}' => $at->format('d-m-Y'), '{week}' => (string) $at->isoWeek(),
        ]);
    }
}
