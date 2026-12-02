<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Toewijzing van een middel aan een persoon, vestiging of organisatie. */
class AssetAssignment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['handed_out_at' => 'datetime'];

    /** Toewijzen aan een persoon of een locatie (vestiging + optioneel ruimte). */
    public const KINDS = ['person' => Person::class, 'location' => Location::class, 'organisation' => Organisation::class];

    public function assignable(): MorphTo
    {
        return $this->morphTo();
    }

    public function roomCard(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
