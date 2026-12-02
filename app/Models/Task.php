<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasAssetLinks;
use App\Models\Concerns\HasCardActions;
use App\Support\CardNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

/**
 * Taak (T2611 001), een operationele activiteit: begin- en einddatum, behandelaar(sgroep), status,
 * tijdlijn met bestede tijd, afronden met Gereed / Overgeslagen / Afwijking (met reden). Los of uit een takenreeks.
 */
class Task extends Model
{
    use Archivable, HasAssetLinks, HasCardActions;

    public const OUTCOMES = ['done' => 'Task done', 'skipped' => 'Skipped', 'anomaly' => 'Anomaly'];

    protected $guarded = ['id', 'number', 'archived_at'];

    protected $casts = ['start_at' => 'datetime', 'end_at' => 'datetime', 'completed_at' => 'datetime', 'occurrence_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (Task $t) {
            $t->number ??= CardNumber::next('tasks');
        });
    }

    /** Nog niet afgerond (gearchiveerde taken tellen nergens mee). */
    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull($this->qualifyColumn('archived_at'))->whereNull($this->qualifyColumn('outcome'));
    }

    /** Open en de begindatum is bereikt (pas dan staat hij in je werkvoorraad). */
    public function scopeDue(Builder $q): Builder
    {
        return $q->open()->where(fn ($w) => $w->whereNull($this->qualifyColumn('start_at'))->orWhere($this->qualifyColumn('start_at'), '<=', now()));
    }

    /** Kiesbaar als behandelaar(sgroep): groepstaak "Takenbehandelaar". */
    public static function groupsQuery(): Builder
    {
        return OperatorGroup::query()->active()->whereJsonContains('tasks', 'tasks');
    }

    public static function operatorsQuery(): Builder
    {
        return User::query()->active()->whereJsonContains('tasks', 'tasks');
    }

    public function isDone(): bool
    {
        return $this->outcome !== null;
    }

    public function isOverdue(): bool
    {
        return ! $this->outcome && $this->end_at?->isPast();
    }

    /** Toestand in gewone taal (voor lijsten). */
    public function stateLabel(): string
    {
        return match (true) {
            (bool) $this->outcome => isset(self::OUTCOMES[$this->outcome]) ? __(self::OUTCOMES[$this->outcome]) : $this->outcome,
            $this->start_at?->isFuture() => __('Planned'),
            $this->isOverdue() => __('Past due'),
            default => __('To do'),
        };
    }

    /** Totaal bestede tijd (minuten) uit de tijdlijn. */
    public function timeSpent(): int
    {
        return (int) $this->cardActions()->sum('time_spent_minutes');
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(TaskSeries::class, 'task_series_id');
    }

    public function taskType(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'task_type_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function operatorGroup(): BelongsTo
    {
        return $this->belongsTo(OperatorGroup::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('name');
    }

    /** Gekoppelde kaarten van een soort (Ticket, Location). @param class-string<Model> $class */
    public function linkedIds(string $class): array
    {
        return DB::table('task_links')->where('task_id', $this->id)->where('linkable_type', (new $class)->getMorphClass())->pluck('linkable_id')->map(fn ($v) => (int) $v)->all();
    }

    /** Taken die aan deze kaart (melding, locatie) gekoppeld zijn. */
    public static function linkedTo(Model $m): Builder
    {
        return self::query()->whereIn('id', DB::table('task_links')->whereNotNull('task_id')
            ->where('linkable_type', $m->getMorphClass())->where('linkable_id', $m->getKey())->select('task_id'));
    }
}
