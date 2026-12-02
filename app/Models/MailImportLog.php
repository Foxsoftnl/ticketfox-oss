<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Logboek van de mailimport: wat er met elke binnengekomen mail is gebeurd. */
class MailImportLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime'];

    /** Geen archief: overzicht toont alles */
    public function scopeActive(Builder $q): Builder
    {
        return $q;
    }
}
