<?php

namespace App\Models;

use App\Models\Concerns\HasAssetLinks;
use App\Models\Concerns\HasCardActions;
use App\Support\CardNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Wijzigingsactiviteit (A2611 001): gewone taak of autorisatie (akkoord / niet akkoord), gepland in een fase. */
class ChangeActivity extends Model
{
    use HasAssetLinks, HasCardActions;

    public const KINDS = ['normal' => 'Activity', 'authorization' => 'Authorisation activity'];

    protected $guarded = ['id', 'number'];

    protected $casts = ['asap' => 'boolean',
        'planned_start_at' => 'datetime', 'planned_end_at' => 'datetime', 'started_at' => 'datetime',
        'completed_at' => 'datetime', 'approval_at' => 'datetime', 'skipped' => 'boolean', 'fixed_planning' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ChangeActivity $a) {
            $a->number ??= CardNumber::next('activities');
        });
    }

    /** Activiteiten worden niet los gearchiveerd (dat gaat via de wijziging). */
    public function scopeActive(Builder $q): Builder
    {
        return $q;
    }

    /** Klaar = afgerond of overgeslagen (autorisatie: akkoord gegeven of overgeslagen). */
    public function isDone(): bool
    {
        return $this->skipped || ($this->kind === 'authorization' ? $this->approval === 'approved' : (bool) $this->completed_at);
    }

    public function approvers(): HasMany
    {
        return $this->hasMany(ChangeActivityApprover::class)->orderBy('id');
    }

    public function change(): BelongsTo
    {
        return $this->belongsTo(Change::class);
    }

    public function dependsOn(): BelongsTo
    {
        return $this->belongsTo(self::class, 'depends_on_id');
    }

    public function operatorGroup(): BelongsTo
    {
        return $this->belongsTo(OperatorGroup::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'status_id');
    }
}
