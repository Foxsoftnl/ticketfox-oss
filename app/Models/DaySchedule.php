<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Dagindeling: een of meer tijdsegmenten met elk een rol, bv. "Dienst (dag)" 09:00–17:00. */
class DaySchedule extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['segments' => 'array', 'all_groups' => 'boolean'];

    public function operatorGroups(): BelongsToMany
    {
        return $this->belongsToMany(OperatorGroup::class);
    }
}
