<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Support\CardNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\DB;

/** Afspraak op het planbord, eventueel gekoppeld aan een melding. */
class Appointment extends Model
{
    use Archivable;

    protected $guarded = ['id', 'number', 'archived_at'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    protected static function booted(): void
    {
        // Afspraaknummer volgens Instellingen → Planning → Nummering (standaard: AP2611 0001)
        static::creating(function (Appointment $a) {
            if ($a->number) {
                return;
            }
            $a->number = CardNumber::next('appointments');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    // Koppelingen (tabblad Koppelingen op de afspraak), via appointment_links
    public function linkedTickets(): MorphToMany
    {
        return $this->morphedByMany(Ticket::class, 'linkable', 'appointment_links')->withPivot('created_at');
    }

    public function linkedProblems(): MorphToMany
    {
        return $this->morphedByMany(Problem::class, 'linkable', 'appointment_links')->withPivot('created_at');
    }

    public function linkedChanges(): MorphToMany
    {
        return $this->morphedByMany(Change::class, 'linkable', 'appointment_links')->withPivot('created_at');
    }

    public function linkedActivities(): MorphToMany
    {
        return $this->morphedByMany(ChangeActivity::class, 'linkable', 'appointment_links')->withPivot('created_at');
    }

    public function linkedKnowledge(): MorphToMany
    {
        return $this->morphedByMany(KnowledgeItem::class, 'linkable', 'appointment_links')->withPivot('created_at');
    }

    public function linkedPersons(): MorphToMany
    {
        return $this->morphedByMany(Person::class, 'linkable', 'appointment_links')->withPivot('created_at');
    }

    public function linkedAssets(): MorphToMany
    {
        return $this->morphedByMany(Asset::class, 'linkable', 'appointment_links')->withPivot('created_at');
    }

    /** Omgekeerd: afspraken die aan deze kaart gekoppeld zijn. @return list<array<string, mixed>> */
    public static function linkedTo(Model $m): array
    {
        $ids = DB::table('appointment_links')->where('linkable_type', $m->getMorphClass())->where('linkable_id', $m->getKey())->pluck('appointment_id');
        if ($ids->isEmpty()) {
            return [];
        }

        return static::query()->whereKey($ids)->whereNull('archived_at')->orderByDesc('starts_at')->get()->map(fn (Appointment $a) => [
            'id' => $a->id, 'number' => $a->number, 'title' => (string) ($a->title ?: 'Afspraak'),
            'when' => $a->starts_at?->format('d-m-Y H:i'), 'url' => '/afspraken/'.$a->id,
        ])->values()->all();
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
