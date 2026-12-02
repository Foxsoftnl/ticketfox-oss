<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasAssetLinks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Overeenkomst van een persoon over een of meer assets (bv. leenlaptop): Te ondertekenen → Ondertekend → Beëindigd.
 * De assets hangen eraan via de objectkoppelingen (zoals bij problemen en contracten).
 */
class Agreement extends Model
{
    use Archivable, HasAssetLinks;

    public const STATUSES = ['to_sign' => 'To sign', 'signed' => 'Signed', 'ended' => 'Ended'];

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['signed_at' => 'datetime', 'ended_at' => 'datetime'];

    protected $hidden = ['signature'];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(AgreementTemplate::class, 'agreement_template_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('name');
    }

    public function statusLabel(): string
    {
        return isset(self::STATUSES[$this->status]) ? __(self::STATUSES[$this->status]) : $this->status;
    }
}
