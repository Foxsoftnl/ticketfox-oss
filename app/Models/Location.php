<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Vestiging / locatie van een organisatie. */
class Location extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function persons(): HasMany
    {
        return $this->hasMany(Person::class);
    }
}
