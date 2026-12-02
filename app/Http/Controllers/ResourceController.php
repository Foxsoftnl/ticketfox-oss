<?php

namespace App\Http\Controllers;

use App\Imports\Links;
use App\Models\Setting;
use App\Resources\PermissionGroupResource;
use App\Resources\Registry;
use App\Resources\Resource;
use App\Support\Audit;
use App\Support\AuditLogQuery;
use App\Support\UsageCheck;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Generiek overzicht + kaart voor alle kaartsoorten (zie app/Resources).
 */
class ResourceController extends Controller
{
    public function index(Request $request, string $resource): Response
    {
        $r = $this->authorizeFor($request, $resource, 'read');

        $query = $r->query();
        // Alleen actieve (standaard), alleen gearchiveerde of alles; ?gearchiveerd=1 (oude links) = alleen gearchiveerde
        $archief = in_array($request->query('archief'), ['actief', 'gearchiveerd', 'alle'], true)
            ? (string) $request->query('archief') : ($request->boolean('gearchiveerd') ? 'gearchiveerd' : 'actief');
        match ($archief) {
            'gearchiveerd' => $query->whereNotNull($query->getModel()->qualifyColumn('archived_at')),
            'alle' => null,
            default => $query->active(),
        };

        if ($term = trim((string) $request->query('q'))) {
            $r->search($query, $term);
        }
        $filterValues = collect($r->filters())->mapWithKeys(function ($f) use ($request) {
            $v = (string) $request->query($f['key'], $f['default']);

            return [$f['key'] => array_key_exists($v, $f['options']) ? $v : $f['default']];
        })->all();
        $r->applyFilters($query, $filterValues);
        $sort = (string) $request->query('sort', '');
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        if (! $sort || ! $r->applySort($query, $sort, $dir)) {
            $sort = '';
            $r->defaultOrder($query);
        }

        $summary = $r->summary((clone $query)->reorder());
        $page = $query->paginate(50)->withQueryString();

        return Inertia::render('resource/index', [
            'meta' => $this->meta($request, $r),
            'summary' => $summary,
            'filters' => ['q' => $request->query('q', ''), 'archief' => $archief, 'sort' => $sort, 'dir' => $dir, 'values' => (object) $filterValues],
            'rows' => collect($page->items())->map(fn (Model $m) => [
                'id' => $m->getKey(),
                'title' => $r->title($m),
                'subtitle' => $r->subtitle($m),
                'cells' => $r->row($m),
                'preview' => collect($r->preview($m))->filter(fn ($p) => filled($p[1]))->values()->all(),
                'flags' => (object) $r->rowFlags($m),
            ])->all(),
            'pagination' => ['current' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem()],
        ]);
    }

    /**
     * Overzicht met een vooraf bepaalde set (bv. Zoekresultaten van meldingen): zelfde kolommen, sorteren en voorbeeld
     * als het gewone overzicht. Zonder gekozen sortering in de volgorde van $orderIds (overeenkomst).
     *
     * @param  list<int>  $orderIds
     */
    public function listOf(Request $request, Resource $r, Builder $query, array $orderIds, array $meta): Response
    {
        $sort = (string) $request->query('sort', '');
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        if (! $sort || ! $r->applySort($query, $sort, $dir)) {
            $sort = '';
            if ($orderIds) {
                $query->orderByRaw('array_position(array['.implode(',', array_map('intval', $orderIds)).']::bigint[], '.$query->getModel()->qualifyColumn('id').'::bigint)');
            }
        }
        $page = $query->paginate(50)->withQueryString();

        return Inertia::render('resource/index', [
            'meta' => array_merge($this->meta($request, $r), ['filterDefs' => []], $meta),
            'filters' => ['q' => $request->query('q', ''), 'archief' => 'actief', 'sort' => $sort, 'dir' => $dir, 'values' => (object) []],
            'rows' => collect($page->items())->map(fn (Model $m) => [
                'id' => $m->getKey(),
                'title' => $r->title($m),
                'subtitle' => $r->subtitle($m),
                'cells' => $r->row($m),
                'preview' => collect($r->preview($m))->filter(fn ($p) => filled($p[1]))->values()->all(),
                'flags' => (object) $r->rowFlags($m),
            ])->all(),
            'pagination' => ['current' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem()],
        ]);
    }

    public function create(Request $request, string $resource): Response
    {
        $r = $this->authorizeFor($request, $resource, 'create');

        $values = $r->defaults();
        // Vooraf invullen vanuit een tabblad (bv. "Nieuwe persoon" op een organisatiekaart)
        foreach ($request->query() as $key => $value) {
            if (in_array($key, $r->fillable(), true) && is_scalar($value)) {
                $values[$key] = is_numeric($value) ? (int) $value : $value;
            }
        }

        return Inertia::render('resource/card', [
            'meta' => $this->meta($request, $r),
            'record' => null,
            'sections' => self::sectionsFor($r, $request->user()),
            'values' => $values,
            'labels' => $this->relationLabels($r, $values),
            'tabs' => [],
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $r = $this->authorizeFor($request, $resource, 'create');
        $data = $request->validate($r->rules(null), [], $r->attributeNames());

        $class = $r::model();
        $model = new $class;
        $r->fill($model, $data);

        return redirect('/'.$r::slug().'/'.$model->getKey())
            ->with('replaced_tab', '/'.$r::slug().'/nieuw'); // alleen bijzondere meldingen (bv. uitnodiging verstuurd)
    }

    public function show(Request $request, string $resource, int $id): Response
    {
        $r = $this->authorizeFor($request, $resource, 'read');
        $model = $r->query()->findOrFail($id);
        $values = $r->values($model);

        return Inertia::render('resource/card', [
            'meta' => $this->meta($request, $r),
            'record' => [
                'id' => $model->getKey(),
                'title' => $r->title($model),
                'subtitle' => $r->subtitle($model),
                'archived' => (bool) $model->archived_at,
                'archive_reason' => method_exists($model, 'archiveReasonName') ? $model->archiveReasonName() : null,
                'cannotArchive' => $r->cannotArchive($model),
                // Wat er bij verwijderen meegaat (bv. "De 3 locaties van deze kaart worden ook verwijderd.")
                'deleteNote' => $this->deleteNote($r, $model),
                'actions' => $r->actions($model),
                'createActions' => $r->createActions($model),
                'saveCheck' => $r->saveCheckUrl($model),
                'created_at' => $model->created_at?->format('d-m-Y H:i'),
                'updated_at' => $model->updated_at?->format('d-m-Y H:i'),
            ],
            'sections' => self::sectionsFor($r, $request->user()),
            'values' => $values,
            'labels' => $this->relationLabels($r, $values),
            'tabs' => $r->tabs($model),
            // Geschiedenis: alles uit het auditlog over deze kaart en wat eronder hangt
            'history' => fn () => AuditLogQuery::query(AuditLogQuery::filters(['kaart' => class_basename($model).':'.$model->getKey()]))
                ->latest('id')->limit(300)->get()->map(fn ($l) => AuditLogQuery::row($l))->all(),
        ]);
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $r = $this->authorizeFor($request, $resource, 'write');
        $model = $r->query()->findOrFail($id);
        $this->abortIfArchived($model);
        $data = $request->validate($r->rules($model), [], $r->attributeNames());
        $r->fill($model, $data);

        return back();
    }

    public function archive(Request $request, string $resource, int $id): RedirectResponse
    {
        $r = $this->authorizeFor($request, $resource, 'archive');
        $model = $r->query()->findOrFail($id);

        if ($reason = $r->cannotArchive($model)) {
            return back()->with('notice', ['title' => __(':type cannot be archived', ['type' => __($r::singular())]), 'message' => $reason]);
        }
        $model->archive($model::archiveReasonFrom($request));
        if (method_exists($model, 'logSystem')) {
            $reason = $model->archiveReasonName();
            $model->logSystem($reason ? __('Archived (reason: :reason)', ['reason' => $reason]) : __('Archived'));
        }

        return back();
    }

    /**
     * Kaart definitief verwijderen (recht "Verwijderen"). Alleen als hij nergens meer gebruikt wordt;
     * anders een melding waar hij nog gebruikt wordt, met het advies te archiveren. Gekoppelde regels die alleen bij
     * deze kaart horen (bv. groepslidmaatschap) gaan mee.
     */
    public function destroy(Request $request, string $resource, int $id): RedirectResponse
    {
        $r = $this->authorizeFor($request, $resource, 'delete');
        $model = $r->query()->findOrFail($id);
        if ($reason = $r->cannotArchive($model)) {
            return back()->with('notice', ['title' => __(':type cannot be deleted', ['type' => __($r::singular())]), 'message' => str_replace(['archiveren', 'archive'], ['verwijderen', 'delete'], $reason)]);
        }
        // Ook polymorfe koppelingen (bv. een asset toegewezen aan deze persoon of vestiging) tellen als gebruik
        if ($used = [...UsageCheck::usedIn($model), ...Links::morphUsedIn($model)]) {
            return back()->with('notice', ['title' => __(':type cannot be deleted', ['type' => __($r::singular())]),
                'message' => __('This card is still used in: :places.', ['places' => implode(', ', $used)])."\n\n".__('Archive the card instead: then everything that refers to it stays correct.')]);
        }
        // Onderdelen die meegaan (bv. locaties van een vestiging) mogen zelf nergens gebruikt worden
        foreach ($r->ownedChildren($model) as $owned) {
            foreach ($owned['models'] as $child) {
                if ($used = Links::usedIn($child, $owned['ignore'] ?? [])) {
                    $name = $child->getAttribute('name') ?? trim($child->getAttribute('first_name').' '.$child->getAttribute('last_name'));

                    return back()->with('notice', ['title' => __(':type cannot be deleted', ['type' => __($r::singular())]),
                        'message' => __('Deleting also removes the :items, but \':name\' is still used in: :places.', ['items' => __($owned['label']), 'name' => $name, 'places' => implode(', ', $used)])
                            ."\n\n".__('Archive the card instead, or remove those links first.')]);
                }
            }
        }
        DB::transaction(function () use ($r, $model) {
            foreach ($r->ownedChildren($model) as $owned) {
                $owned['models']->each->delete();
            }
            $model->delete();
        });

        return back()->with('deleted', "/{$r::slug()}/{$id}");
    }

    /** Waarschuwing in het verwijdervenster: wat er meegaat. */
    protected function deleteNote(Resource $r, Model $model): ?string
    {
        $parts = [];
        $plural = false;
        foreach ($r->ownedChildren($model) as $owned) {
            if ($n = $owned['models']->count()) {
                $parts[] = $n === 1 ? __('the :item', ['item' => __($owned['singular'])]) : __('the :count :items', ['count' => $n, 'items' => __($owned['label'])]);
                $plural = $plural || $n > 1;
            }
        }

        return $parts ? trans_choice('Also :items of this card will be deleted.|Also :items of this card will be deleted.', count($parts) === 1 && ! $plural ? 1 : 2,
            ['items' => implode(' '.__('and').' ', $parts)]) : null;
    }

    public function restore(Request $request, string $resource, int $id): RedirectResponse
    {
        $r = $this->authorizeFor($request, $resource, 'archive');
        $model = $r->query()->findOrFail($id);
        $model->restore();
        if (method_exists($model, 'logSystem')) {
            $model->logSystem(__('Unarchived'));
        }

        return back();
    }

    /**
     * Bestaande kaart koppelen aan / ontkoppelen van deze kaart via een tabblad (bv. persoon → organisatie).
     */
    public function link(Request $request, string $resource, int $id, string $tab): RedirectResponse
    {
        [$owner, $targetResource, $column, $pivot] = $this->relatedTab($request, $resource, $id, $tab);
        $data = $request->validate([
            'target_id' => ['required_without:target_ids', 'integer'],
            'target_ids' => ['array', 'max:200'],
            'target_ids.*' => ['integer'],
            'unlink' => ['boolean'],
        ]);
        $unlink = $request->boolean('unlink');
        $targets = $targetResource->query()->whereKey($data['target_ids'] ?? [$data['target_id']])->get();
        abort_if($targets->isEmpty(), 404);

        foreach ($targets as $target) {
            if ($pivot) {
                $changed = $unlink ? $owner->{$pivot}()->detach($target->getKey()) : count($owner->{$pivot}()->syncWithoutDetaching([$target->getKey()])['attached']);
                if ($changed) {
                    Audit::linked($owner, $target, $unlink);
                }
            } elseif ($unlink) {
                abort_unless((int) $target->{$column} === $owner->getKey(), 422);
                $target->forceFill([$column => null])->save();
            } else {
                $target->forceFill([$column => $owner->getKey()])->save();
            }
        }

        $what = $targets->count() === 1 ? $targetResource->title($targets->first()) : __(':count cards', ['count' => $targets->count()]);

        return back();
    }

    /** @return array{0: Model, 1: resource, 2: string|null, 3: string|null} */
    protected function relatedTab(Request $request, string $resource, int $id, string $tab): array
    {
        $r = $this->authorizeFor($request, $resource, 'read');
        $owner = $r->query()->findOrFail($id);
        $def = collect($r->tabs($owner))->firstWhere('key', $tab) ?? abort(404);
        abort_unless($def['prefill'] || $def['pivot'], 404);
        // Onderdelen die bij precies één kaart horen (bv. locaties van een vestiging) koppel je niet los
        abort_if(($def['linkable'] ?? true) === false, 422, __('This item belongs to this card and cannot be linked or unlinked separately.'));

        if ($def['pivot']) {
            // Veel-op-veel: de eigenaar wordt gewijzigd; rechten koppelen mag alleen wie rechtengroepen beheert
            $this->authorizeFor($request, $resource, 'write');
            $target = $this->authorizeFor($request, $def['resource'], 'read');
            if (in_array(PermissionGroupResource::slug(), [$resource, $def['resource']], true)) {
                abort_unless($request->user()->permits(PermissionGroupResource::permission(), 'write'), 403);
            }

            return [$owner, $target, null, $def['pivot']];
        }

        $target = $this->authorizeFor($request, $def['resource'], 'write');

        return [$owner, $target, $def['prefill'], null];
    }

    /** Zoeken voor keuzelijsten (relatievelden). */
    public function lookup(Request $request, string $resource): JsonResponse
    {
        // Behandelaar(sgroep) kiezen op een kaart mag iedere behandelaar (zoals op de melding), ook zonder beheerrecht
        $r = in_array($resource, ['behandelaars', 'behandelaarsgroepen'], true)
            ? Registry::resolve($resource)
            : $this->authorizeFor($request, $resource, 'read');
        $query = $r->query()->active();

        if ($term = trim((string) $request->query('q'))) {
            $r->search($query, $term);
        }
        foreach ((array) $request->query('where', []) as $column => $value) {
            if (in_array($column, $r->fillable(), true) && filled($value)) {
                $query->where($column, $value);
            }
        }
        $r->defaultOrder($query);

        // Tabelvorm voor het koppelvenster: zelfde kolommen als het overzicht
        if ($request->boolean('tabel')) {
            return response()->json([
                'columns' => $r->columns(),
                'rows' => $query->limit(200)->get()->map(fn ($m) => ['id' => $m->getKey(), 'title' => $r->title($m)] + $r->row($m))->values(),
            ]);
        }

        return response()->json($query->limit(min(200, max(1, $request->integer('limit', 25))))->get()->map(fn ($m) => $r->option($m))->values());
    }

    protected function authorizeFor(Request $request, string $slug, string $action): Resource
    {
        $r = Registry::resolve($slug);
        abort_unless($r::allows($request->user(), $action), 403, __('You do not have permission for this action.'));

        return $r;
    }

    protected function meta(Request $request, Resource $r): array
    {
        $user = $request->user();

        return [
            'slug' => $r::slug(),
            'singular' => $r::singular(),
            'newLabel' => $r::newLabel(),
            'plural' => $r::plural(),
            'title' => $r->indexTitle(),
            'base' => $r->indexUrl(),
            'createUrl' => $r->createUrl(),
            'filterDefs' => $r->filters(),
            'viewKey' => $r->viewKey(),
            // Eigen inrichting van dit overzicht (bv. per behandelaarsgroep), anders die van het bredere overzicht
            'columnPrefs' => $this->viewPref($r, fn ($k) => $user->preference('columns.'.$k) ?? Setting::get('view_defaults.'.$k)),
            'columnDefaults' => $this->viewPref($r, fn ($k) => Setting::get('view_defaults.'.$k)),
            'previewPrefs' => $this->viewPref($r, fn ($k) => $user->preference('preview.'.$k) ?? Setting::get('preview_defaults.'.$k)),
            'previewDefaults' => $this->viewPref($r, fn ($k) => Setting::get('preview_defaults.'.$k)),
            // Opgeslagen weergaven (kolommen + voorbeeld) om te kiezen bij elk overzicht van deze soort
            'viewTemplates' => array_values((array) Setting::get('view_templates.'.$r::slug(), [])),
            'canEditDefaults' => $user->permits('admin.settings', 'write'),
            'icon' => $r::icon(),
            'columns' => collect($r->columns())->map(fn ($c) => $c + ['sortable' => array_key_exists($c['key'], $r->sorts())])->all(),
            'bulk' => $r->bulkActions(),
            'can' => collect(['read', 'write', 'create', 'archive', 'delete'])->mapWithKeys(fn ($a) => [$a => $r::allows($user, $a)])->all(),
        ];
    }

    /** Eerste inrichting die bestaat, van specifiek (dit overzicht) naar algemeen. */
    protected function viewPref(Resource $r, callable $get): mixed
    {
        foreach ($r->viewKeys() as $k) {
            if (($v = $get($k)) !== null) {
                return $v;
            }
        }

        return null;
    }

    /** Huidige labels van relatievelden, zodat de keuzelijst de gekozen waarde kan tonen. */
    protected function relationLabels(Resource $r, array $values): array
    {
        $labels = [];
        foreach ($r->sections() as $section) {
            foreach ($section['fields'] as $field) {
                if (($field['type'] ?? null) !== 'relation' || empty($values[$field['name']])) {
                    continue;
                }
                $target = Registry::resolve($field['resource']);
                if ($model = $target->query()->find($values[$field['name']])) {
                    $labels[$field['name']] = $target->option($model);
                }
            }
        }

        return $labels;
    }

    /**
     * Secties met een eigen recht ('permission', bv. spampreventie bij een mailbox): weg zonder leesrecht,
     * alleen-lezen zonder schrijfrecht.
     *
     * @return list<array<string, mixed>>
     */
    protected static function sectionsFor($r, $user): array
    {
        $out = [];
        foreach ($r->sections() as $section) {
            $perm = $section['permission'] ?? null;
            if ($perm && ! $user?->permits($perm, 'read')) {
                continue;
            }
            if ($perm && ! $user?->permits($perm, 'write')) {
                $section['fields'] = array_map(fn ($f) => ['readonly' => true] + $f, $section['fields']);
            }
            $out[] = $section;
        }

        return $out;
    }
}
