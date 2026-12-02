<?php

namespace App\Support;

use App\Models\Asset;
use App\Models\AssetRelation;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Relatiegrafiek van middelen (ouder → kind) met storingsinformatie, voor de boomweergaven (lijst, organogram, impact):
 * welk middel is niet operationeel, welk middel wordt daardoor geraakt (iets erboven ligt eruit) en waar zit onder een
 * tak een storing. Alles in één keer in het geheugen; het aantal relaties per omgeving is beperkt.
 */
class AssetGraph
{
    /** @var array<int, list<int>> */
    protected array $children = [];

    /** @var array<int, list<int>> */
    protected array $parents = [];

    /** @var array<int, bool> */
    protected array $operational = [];

    public function __construct()
    {
        foreach (AssetRelation::where('kind', 'parent')->get(['asset_id', 'related_asset_id']) as $r) {
            $this->children[$r->asset_id][] = $r->related_asset_id;
            $this->parents[$r->related_asset_id][] = $r->asset_id;
        }
        $this->operational = Asset::query()->pluck('operational', 'id')->map(fn ($v) => $v === null ? true : (bool) $v)->all();
    }

    /** @return list<int> */
    public function walk(int $id, string $direction): array
    {
        $map = $direction === 'down' ? $this->children : $this->parents;
        $seen = [];
        $queue = [$id];
        while ($queue) {
            $next = [];
            foreach ($queue as $q) {
                foreach ($map[$q] ?? [] as $n) {
                    if (! isset($seen[$n]) && $n !== $id) {
                        $seen[$n] = true;
                        $next[] = $n;
                    }
                }
            }
            $queue = $next;
        }

        return array_keys($seen);
    }

    public function isDown(int $id): bool
    {
        return ! ($this->operational[$id] ?? true);
    }

    /** Middelen erboven (ouders, grootouders, …) die niet operationeel zijn: hierdoor wordt dit middel geraakt. @return list<int> */
    public function downAbove(int $id): array
    {
        return array_values(array_filter($this->walk($id, 'up'), fn ($a) => $this->isDown($a)));
    }

    /** Aantal niet-operationele middelen onder dit middel. */
    public function downBelow(int $id): int
    {
        return count(array_filter($this->walk($id, 'down'), fn ($a) => $this->isDown($a)));
    }

    /**
     * Het middel met al zijn voorouders en nakomelingen (+ gelijkwaardig gekoppelde), knooppunten met status en de
     * ouder→kind-lijnen daartussen. Middelen van soorten zonder leesrecht vallen weg.
     *
     * @return array{root: int, nodes: list<array<string, mixed>>, edges: list<array{0: int, 1: int}>, related: list<int>}
     */
    public function around(Asset $asset, User $user, int $max = 500): array
    {
        $up = $this->walk($asset->id, 'up');
        $down = array_slice($this->walk($asset->id, 'down'), 0, $max);
        $related = AssetRelation::where('kind', 'related')->where(fn ($q) => $q->where('asset_id', $asset->id)->orWhere('related_asset_id', $asset->id))
            ->get()->map(fn ($r) => $r->asset_id === $asset->id ? $r->related_asset_id : $r->asset_id)->all();
        $ids = array_values(array_unique([$asset->id, ...$up, ...$down, ...$related]));

        $types = $user->assetTypesFor('read');
        $assets = Asset::with('type')->whereIn('id', $ids)
            ->when($types !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('asset_type_id', $types)->orWhere('id', $asset->id)))
            ->get()->keyBy('id');
        $numbers = Asset::whereIn('id', array_merge(...array_map(fn ($id) => $this->downAbove($id), $assets->keys()->all())) ?: [0])->pluck('number', 'id');

        $relatedCounts = [];
        foreach (AssetRelation::where('kind', 'related')->where(fn ($q) => $q->whereIn('asset_id', $assets->keys())->orWhereIn('related_asset_id', $assets->keys()))
            ->get(['asset_id', 'related_asset_id']) as $r) {
            $relatedCounts[$r->asset_id] = ($relatedCounts[$r->asset_id] ?? 0) + 1;
            $relatedCounts[$r->related_asset_id] = ($relatedCounts[$r->related_asset_id] ?? 0) + 1;
        }
        $nodes = $assets->map(function (Asset $a) use ($numbers, $relatedCounts) {
            $above = $this->downAbove($a->id);

            return [
                'id' => $a->id, 'number' => $a->number, 'type' => $a->type?->name, 'icon' => $a->type?->icon, 'summary' => $a->summary,
                'name' => is_array($a->data) ? ($a->data['naam'] ?? null) : null,
                'archived' => (bool) $a->archived_at,
                'down' => $this->isDown($a->id),
                // Geraakt: iets erboven is niet operationeel (dichtstbijzijnde eerst)
                'affected_by' => collect($above)->map(fn ($id) => $numbers[$id] ?? null)->filter()->values()->all(),
                'down_below' => $this->downBelow($a->id),
                'parents' => count($this->parents[$a->id] ?? []),
                'children' => count($this->children[$a->id] ?? []),
                // Gelijkwaardig gekoppeld (universum: alleen een + als er nog iets te tonen is)
                'related_count' => $relatedCounts[$a->id] ?? 0,
            ];
        })->values()->all();

        $edges = [];
        foreach ($assets->keys() as $p) {
            foreach ($this->children[$p] ?? [] as $c) {
                if ($assets->has($c)) {
                    $edges[] = [$p, $c];
                }
            }
        }

        return ['root' => $asset->id, 'nodes' => $nodes, 'edges' => $edges, 'related' => array_values(array_filter($related, fn ($id) => $assets->has($id)))];
    }

    /** @return Collection<int, int> */
    public function childIds(int $id): Collection
    {
        return collect($this->children[$id] ?? []);
    }
}
