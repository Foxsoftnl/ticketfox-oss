<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasBookmarks;
use App\Models\Concerns\HasCardActions;
use App\Support\CardNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Wijziging (eenvoudig of uitgebreid) in Wijzigingsbeheer. */
class Change extends Model
{
    use Archivable, HasBookmarks, HasCardActions;

    public const KINDS = ['simple' => 'Simple change', 'extended' => 'Extended change'];

    /** Fasen in volgorde; evaluatie alleen bij uitgebreid met "Evaluatie" aan. */
    public const PHASES = [
        'request' => 'Change request', 'acceptance' => 'Acceptance', 'acc_eval' => 'Acceptance evaluation',
        'progress' => 'Execution', 'evaluation' => 'Evaluation',
        'closed' => 'Concluded', 'rejected' => 'Rejected',
    ];

    /** Fasen waarin een wijziging (en een activiteit) kan zitten zolang hij loopt, in volgorde. */
    public const OPEN_PHASES = ['request', 'acceptance', 'acc_eval', 'progress', 'evaluation'];

    /** SQL: volgnummer van een fase (voor "fase loopt al" in overzichten). */
    public static function phaseOrderSql(string $column): string
    {
        return "(case {$column} when 'request' then 1 when 'acceptance' then 2 when 'acc_eval' then 3 when 'progress' then 4 else 5 end)";
    }

    /** Doet deze wijziging deze fase? (acceptatie- en evaluatiefase alleen bij een uitgebreide wijziging met het vinkje) */
    public function hasPhase(string $phase): bool
    {
        return match ($phase) {
            'acceptance', 'acc_eval' => $this->kind === 'extended' && $this->acceptance,
            'evaluation' => $this->kind === 'extended' && $this->evaluation,
            default => in_array($phase, self::OPEN_PHASES, true),
        };
    }

    protected $guarded = ['id', 'number', 'archived_at'];

    protected $casts = [
        'evaluation' => 'boolean', 'acceptance' => 'boolean', 'emergency' => 'boolean', 'asap' => 'boolean', 'new_application' => 'boolean', 'known_errors' => 'boolean',
        'requested_at' => 'datetime', 'submitted_at' => 'datetime', 'planned_authorization_at' => 'datetime', 'authorized_at' => 'datetime',
        'planned_start_at' => 'datetime', 'planned_implementation_at' => 'datetime', 'planned_end_at' => 'datetime',
        'started_at' => 'datetime', 'implemented_at' => 'datetime', 'closed_at' => 'datetime', 'forwarded_at' => 'datetime',
        'costs' => 'decimal:2', 'budget_costs' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Change $c) {
            $c->number ??= CardNumber::next('changes');
            $c->requested_at ??= now();
        });
    }

    /** Volgende fase na de huidige (null = er is geen volgende). */
    public function nextPhase(): ?string
    {
        return match ($this->phase) {
            'request' => $this->hasPhase('acceptance') ? 'acceptance' : 'progress',
            'acceptance' => 'acc_eval',
            'acc_eval' => 'progress',
            'progress' => $this->hasPhase('evaluation') ? 'evaluation' : 'closed',
            'evaluation' => 'closed',
            default => null,
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this->phase, ['closed', 'rejected'], true);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ChangeActivity::class)->orderByRaw(self::phaseOrderSql('phase'))->orderBy('position')->orderBy('id');
    }

    public function phaseLogs(): HasMany
    {
        return $this->hasMany(ChangePhaseLog::class)->latest('id');
    }

    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class)->withPivot('relation');
    }

    public function problems(): BelongsToMany
    {
        return $this->belongsToMany(Problem::class)->withPivot('relation');
    }

    /** Gekoppelde kennisitems (bv. de handleiding van een nieuwe functie). */
    public function knowledgeItems(): BelongsToMany
    {
        return $this->belongsToMany(KnowledgeItem::class);
    }

    public function caller(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'caller_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChangeTemplate::class, 'template_id');
    }

    public function changeType(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'change_type_id');
    }

    /** Reden van wijziging (algemene opzoeklijst). */
    public function changeReason(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'change_reason_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'priority_id');
    }

    public function impact(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'impact_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    public function operatorGroup(): BelongsTo
    {
        return $this->belongsTo(OperatorGroup::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function approverGroup(): BelongsTo
    {
        return $this->belongsTo(OperatorGroup::class, 'approver_group_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
