<?php

namespace App\Actions\Tenants;

use App\Models\DaySchedule;
use App\Models\PlanningRole;
use App\Models\Setting;
use App\Support\Locales;

/** Standaardrollen en -dagindelingen voor het planbord. */
class SeedPlanningDefaults
{
    public function __invoke(?string $locale = null): void
    {
        $locale ??= Locales::default();
        $t = fn (string $text) => __($text, [], $locale);
        $role = fn (string $name, string $color, string $presence, bool $striped = false) => PlanningRole::firstOrCreate(['name' => $t($name)], ['color' => $color, 'presence' => $presence, 'striped' => $striped]);

        $dienst = $role('Shift', '#5b9bc4', 'present');
        $vrij = $role('Day off', '#b9b9b9', 'absent', true);
        $ander = $role('Other activity', '#2f6b4f', 'absent', true);
        $role('Sick', '#c2413b', 'absent', true);

        $schedule = fn (string $name, array $segments) => DaySchedule::firstOrCreate(['name' => $t($name)], ['segments' => $segments]);
        $schedule('Shift (day)', [['start' => '09:00', 'end' => '17:00', 'role_id' => $dienst->id]]);
        $schedule('Shift (morning)', [['start' => '08:00', 'end' => '12:30', 'role_id' => $dienst->id]]);
        $schedule('Shift (afternoon)', [['start' => '12:30', 'end' => '17:00', 'role_id' => $dienst->id]]);
        $schedule('Shift (evening)', [['start' => '17:00', 'end' => '21:30', 'role_id' => $dienst->id]]);
        $schedule('Day off', [['start' => '09:00', 'end' => '17:00', 'role_id' => $vrij->id]]);
        $schedule('Other (work) activity', [['start' => '09:00', 'end' => '17:00', 'role_id' => $ander->id]]);

        if (! Setting::query()->where('key', 'planning.general')->exists()) {
            Setting::put('planning.general', [
                'default_segments' => [['start' => '09:00', 'end' => '17:00', 'role_id' => $dienst->id]],
                'default_weekdays' => [1, 2, 3, 4, 5],
                'visible_from' => '07:00',
                'visible_to' => '18:00',
                'show_completed' => false,
            ]);
        }
    }
}
