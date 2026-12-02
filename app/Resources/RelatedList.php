<?php

namespace App\Resources;

use Illuminate\Support\Collection;

/** Tabblad met gekoppelde kaarten op een kaart (bv. Personen op een organisatie). */
class RelatedList
{
    /**
     * @param  class-string<resource>  $resource
     * @param  string|null  $prefill  veld dat bij "Nieuw" vooraf ingevuld wordt met de huidige kaart
     * @param  string|null  $pivot  naam van een veel-op-veel-relatie op de eigenaar (koppelen = attach/detach, geen "Nieuw")
     * @param  bool|null  $linkable  false = alleen "Nieuw" en openen, geen bestaande koppelen/ontkoppelen (onderdelen die
     *                               alleen bij deze kaart horen, bv. locaties van een vestiging)
     */
    public static function make(string $key, string $label, Collection $models, string $resource, ?string $prefill = null, ?string $pivot = null, ?string $group = null, ?bool $linkable = null): array
    {
        $r = new $resource;

        return [
            'key' => $key,
            'label' => $label,
            'count' => $models->count(),
            'resource' => $resource::slug(),
            'icon' => $resource::icon(),
            'prefill' => $pivot ? null : $prefill,
            'pivot' => $pivot,
            'group' => $group, // subtabblad onder dit tabblad (bv. Koppelingen)
            'linkable' => $linkable ?? ($pivot !== null || $resource !== OperatorResource::class), // een behandelaar maak je aan via de persoon
            'max' => ! $pivot && $resource === OperatorResource::class ? 1 : null,
            'columns' => $r->columns(),
            'rows' => $models->map(fn ($m) => ['id' => $m->getKey(), 'title' => $r->title($m), 'subtitle' => $r->subtitle($m)] + $r->row($m))->values()->all(),
        ];
    }
}
