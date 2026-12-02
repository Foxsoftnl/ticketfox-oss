<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\KnowledgeItem;
use App\Resources\Registry;
use App\Support\Modules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Snelzoeken over alle kaartsoorten waar de behandelaar leesrechten op heeft.
 */
class SearchController extends Controller
{
    /** Kaartsoorten met een eigen zoekstand (Meldingen, Wijzigingen, Problemen): niet in Algemeen. */
    public const OWN_MODE = ['meldingen', 'wijzigingen', 'activiteiten', 'problemen'];

    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $user = $request->user();
        $groups = [];

        // Volledig nummer geplakt (bv. A2611 057, W2611 010, 26 11 27 002): die kaart tonen, ook uit de eigen zoekstanden
        $compact = mb_strtoupper(preg_replace('/\s+/', '', $term) ?? '');
        if (preg_match('/\d{3}$/', $compact)) {
            foreach (self::OWN_MODE as $slug) {
                $class = Registry::all()[$slug] ?? null;
                if (! $class || ! $class::allows($user, 'read')) {
                    continue;
                }
                $r = new $class;
                $hit = $r->query()->whereRaw("upper(replace(number, ' ', '')) = ?", [$compact])->first();
                if ($hit) {
                    $groups[] = ['resource' => $slug, 'label' => $class::plural(), 'icon' => $class::icon(),
                        'items' => [['id' => $hit->getKey(), 'label' => $r->title($hit), 'sub' => $r->subtitle($hit), 'url' => "/{$slug}/{$hit->getKey()}"]]];
                }
            }
        }

        foreach (Registry::all() as $slug => $class) {
            // Meldingen, wijzigingen (en activiteiten) en problemen hebben een eigen zoekstand
            if (in_array($slug, self::OWN_MODE, true) || ! $class::allows($user, 'read')) {
                continue;
            }
            $r = new $class;
            $query = $r->query()->active();
            $r->search($query, $term);
            $r->defaultOrder($query);
            $items = $query->limit(6)->get();

            if ($items->isNotEmpty()) {
                $groups[] = [
                    'resource' => $slug,
                    'label' => $class::plural(),
                    'icon' => $class::icon(),
                    'items' => $items->map(fn ($m) => ['id' => $m->getKey(), 'label' => $r->title($m), 'sub' => $r->subtitle($m), 'url' => "/{$slug}/{$m->getKey()}"])->all(),
                ];
            }
        }

        // Assets (Asset Management): alleen middelsoorten waar de behandelaar leesrecht op heeft
        if ($user->permitsAnyAsset('read')) {
            $types = $user->assetTypesFor('read');
            $assets = Asset::query()->whereNull('archived_at')->with('type:id,name')
                ->when($types !== null, fn ($q) => $q->whereIn('asset_type_id', $types))
                ->matching($term)->orderBy('number')->limit(6)->get();
            if ($assets->isNotEmpty()) {
                $groups[] = [
                    'resource' => 'assets', 'label' => __('Assets'), 'icon' => 'asset',
                    'items' => $assets->map(fn (Asset $a) => ['id' => $a->id, 'label' => $a->number,
                        'sub' => collect([$a->type?->name, $a->data['naam'] ?? null, $a->summary])->filter()->unique()->implode(' · '), 'url' => "/assets/{$a->id}"])->all(),
                ];
            }
        }

        // Kennisitems: nummer (KI 000027) of woorden uit titel, omschrijving en inhoud
        if (Modules::enabled('knowledge') && $user->permits('knowledge.items', 'read')) {
            $items = KnowledgeItem::query()->whereNull('archived_at')->search($term)->with('folder:id,name')->limit(6)->get();
            if ($items->isNotEmpty()) {
                $groups[] = [
                    'resource' => 'kennis', 'label' => __('Knowledge articles'), 'icon' => 'knowledge',
                    'items' => $items->map(fn (KnowledgeItem $k) => ['id' => $k->id, 'label' => $k->title,
                        'sub' => collect([$k->number, $k->folder?->name])->filter()->implode(' · '), 'url' => "/kennis/{$k->id}"])->all(),
                ];
            }
        }

        return response()->json($groups);
    }
}
