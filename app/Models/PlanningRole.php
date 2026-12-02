<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Rol op het planbord (Dienst, Vrij, Andere activiteit, …): kleur + aanwezig/afwezig. */
class PlanningRole extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['striped' => 'boolean', 'all_groups' => 'boolean'];

    public const PRESENCE = ['present' => 'Present', 'absent' => 'Absent'];

    public function operatorGroups(): BelongsToMany
    {
        return $this->belongsToMany(OperatorGroup::class);
    }
}
