<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Melding (eerstelijns of tweedelijns).
 */
class Ticket extends Model
{
    use Archivable;

    protected $guarded = ['id', 'number', 'archived_at'];

    protected $casts = [
        'deadline_at' => 'datetime',
        'on_hold' => 'boolean',
        'on_hold_since' => 'datetime',
        'completed_at' => 'datetime',
        'closed_at' => 'datetime',
        'escalated_at' => 'datetime',
        'reported_at' => 'datetime',
        'triage_at' => 'datetime',
        'is_major' => 'boolean',
        'major_published' => 'boolean',
        'major_organisation_ids' => 'array',
        'feedback_requested_at' => 'datetime',
        'feedback_at' => 'datetime',
    ];

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function caller(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'caller_id');
    }

    public function callerOrganisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'caller_organisation_id');
    }

    public function callerLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'caller_location_id');
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'ticket_type_id');
    }

    public function entryType(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'entry_type_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function impact(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'impact_id');
    }

    public function urgency(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'urgency_id');
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'priority_id');
    }

    public function duration(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'duration_id');
    }

    public function emails(): HasMany
    {
        return $this->hasMany(TicketEmail::class)->latest('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest('id');
    }

    /** De major melding waaraan deze melding gekoppeld is. */
    public function majorTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'major_ticket_id');
    }

    /** Meldingen die aan deze major melding gekoppeld zijn. */
    public function linkedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'major_ticket_id');
    }

    /** Hoofdmelding van deze deelmelding. */
    public function parentTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'parent_ticket_id');
    }

    /** Deelmeldingen van deze (tweedelijns) melding. */
    public function partials(): HasMany
    {
        return $this->hasMany(Ticket::class, 'parent_ticket_id');
    }

    public function isPartial(): bool
    {
        return (bool) $this->parent_ticket_id;
    }

    public function operatorGroup(): BelongsTo
    {
        return $this->belongsTo(OperatorGroup::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    /** Behandelaar die de feedback krijgt (wie de melding had toen het feedbackverzoek uitging). */
    public function feedbackOperator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'feedback_operator_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function closureCode(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'closure_code_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(TicketAction::class)->orderBy('created_at')->orderBy('id');
    }

    /** "Object" op de melding (eerste middel). */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /** Object zonder assetkaart (Opzoeklijst "Objecten zonder assetkaart") */
    public function objectValue(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'object_value_id');
    }

    /** Alle gekoppelde middelen (Koppelingen → Middelen). */
    /** Koppelingen → Personen (betrokkenen naast de aanmelder). */
    public function persons(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'person_ticket');
    }

    /** Koppelingen → Kennisitems (toegepast of handmatig gekoppeld). */
    public function knowledgeItems(): BelongsToMany
    {
        return $this->belongsToMany(KnowledgeItem::class);
    }

    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(TicketHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function bookmarkedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ticket_bookmarks');
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull('completed_at');
    }

    public function isOverdue(): bool
    {
        return ! $this->completed_at && ! $this->on_hold && $this->deadline_at?->isPast();
    }

    public function callerDisplayName(): ?string
    {
        return $this->caller?->display_name ?? $this->caller_name;
    }
}
