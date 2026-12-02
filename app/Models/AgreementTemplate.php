<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Sjabloon voor een overeenkomst (bv. gebruikersovereenkomst bruikleen) met plaatsaanduidingen. */
class AgreementTemplate extends Model
{
    use Archivable;

    public const PLACEHOLDERS = ['{naam}', '{organisatie}', '{asset}', '{serienummer}', '{assets-lijst}', '{datum}'];

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['active' => 'boolean'];

    public const KINDS = ['text' => 'Text', 'pdf' => 'PDF file'];

    /** Bij soort "Pdf-bestand": het geüploade document (de laatste pdf). */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest('id');
    }

    public function pdf(): ?Attachment
    {
        return $this->kind === 'pdf' ? $this->attachments()->where('mime', 'application/pdf')->first() : null;
    }
}
