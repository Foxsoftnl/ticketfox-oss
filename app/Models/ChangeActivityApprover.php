<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Eén goedkeurder van een autorisatie-activiteit: behandelaar (op de kaart) of persoon (via de selfserviceportal). */
class ChangeActivityApprover extends Model
{
    protected $fillable = ['change_activity_id', 'user_id', 'person_id', 'status', 'note', 'decided_at'];

    protected $casts = ['decided_at' => 'datetime'];

    protected $attributes = ['status' => 'pending'];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(ChangeActivity::class, 'change_activity_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function name(): string
    {
        return $this->user?->name ?? $this->person?->display_name ?? 'Onbekend';
    }
}
