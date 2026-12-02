<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAction extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['visible_to_caller' => 'boolean', 'flagged' => 'boolean', 'edited_at' => 'datetime'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** Reden van de bestede tijd (opzoeklijst Reden voor tijdregistratie); time_reason = vrije toelichting. */
    public function timeReason(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'time_reason_id');
    }

    /** "Reden – toelichting" voor de tijdlijn. */
    public function timeReasonText(): ?string
    {
        return collect([$this->timeReason?->name, $this->time_reason])->filter()->implode(' – ') ?: null;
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
