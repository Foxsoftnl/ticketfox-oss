<?php

namespace App\Support;

use App\Http\Controllers\PlanningController;
use App\Models\DaySchedule;
use App\Models\PlanningRole;
use App\Models\RosterDay;
use App\Models\RosterPattern;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Heeft een behandelaar nu dienst? Volgens het planbord: uitzondering op die dag → blokrooster → standaardweek
 * (zelfde volgorde als het planbord). Alleen een dienstdeel met een aanwezige rol telt (niet vrij, ziek, verlof).
 */
class Duty
{
    /** @return list<array{start: string, end: string, role_id: int|null}> */
    public static function segmentsFor(User $user, CarbonImmutable $day): array
    {
        $roster = RosterDay::query()->where('user_id', $user->id)->whereDate('date', $day->toDateString())->first();
        if ($roster) {
            return array_values((array) ($roster->segments ?? []));
        }
        if ($pattern = RosterPattern::query()->where('user_id', $user->id)->first()) {
            $id = $pattern->scheduleFor($day);

            return $id ? array_values((array) (DaySchedule::query()->whereKey($id)->value('segments') ?? [])) : [];
        }
        $settings = PlanningController::settings();
        $workday = in_array($day->dayOfWeekIso, array_map('intval', (array) $settings['default_weekdays']), true);

        return $workday ? array_values((array) $settings['default_segments']) : [];
    }

    public static function onDuty(User $user, ?CarbonImmutable $at = null): bool
    {
        $at ??= CarbonImmutable::now();
        $time = $at->format('H:i');
        $absent = PlanningRole::query()->where('presence', 'absent')->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach (self::segmentsFor($user, $at->startOfDay()) as $seg) {
            $start = substr((string) ($seg['start'] ?? ''), 0, 5);
            $end = substr((string) ($seg['end'] ?? ''), 0, 5);
            $role = isset($seg['role_id']) ? (int) $seg['role_id'] : null;
            if ($start !== '' && $end !== '' && $time >= $start && $time < $end && ! in_array($role, $absent, true)) {
                return true;
            }
        }

        return false;
    }
}
