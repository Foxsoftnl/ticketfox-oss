<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Eén import (CSV/Excel) met wat hij aanmaakte en bijwerkte, om hem ongedaan te kunnen maken. */
class ImportBatch extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['options' => 'array', 'undo_result' => 'array', 'finished_at' => 'datetime', 'undone_at' => 'datetime'];

    public function items(): HasMany
    {
        return $this->hasMany(ImportBatchItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function undoneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'undone_by');
    }

    public function assetType(): BelongsTo
    {
        return $this->belongsTo(AssetType::class);
    }
}
