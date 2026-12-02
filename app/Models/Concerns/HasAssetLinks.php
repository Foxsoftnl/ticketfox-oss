<?php

namespace App\Models\Concerns;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** Gekoppelde objecten (assets) op een kaart (probleem, activiteit, kennisitem). */
trait HasAssetLinks
{
    public function linkedAssets(): MorphToMany
    {
        return $this->morphToMany(Asset::class, 'linkable', 'asset_links')->withPivot('created_at');
    }

    /** Voor de kaart: lijst gekoppelde objecten. @return list<array<string, mixed>> */
    public function linkedAssetRows(): array
    {
        return $this->linkedAssets()->with('type:id,name')->orderBy('number')->get()->map(fn (Asset $a) => [
            'id' => $a->id, 'number' => $a->number, 'type' => $a->type?->name,
            'summary' => (string) ($a->data['naam'] ?? $a->summary ?? ''), 'archived' => (bool) $a->archived_at,
        ])->values()->all();
    }
}
