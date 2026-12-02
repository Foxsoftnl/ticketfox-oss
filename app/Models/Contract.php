<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasAssetLinks;
use App\Support\SettingsSchema;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * Contract (contractbeheer): looptijd met einddatum, opzegtermijn, verlengen (handmatig of automatisch) en een
 * herinneringsmelding X dagen vóór de opzegdatum (of de einddatum als er geen opzegtermijn is).
 */
class Contract extends Model
{
    use Archivable, HasAssetLinks;

    public const PERIODS = ['month' => 'per maand', 'quarter' => 'per kwartaal', 'year' => 'per jaar', 'once' => 'eenmalig'];

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'reminded_for' => 'date', 'auto_renew' => 'boolean', 'costs' => 'decimal:2'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function contactPerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'contact_person_id');
    }

    public function contractType(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'contract_type_id');
    }

    /** Verkoop (wij leveren aan een klant)? Volgt de opzoeklijst Soort contract (eigenschap "Verkoop"). */
    public function isSale(): bool
    {
        return (bool) ($this->contractType?->meta['sale'] ?? false);
    }

    /** Soorten contract die verkoop zijn (opzoeklijst). @return list<int> */
    public static function saleTypeIds(): array
    {
        return LookupValue::query()->list('contract_types')->get(['id', 'meta'])->filter(fn ($v) => (bool) ($v->meta['sale'] ?? false))->pluck('id')->all();
    }

    /** Herinneringsmeldingen die TicketFox voor dit contract maakte */
    public function reminderTickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function linkedTickets(): MorphToMany
    {
        return $this->morphedByMany(Ticket::class, 'linkable', 'contract_links')->withPivot('created_at');
    }

    public function linkedChanges(): MorphToMany
    {
        return $this->morphedByMany(Change::class, 'linkable', 'contract_links')->withPivot('created_at');
    }

    public function linkedProblems(): MorphToMany
    {
        return $this->morphedByMany(Problem::class, 'linkable', 'contract_links')->withPivot('created_at');
    }

    /** Betrokken personen (bv. gebruikers van een licentie), naast de contactpersoon */
    public function persons(): MorphToMany
    {
        return $this->morphedByMany(Person::class, 'linkable', 'contract_links')->withPivot('created_at');
    }

    /** Kosten omgerekend naar een jaar (eenmalig telt niet mee). */
    public function yearlyCosts(): float
    {
        return (float) $this->costs * match ($this->costs_period) {
            'month' => 12, 'quarter' => 4, 'year' => 1, default => 0,
        };
    }

    /** Contracten gekoppeld aan een melding, wijziging of probleem (of persoon). */
    public static function linkedTo(Model $card)
    {
        return self::query()->whereHas('links', fn ($q) => $q->where('linkable_type', $card::class)->where('linkable_id', $card->getKey()));
    }

    public function links(): HasMany
    {
        return $this->hasMany(ContractLink::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('name');
    }

    /** Standaardinstellingen (Instellingen → Contractbeheer). @return array{remind_days: int, operator_group_id: ?int, line: int, soon_days: int} */
    public static function settings(): array
    {
        $s = SettingsSchema::values('contracten');

        return ['remind_days' => (int) ($s['remind_days'] ?? 60), 'operator_group_id' => ((int) ($s['operator_group_id'] ?? 0)) ?: null,
            'line' => (int) ($s['line'] ?? 1) === 2 ? 2 : 1, 'soon_days' => max(1, (int) ($s['soon_days'] ?? 90))];
    }

    /** Laatste dag om op te zeggen: einddatum min de opzegtermijn (maanden zonder overloop, ook over de jaargrens). */
    public function noticeDate(): ?CarbonImmutable
    {
        if (! $this->end_date || ! $this->notice_amount) {
            return null;
        }
        $end = CarbonImmutable::parse($this->end_date->format('Y-m-d'));

        return $this->notice_unit === 'days' ? $end->subDays((int) $this->notice_amount) : $end->subMonthsNoOverflow((int) $this->notice_amount);
    }

    /**
     * Dag van de herinnering: X dagen vóór de opzegdatum, of vóór de einddatum als er geen opzegtermijn is.
     * Automatisch verlengen zonder opzegtermijn: geen herinnering (er hoeft niets te gebeuren).
     */
    public function reminderDate(): ?CarbonImmutable
    {
        if (! $this->end_date || ($this->auto_renew && ! $this->notice_amount)) {
            return null;
        }
        $base = $this->noticeDate() ?? CarbonImmutable::parse($this->end_date->format('Y-m-d'));

        return $base->subDays($this->remind_days ?? self::settings()['remind_days']);
    }

    /** Voorstel bij verlengen: einddatum + één looptijd. */
    public function proposedEnd(): ?CarbonImmutable
    {
        return $this->end_date ? CarbonImmutable::parse($this->end_date->format('Y-m-d'))->addMonthsNoOverflow(max(1, (int) $this->renewal_months)) : null;
    }

    /** active | soon | expired | none (geen einddatum) */
    public function state(?CarbonInterface $today = null): string
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        if (! $this->end_date) {
            return 'none';
        }
        $end = CarbonImmutable::parse($this->end_date->format('Y-m-d'));

        return $end->lessThan($today) ? 'expired' : ($end->lessThanOrEqualTo($today->addDays(self::settings()['soon_days'])) ? 'soon' : 'active');
    }

    public function costsText(): ?string
    {
        return $this->costs === null ? null : '€ '.number_format((float) $this->costs, 2, ',', '.').' '.(self::PERIODS[$this->costs_period] ?? '');
    }
}
