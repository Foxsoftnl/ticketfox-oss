<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Gebeurtenis (trigger) uit Actiebeheer: aanmaken / wijzigen kaart of kaartdatum, met voorwaarden. */
class ActionEvent extends Model
{
    use Archivable;

    /** Waar de gebeurtenis over gaat. */
    public const SUBJECTS = ['ticket' => 'Ticket', 'asset' => 'Asset card'];

    /** Soorten per onderwerp. */
    public const TRIGGERS_BY_SUBJECT = [
        'ticket' => [
            'created' => 'Ticket created', 'updated' => 'Ticket changed', 'escalated' => 'Escalated to second line',
            'completed' => 'Resolving a ticket', 'closed' => 'Closing a ticket', 'reopened' => 'Reopening a ticket', 'date' => 'Card date',
        ],
        'asset' => [
            'asset_created' => 'Asset created', 'asset_updated' => 'Asset changed',
            'asset_assigned' => 'Asset assigned (to person, site or organisation)', 'asset_unassigned' => 'Asset assignment removed',
            'agreement_to_sign' => 'Agreement ready to sign (Contract management)',
        ],
    ];

    public const TRIGGERS = self::TRIGGERS_BY_SUBJECT['ticket'] + self::TRIGGERS_BY_SUBJECT['asset'];

    public const DATE_FIELDS = ['created_at' => 'Registration date', 'deadline_at' => 'Target date', 'completed_at' => 'Resolved', 'closed_at' => 'Closed'];

    /** Hoe een gekoppelde mail gaat als een behandelaar de melding opslaat (werkplek). */
    public const OPERATOR_MODES = [
        'review' => 'Open a tab to check and send',
        'ask' => 'Ask first whether to send the email',
        'send' => 'Send immediately',
        'skip' => 'Do not send',
    ];

    /** Hoe een gekoppelde mail gaat zonder behandelaar (selfserviceportal, mailimport, planner). */
    public const AUTO_MODES = ['send' => 'Send immediately', 'skip' => 'Do not send'];

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['lines' => 'array', 'conditions' => 'array', 'active' => 'boolean', 'review' => 'boolean', 'date_offset' => 'integer'];

    public function actions(): BelongsToMany
    {
        // Per koppeling een eigen ALS-voorwaarde (alleen deze mail als …) en volgorde
        return $this->belongsToMany(MailAction::class)->withPivot(['match', 'conditions', 'position', 'operator_mode', 'auto_mode'])->orderByPivot('position');
    }
}
