<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasAssetLinks;
use App\Models\Concerns\HasBookmarks;
use App\Models\Concerns\HasCardActions;
use App\Support\CardNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Probleem (Probleembeheer): onderliggende oorzaak van één of meer meldingen. */
class Problem extends Model
{
    use Archivable, HasAssetLinks, HasBookmarks, HasCardActions;

    protected $guarded = ['id', 'number', 'archived_at'];

    protected $casts = [
        'known_error' => 'boolean', 'known_error_at' => 'datetime', 'deadline_at' => 'datetime',
        'completed_at' => 'datetime', 'closed_at' => 'datetime',
        'ke_deadline_at' => 'datetime', 'ke_completed_at' => 'datetime', 'ke_closed_at' => 'datetime',
        'costs' => 'decimal:2', 'budget_costs' => 'decimal:2', 'expected_costs' => 'decimal:2', 'ke_costs' => 'decimal:2',
    ];

    public function knowledgeItems(): BelongsToMany
    {
        return $this->belongsToMany(KnowledgeItem::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Problem $p) {
            $p->number ??= CardNumber::next('problems');
        });
    }

    public static function normalizeNumber(string $raw): ?string
    {
        return preg_match('/^\s*P\s?(\d{4})\s?(\d{1,4})\s*$/i', $raw, $m) ? 'P'.$m[1].' '.str_pad($m[2], 3, '0', STR_PAD_LEFT) : null;
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function problemType(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'problem_type_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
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

    public function urgency(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'urgency_id');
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

    public function changes(): BelongsToMany
    {
        return $this->belongsToMany(Change::class)->withPivot('relation');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
