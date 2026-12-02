<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Akkoordverzoek aan de manager van de aanvrager (Goedkeuringen in de selfserviceportal). */
class PortalApproval extends Model
{
    protected $fillable = ['subject_type', 'subject_id', 'requester_id', 'approver_id', 'portal_form_id', 'status', 'note', 'decided_at'];

    protected $casts = ['decided_at' => 'datetime'];

    protected $attributes = ['status' => 'pending'];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'requester_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'approver_id');
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(PortalForm::class, 'portal_form_id');
    }
}
