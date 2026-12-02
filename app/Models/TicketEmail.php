<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Verstuurde (of ontvangen) e-mail bij een melding. */
class TicketEmail extends Model
{
    protected $fillable = ['direction', 'from', 'to', 'cc', 'subject', 'format', 'body', 'mail_action_id', 'sent_by', 'status', 'error'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function action(): BelongsTo
    {
        return $this->belongsTo(MailAction::class, 'mail_action_id');
    }
}
