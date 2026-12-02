<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasAssetLinks;
use App\Models\Concerns\HasSchedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Takenreeks ("reeks"): sjabloon van een taak + herhalingspatroon. In voorbereiding → Activeren; daarna maakt
 * TaskSeriesService de taken vooruit aan (standaard één jaar, instelbaar). Sjabloonwijzigingen gelden voor taken die
 * nog aangemaakt worden; einddatum vervroegen haalt toekomstige, nog niet gestarte taken weg.
 */
class TaskSeries extends Model
{
    use Archivable, HasAssetLinks, HasSchedule;

    protected $table = 'task_series';

    protected $guarded = ['id', 'archived_at', 'activated_at', 'activated_by', 'generated_until'];

    protected $casts = [
        'weekdays' => 'array', 'start_date' => 'date', 'end_date' => 'date',
        'activated_at' => 'datetime', 'generated_until' => 'datetime',
    ];

    public function isActive(): bool
    {
        return $this->activated_at !== null;
    }

    public function stateLabel(): string
    {
        return match (true) {
            (bool) $this->archived_at => __('Archived'),
            ! $this->activated_at => __('In preparation'),
            $this->end_date && $this->end_date->endOfDay()->isPast() => __('Ended'),
            default => __('Active'),
        };
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'task_series_id');
    }

    public function operatorGroup(): BelongsTo
    {
        return $this->belongsTo(OperatorGroup::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function taskType(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'task_type_id');
    }
}
