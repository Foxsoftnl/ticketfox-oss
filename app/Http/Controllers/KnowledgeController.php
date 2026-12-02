<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\User;
use App\Support\Html;
use App\Support\PortalAudience;
use App\Support\SettingsSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Kennissysteem: overzicht met mappen, kennisitemkaart, suggesties in de melding. */
class KnowledgeController extends Controller
{
    /** Mappen maximaal 3 lagen diep: map → submap → submap. */
    public const MAX_FOLDER_LEVELS = 3;

    protected function can(Request $request, string $action, string $item = 'knowledge.items'): void
    {
        abort_unless($request->user()->permits($item, $action), 403);
    }

    public function index(Request $request): Response
    {
        $this->can($request, 'read');
        $folder = $request->integer('map') ?: null;
        $q = trim((string) $request->query('q', ''));
        $archived = $request->boolean('gearchiveerd');
        $news = $request->boolean('nieuws');
        $review = $request->boolean('controle');

        $items = KnowledgeItem::query()->with(['folder', 'manager:id,name'])
            // Uitgebreid zoeken: de gevonden kennisitems
            ->when($request->boolean('zoekresultaten'), fn ($w) => $w->whereKey((array) $request->session()->get('search.kennis', []) ?: [0]))
            ->when(! $archived, fn ($w) => $w->whereNull('archived_at'))
            ->when($folder, fn ($w) => $w->whereIn('folder_id', $this->folderAndChildren($folder)))
            ->when($news, fn ($w) => $w->where('is_news', true))
            ->when($review, fn ($w) => $w->where('status', 'review'))
            ->when($q !== '', fn ($w) => $w->search($q), fn ($w) => $w->orderBy('number'))
            ->limit(500)->get()
            ->map(fn (KnowledgeItem $k) => [
                'id' => $k->id, 'number' => $k->number, 'title' => $k->title, 'folder' => $k->folder?->name,
                'status' => isset(KnowledgeItem::STATUSES[$k->status]) ? __(KnowledgeItem::STATUSES[$k->status]) : $k->status, 'review' => $k->status === 'review', 'ssp' => $k->ssp !== 'hidden',
                'manager' => $k->manager?->name, 'updated_at' => $k->updated_at->format('d-m-Y'), 'archived' => (bool) $k->archived_at,
                // Beperkt tot een doelgroep in het portaal ("Alleen: Gemeente Duinwijk")
                'audience' => $k->ssp !== 'hidden' && $k->hasAudience() ? PortalAudience::label($k) : null,
            ]);

        return Inertia::render('kennis/index', [
            'items' => $items,
            'folders' => $this->folderTree($archived),
            'filters' => ['map' => $folder, 'q' => $q, 'gearchiveerd' => $archived, 'nieuws' => $news, 'controle' => $review],
            'reviewCount' => KnowledgeItem::query()->whereNull('archived_at')->where('status', 'review')->count(),
            'can' => ['create' => $request->user()->permits('knowledge.items', 'create'), 'folders' => $request->user()->permits('knowledge.settings', 'write')],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->can($request, 'create');

        return Inertia::render('kennis/card', $this->cardProps($request, null, [
            'title' => '', 'folder_id' => $request->integer('map') ?: null, 'description' => '', 'content' => '', 'operator_note' => '',
            'keywords' => '', 'status' => SettingsSchema::values('kennis-algemeen')['default_status'] ?? 'in_use', 'manager_id' => $request->user()->id, 'ssp' => 'hidden', 'ssp_from' => null, 'ssp_until' => null,
            'is_news' => $request->boolean('nieuws'), 'news_from' => null, 'news_until' => null,
            'audience' => PortalAudience::form(null),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $data = $this->validated($request);
        $item = new KnowledgeItem($data);
        $item->number = KnowledgeItem::nextNumber();
        $item->created_by = $item->updated_by = $request->user()->id;
        $item->save();

        return redirect('/kennis/'.$item->id)->with('replaced_tab', '/kennis/nieuw');
    }

    public function show(Request $request, KnowledgeItem $item): Response
    {
        $this->can($request, 'read');
        $item->views()->create(['user_id' => $request->user()->id]);

        return Inertia::render('kennis/card', $this->cardProps($request, $item, $item->only([
            'title', 'folder_id', 'description', 'content', 'operator_note', 'keywords', 'status', 'manager_id', 'ssp', 'is_news',
        ]) + ['ssp_from' => $item->ssp_from?->format('Y-m-d'), 'ssp_until' => $item->ssp_until?->format('Y-m-d'),
            'news_from' => $item->news_from?->format('Y-m-d'), 'news_until' => $item->news_until?->format('Y-m-d'),
            'audience' => PortalAudience::form($item)]));
    }

    public function update(Request $request, KnowledgeItem $item): RedirectResponse
    {
        $this->can($request, 'write');
        $this->abortIfArchived($item);
        $item->fill($this->validated($request) + ['updated_by' => $request->user()->id])->save();

        return back();
    }

    public function archive(Request $request, KnowledgeItem $item): RedirectResponse
    {
        $this->can($request, 'archive');
        $item->archived_at ? $item->restore() : $item->archive(KnowledgeItem::archiveReasonFrom($request));

        return back();
    }

    /** Definitief verwijderen (recht Kennisitems → Verwijderen); koppelingen met meldingen/problemen gaan mee. */
    public function destroy(Request $request, KnowledgeItem $item): RedirectResponse
    {
        $this->can($request, 'delete');
        $item->delete();

        return redirect('/kennis')
            ->with('replaced_tab', '/kennis/'.$item->id);
    }

    /** Suggesties (paneel rechtsonder in de melding): automatisch uit de tekst van de melding, of via het zoekveld. */
    public function suggest(Request $request): JsonResponse
    {
        $this->can($request, 'read');
        $q = trim((string) $request->query('q', ''));
        $text = (string) $request->query('tekst', '');
        $query = KnowledgeItem::query()->usable()->with('folder');

        // Tabelvorm voor de Koppelmagiër (LinkDialog)
        if ($request->boolean('tabel')) {
            $rows = ($q !== '' ? $query->search($q) : $query->orderBy('number'))->limit(200)->get();

            return response()->json([
                'columns' => [['key' => 'number', 'label' => __('Number')], ['key' => 'title', 'label' => __('Title')], ['key' => 'folder', 'label' => __('Folder')]],
                'rows' => $rows->map(fn ($k) => ['id' => $k->id, 'title' => $k->number, 'number' => $k->number, 'folder' => $k->folder?->name] + ['title' => $k->title])->values(),
            ]);
        }

        $query = $q !== '' ? $query->search($q) : $query->suggest($text);

        // Zelf zoeken: meer treffers (de lijst scrolt); suggesties bij de melding: de beste 8
        return response()->json($query->limit($q !== '' ? 30 : 8)->get()->map(fn (KnowledgeItem $k) => [
            'id' => $k->id, 'number' => $k->number, 'title' => $k->title, 'folder' => $k->folder?->name,
            'snippet' => Str::limit(trim(html_entity_decode(strip_tags((string) ($k->description ?: $k->content)))), 140),
        ]));
    }

    /** Inhoud van één kennisitem voor de dashboardwidget "Kennisitem" (titel, nummer en opgemaakte tekst). */
    public function widget(Request $request, KnowledgeItem $item): JsonResponse
    {
        $this->can($request, 'read');
        abort_unless(KnowledgeItem::query()->usable()->whereKey($item->id)->exists(), 404);

        return response()->json([
            'id' => $item->id, 'number' => $item->number, 'title' => $item->title,
            'html' => trim(($item->description ?? '').($item->content ?? '')) ?: null,
            'updated_at' => $item->updated_at?->format('d-m-Y'),
        ]);
    }

    /** Nieuwsbericht lezen (vanaf het dashboard): alleen titel en inhoud. */
    public function news(Request $request, KnowledgeItem $item): Response
    {
        $this->can($request, 'read');
        $item->views()->create(['user_id' => $request->user()->id]);

        return Inertia::render('kennis/news', [
            'item' => [
                'id' => $item->id, 'number' => $item->number, 'title' => $item->title, 'description' => $item->description, 'content' => $item->content,
                'created_at' => $item->created_at->format('d-m-Y H:i'), 'updated_at' => $item->updated_at->format('d-m-Y H:i'),
                'created_by' => User::find($item->created_by)?->name, 'updated_by' => User::find($item->updated_by)?->name,
            ],
            'canEdit' => $request->user()->permits('knowledge.items', 'write'),
        ]);
    }

    /** Voorbeeld in het suggestiepaneel (telt als bekeken). */
    public function preview(Request $request, KnowledgeItem $item): JsonResponse
    {
        $this->can($request, 'read');
        $item->views()->create(['user_id' => $request->user()->id]);

        return response()->json([
            'id' => $item->id, 'number' => $item->number, 'title' => $item->title, 'folder' => $item->folder?->path(),
            'description' => $item->description, 'content' => $item->content, 'operator_note' => $item->operator_note,
            // In het portaal alleen voor een doelgroep (bv. "Gemeente Duinwijk")
            'audience' => $item->ssp !== 'hidden' && $item->hasAudience() ? PortalAudience::label($item) : null,
        ]);
    }

    /** Nuttig / niet nuttig (feedback vanuit het suggestiepaneel). */
    public function feedback(Request $request, KnowledgeItem $item): JsonResponse
    {
        $this->can($request, 'read');
        $request->validate(['helpful' => ['required', 'boolean']]);
        $item->increment($request->boolean('helpful') ? 'helpful' : 'not_helpful');

        return response()->json(['ok' => true]);
    }

    /* ---------------------------- Mappen ---------------------------- */

    public function storeFolder(Request $request): RedirectResponse
    {
        $this->can($request, 'write', 'knowledge.settings');
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'parent_id' => ['nullable', 'integer', Rule::exists('knowledge_folders', 'id')]]);
        abort_if(! empty($data['parent_id']) && $this->folderLevel((int) $data['parent_id']) >= self::MAX_FOLDER_LEVELS, 422,
            __('Folders go at most :levels levels deep (folder → subfolder → subfolder).', ['levels' => self::MAX_FOLDER_LEVELS]));
        KnowledgeFolder::create($data);

        return back();
    }

    public function updateFolder(Request $request, KnowledgeFolder $folder): RedirectResponse
    {
        $this->can($request, 'write', 'knowledge.settings');
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:100'], 'parent_id' => ['sometimes', 'nullable', 'integer', Rule::exists('knowledge_folders', 'id')]]);
        if (array_key_exists('parent_id', $data) && $data['parent_id'] && in_array((int) $data['parent_id'], $this->folderAndChildren($folder->id), true)) {
            abort(422, __('A folder cannot be placed in itself or in one of its own subfolders.'));
        }
        if (array_key_exists('parent_id', $data) && $data['parent_id']) {
            abort_if($this->folderLevel((int) $data['parent_id']) + $this->folderHeight($folder->id) > self::MAX_FOLDER_LEVELS, 422,
                __('Folders go at most :levels levels deep (folder → subfolder → subfolder).', ['levels' => self::MAX_FOLDER_LEVELS]));
        }
        $folder->update($data);

        return back();
    }

    public function archiveFolder(Request $request, KnowledgeFolder $folder): RedirectResponse
    {
        $this->can($request, 'write', 'knowledge.settings');
        abort_if($folder->items()->whereNull('archived_at')->exists() || $folder->children()->whereNull('archived_at')->exists(), 422, __('Move the knowledge articles and subfolders first.'));
        $folder->archive(KnowledgeFolder::archiveReasonFrom($request));

        return back();
    }

    /** Gearchiveerde map terugzetten (en de bovenliggende mappen, anders is hij niet te zien). */
    public function restoreFolder(Request $request, KnowledgeFolder $folder): RedirectResponse
    {
        $this->can($request, 'write', 'knowledge.settings');
        for ($f = $folder; $f; $f = $f->parent) {
            $f->archived_at && $f->restore();
        }

        return back();
    }

    /* ---------------------------- Hulpfuncties ---------------------------- */

    /** @return array<string, mixed> */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'folder_id' => ['nullable', 'integer', Rule::exists('knowledge_folders', 'id')],
            'description' => ['nullable', 'string', 'max:100000'],
            'content' => ['nullable', 'string', 'max:200000'],
            'operator_note' => ['nullable', 'string', 'max:100000'],
            'keywords' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(array_keys(KnowledgeItem::STATUSES))],
            'manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'ssp' => ['required', Rule::in(array_keys(KnowledgeItem::SSP))],
            'ssp_from' => ['nullable', 'date', 'required_if:ssp,period'],
            'ssp_until' => ['nullable', 'date', 'after_or_equal:ssp_from', 'required_if:ssp,period'],
            'is_news' => ['boolean'],
            'news_from' => ['nullable', 'date'],
            'news_until' => ['nullable', 'date', 'after_or_equal:news_from'],
            ...PortalAudience::rules(),
        ]);
        // Beschikbaar voor (selfserviceportal): leeg = iedereen
        $data = PortalAudience::normalize($data + array_fill_keys(PortalAudience::FIELDS, null));
        foreach (['description', 'content', 'operator_note'] as $f) {
            $data[$f] = Html::isEmpty($data[$f] ?? null) ? null : Html::clean($data[$f], tables: true);
        }
        $data['keywords'] = collect(preg_split('/[,;\n]+/', (string) ($data['keywords'] ?? '')))->map(fn ($k) => trim($k))->filter()->unique()->implode(', ') ?: null;

        return $data;
    }

    protected function cardProps(Request $request, ?KnowledgeItem $item, array $values): array
    {
        $user = $request->user();
        $views = fn ($from, $to = null) => $item ? $item->views()->where('viewed_at', '>=', $from)->when($to, fn ($q) => $q->where('viewed_at', '<', $to))->count() : 0;

        return [
            'item' => $item ? [
                'id' => $item->id, 'number' => $item->number, 'archived' => (bool) $item->archived_at, 'archive_reason' => $item->archiveReasonName(),
                'created_at' => $item->created_at->format('d-m-Y H:i'), 'updated_at' => $item->updated_at->format('d-m-Y H:i'),
                'created_by' => User::find($item->created_by)?->name, 'updated_by' => User::find($item->updated_by)?->name,
                'views' => ['week' => $views(now()->startOfWeek()), 'last_week' => $views(now()->subWeek()->startOfWeek(), now()->startOfWeek()), 'month' => $views(now()->subDays(30)), 'total' => $item->views()->count()],
                'feedback' => ['helpful' => $item->helpful, 'not_helpful' => $item->not_helpful],
                'objects' => $item->linkedAssetRows(),
                'activities' => ActivityLinkController::activitiesFor($item),
                'attachments' => $item->attachments()->get()->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'size' => $a->size,
                    'url' => "/kennis/bijlagen/{$a->id}", 'viewable' => (bool) preg_match('#^(image/|application/pdf)#', (string) $a->mime)]),
                'tickets' => $item->tickets()->latest('id')->limit(50)->get(['tickets.id', 'number', 'subject', 'line'])->map(fn ($t) => ['id' => $t->id, 'number' => $t->number, 'subject' => $t->subject, 'line' => $t->line]),
            ] : null,
            'values' => $values,
            'number' => $item?->number,
            'folders' => $this->folderOptions(),
            'statuses' => collect(KnowledgeItem::STATUSES)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
            'sspOptions' => collect(KnowledgeItem::SSP)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
            'managerLabel' => isset($values['manager_id']) ? User::find($values['manager_id'])?->name : null,
            'can' => [
                'write' => $item ? $user->permits('knowledge.items', 'write') && ! $item->archived_at : $user->permits('knowledge.items', 'create'),
                'archive' => $user->permits('knowledge.items', 'archive'),
                'delete' => $user->permits('knowledge.items', 'delete'),
            ],
        ];
    }

    /** Laag van een map: 1 = hoofdmap, 2 = submap, 3 = submap in submap. */
    protected function folderLevel(int $id): int
    {
        $parents = KnowledgeFolder::query()->pluck('parent_id', 'id');
        $level = 1;
        while (($id = $parents[$id] ?? null) && $level <= self::MAX_FOLDER_LEVELS) {
            $level++;
        }

        return $level;
    }

    /** Aantal lagen van een map inclusief zijn submappen (1 = geen submappen). */
    protected function folderHeight(int $id): int
    {
        $children = KnowledgeFolder::query()->get(['id', 'parent_id'])->groupBy('parent_id');
        $height = function (int $id) use (&$height, $children): int {
            return 1 + (int) collect($children[$id] ?? [])->map(fn ($c) => $height($c->id))->max();
        };

        return $height($id);
    }

    /** @return list<int> */
    protected function folderAndChildren(int $id): array
    {
        $all = KnowledgeFolder::query()->get(['id', 'parent_id'])->groupBy('parent_id');
        $out = [$id];
        for ($i = 0; $i < count($out); $i++) {
            foreach ($all[$out[$i]] ?? [] as $c) {
                $out[] = $c->id;
            }
        }

        return $out;
    }

    /** Mappenboom; met $withArchived ook gearchiveerde mappen (gemarkeerd, om te kunnen herstellen). */
    protected function folderTree(bool $withArchived = false): array
    {
        $folders = KnowledgeFolder::query()->when(! $withArchived, fn ($q) => $q->whereNull('archived_at'))
            ->withCount(['items' => fn ($q) => $q->whereNull('archived_at'), 'children' => fn ($q) => $q->whereNull('archived_at')])->orderBy('position')->orderBy('name')->get();
        $build = function ($parent) use (&$build, $folders) {
            return $folders->where('parent_id', $parent)->values()->map(fn ($f) => ['id' => $f->id, 'name' => $f->name, 'count' => $f->items_count,
                'archived' => (bool) $f->archived_at, 'empty' => $f->items_count === 0 && $f->children_count === 0, 'children' => $build($f->id)])->all();
        };

        return $build(null);
    }

    protected function folderOptions(): array
    {
        return KnowledgeFolder::query()->whereNull('archived_at')->with('parent.parent')->get()
            ->map(fn ($f) => ['value' => $f->id, 'label' => $f->path()])->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }
}
