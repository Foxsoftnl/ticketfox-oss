<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ingeroosterde dagindeling van één behandelaar op één dag. */
class RosterDay extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'segments' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function daySchedule(): BelongsTo
    {
        return $this->belongsTo(DaySchedule::class);
    }
}
