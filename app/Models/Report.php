<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Opgeslagen rapport: eigen rapport van een behandelaar, of gedeeld met iedereen die rapportages mag zien. */
class Report extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['definition' => 'array', 'shared' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Rapporten die deze behandelaar ziet: eigen + gedeelde. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $q->where(fn ($w) => $w->where('user_id', $user->id)->orWhere('shared', true));
    }
}
