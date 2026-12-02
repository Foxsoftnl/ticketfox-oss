<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** E-mailactie (sjabloon) uit Actiebeheer. */
class MailAction extends Model
{
    use Archivable;

    protected $fillable = ['name', 'lines', 'active', 'manual', 'from_address', 'to', 'cc', 'subject', 'format', 'body', 'description'];

    protected $casts = ['lines' => 'array', 'active' => 'boolean', 'manual' => 'boolean'];

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(ActionEvent::class)->withPivot(['match', 'conditions', 'position', 'operator_mode', 'auto_mode']);
    }

    /** Gericht aan de aanmelder (anders: interne mail, bv. aan de servicedesk). */
    public function forCaller(): bool
    {
        return str_contains(mb_strtolower($this->to.' '.$this->cc), '[e-mail_aanmelder]');
    }

    /** Standaard bij een nieuwe koppeling: mail aan de aanmelder eerst als tabblad, interne mail direct. */
    public function defaultLinkModes(): array
    {
        return ['operator_mode' => $this->forCaller() ? 'review' : 'send', 'auto_mode' => 'send'];
    }
}
