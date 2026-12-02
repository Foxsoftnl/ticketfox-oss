<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Standaardoplossing: vult bij toepassen velden, verzoek en actie van een melding in. */
class StandardSolution extends Model
{
    use Archivable;

    /** Velden die een standaardoplossing kan invullen. */
    public const FIELDS = [
        'ticket_type_id', 'entry_type_id', 'impact_id', 'urgency_id', 'priority_id', 'duration_id',
        'operator_group_id', 'operator_id', 'status_id', 'closure_code_id', 'asset_id', 'subject',
    ];

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['lines' => 'array', 'fields' => 'array', 'action_internal' => 'boolean'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }
}
