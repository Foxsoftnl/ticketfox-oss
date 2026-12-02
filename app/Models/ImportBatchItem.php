<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kaart die een import aanmaakte of bijwerkte (met oude en nieuwe waarden). */
class ImportBatchItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['old' => 'array', 'new' => 'array', 'extra' => 'array'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }
}
