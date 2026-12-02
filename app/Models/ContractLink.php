<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Koppeling van een contract met een melding, wijziging, probleem of persoon. */
class ContractLink extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }
}
