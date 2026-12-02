<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperatorNotification extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['read_at' => 'datetime', 'created_at' => 'datetime'];

    public const DEFAULT_PREFERENCES = ['assigned' => true, 'updated' => true, 'group' => false, 'mention' => true, 'bookmark' => true, 'browser' => false];

    protected static function booted(): void
    {
        static::creating(fn (self $n) => $n->created_at ??= now());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
