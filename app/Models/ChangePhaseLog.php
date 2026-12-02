<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Traject: elke faseovergang van een wijziging, met wie goedkeurde. */
class ChangePhaseLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['from_phase', 'to_phase', 'decision', 'user_id', 'approved_as', 'note'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
