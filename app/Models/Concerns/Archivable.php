<?php

namespace App\Models\Concerns;

use App\Models\LookupValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Archiveren i.p.v. verwijderen. Gearchiveerde kaarten verdwijnen uit keuzelijsten.
 * Bij archiveren kan een reden uit de opzoeklijst "Reden voor archiveren" worden vastgelegd.
 */
trait Archivable
{
    public function initializeArchivable(): void
    {
        $this->mergeCasts(['archived_at' => 'datetime']);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull($this->qualifyColumn('archived_at'));
    }

    public function archiveReason(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'archive_reason_id');
    }

    public function archive(?int $reasonId = null): void
    {
        $this->forceFill(['archived_at' => now(), 'archive_reason_id' => $reasonId])->save();
    }

    public function restore(): void
    {
        $this->forceFill(['archived_at' => null, 'archive_reason_id' => null])->save();
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** Naam van de reden (voor de balk "Gearchiveerd op …" en de geschiedenis). */
    public function archiveReasonName(): ?string
    {
        return $this->archive_reason_id ? $this->archiveReason?->name : null;
    }

    /** Gekozen reden uit het archiveervenster (veld archive_reason_id), gecontroleerd tegen de opzoeklijst. */
    public static function archiveReasonFrom(Request $request): ?int
    {
        $data = $request->validate([
            'archive_reason_id' => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'archive_reasons')],
        ]);

        return isset($data['archive_reason_id']) ? (int) $data['archive_reason_id'] : null;
    }
}
