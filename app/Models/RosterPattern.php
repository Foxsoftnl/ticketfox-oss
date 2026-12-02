<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Blokrooster: per behandelaar een cyclus van N weken, per week en weekdag een dagindeling (of vrij). */
class RosterPattern extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['start_date' => 'date', 'days' => 'array', 'weeks' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** In welke cyclusweek (1..N) valt deze datum. */
    public function weekOf(CarbonInterface $date): int
    {
        $start = $this->start_date->copy()->startOfWeek();
        $weeks = intdiv((int) $start->diffInDays($date->copy()->startOfWeek(), false), 7);

        return (($weeks % $this->weeks) + $this->weeks) % $this->weeks + 1;
    }

    /** Dagindeling-id voor deze datum (null = vrij). */
    public function scheduleFor(CarbonInterface $date): ?int
    {
        $id = $this->days[$this->weekOf($date).'-'.$date->dayOfWeekIso] ?? null;

        return $id ? (int) $id : null;
    }
}
