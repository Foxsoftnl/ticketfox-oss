<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Regel in de tijdlijn van een probleem, wijziging of activiteit: actie (tekst van een behandelaar) of systeemregel. */
class CardAction extends Model
{
    protected $fillable = ['type', 'body', 'author_id', 'author_person_id', 'meta'];

    protected $casts = ['meta' => 'array', 'flagged' => 'boolean', 'edited_at' => 'datetime'];

    /** Mag deze behandelaar de actie bewerken of verwijderen? Eigen acties, of applicatiebeheerder; systeemregels en besluiten nooit. */
    public function editableBy(?User $user): bool
    {
        // Tekst aanpassen: eigen actie of eigen toelichting bij een besluit (het besluit zelf blijft)
        return $user && in_array($this->type, ['action', 'decision'], true) && ! $this->author_person_id
            && ($user->isSaasAdmin() || (int) $this->author_id === (int) $user->id);
    }

    /** Verwijderen: alleen acties (een besluit blijft altijd in de tijdlijn staan). */
    public function deletableBy(?User $user): bool
    {
        return $this->type === 'action' && $this->editableBy($user);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function timeReason(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'time_reason_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function authorPerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'author_person_id');
    }
}
