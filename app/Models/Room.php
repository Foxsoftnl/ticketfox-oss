<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Locatie (ruimte) binnen een vestiging, bv. "A2.05" of "Serverruimte". */
class Room extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
