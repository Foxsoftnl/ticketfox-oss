<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetDataset;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\Contract;
use App\Models\KnowledgeItem;
use App\Models\Location;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Supplier;
use App\Models\Task;
use App\Models\Ticket;
use App\Services\AgreementService;
use App\Services\AssetService;
use App\Services\AssetStatus;
use App\Support\AssetGraph;
use App\Support\Audit;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Asset Management: middelenoverzicht en assetkaart. */
class AssetController extends Controller
{
    public function __construct(protected AssetService $assets) {}

    /** Zonder middelsoort: mag dit voor minstens één soort; met middelsoort: voor díe soort (algemeen of per soort). */
    protected function can(Request $request, string $action, ?int $typeId = null): void
    {
        $user = $request->user();
        $ok = $typeId ? $user->permitsAssetType($typeId, $action) : $user->permitsAnyAsset($action);
        abort_unless($ok, 403, $typeId ? __('You do not have permission for this asset type.') : __('You do not have permission for Asset Management.'));
    }

    /** Alleen middelen van soorten die je mag lezen. */
    protected function readable(Request $request, $query)
    {
        $types = $request->user()->assetTypesFor('read');

        return $types === null ? $query : $query->whereIn('asset_type_id', $types);
    }

    /** Overzicht: Inrichting overzicht (filters + kolommen), zoeken, bulkbewerking, exporteren. */
    public function index(Request $request): Response
    {
        $this->can($request, 'read');
        $user = $request->user();
        $readableTypes = $user->assetTypesFor('read');
        $types = AssetType::query()->active()->when($readableTypes !== null, fn ($q) => $q->whereKey($readableTypes))->orderBy('name')->withCount(['assets' => fn ($q) => $q->whereNull('archived_at')])->get();
        $prefs = array_replace(['columns' => ['type', 'summary', 'assigned', 'status'], 'compact' => false], (array) $user->preference('assets', []));
        if (! AssetStatus::tracked()) {
            // Status niet bijgehouden: ook geen kolom Status
            $prefs['columns'] = array_values(array_diff((array) $prefs['columns'], ['status']));
        }
        [$query, $filters] = $this->filtered($request);
        $page = $query->paginate($prefs['compact'] ? 100 : 50)->withQueryString();
        $fields = AssetField::query()->orderBy('label')->get(['key', 'label', 'type', 'options']);

        return Inertia::render('assets/index', [
            'types' => $types->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'icon' => $t->icon, 'count' => $t->assets_count]),
            'filters' => $filters,
            'rows' => $this->withSupplierNames(collect($page->items())->map(fn (Asset $a) => $this->row($a))),
            'pagination' => ['current' => $page->currentPage(), 'last' => $page->lastPage(), 'total' => $page->total()],
            'prefs' => $prefs,
            'columnOptions' => [
                ['key' => 'type', 'label' => __('Type')], ['key' => 'summary', 'label' => __('Summary')], ['key' => 'assigned', 'label' => __('Assigned to')],
                ...(AssetStatus::tracked() ? [['key' => 'status', 'label' => __('Status')]] : []), ['key' => 'updated', 'label' => __('Modified')],
                ...$fields->map(fn ($f) => ['key' => 'f:'.$f->key, 'label' => $f->label, 'field' => true]),
            ],
            'bulkFields' => $fields->map(fn ($f) => ['key' => $f->key, 'label' => $f->label, 'type' => $f->type, 'options' => $f->options ?? []]),
            'can' => ['create' => $user->permitsAnyAsset('create'), 'write' => $user->permitsAnyAsset('write'), 'archive' => $user->permitsAnyAsset('archive'), 'designer' => $user->permits('assets.settings', 'read')],
        ]);
    }

    /** @return array{0: Builder, 1: array<string, mixed>} */
    protected function filtered(Request $request): array
    {
        $selected = array_values(array_filter(array_map('intval', (array) $request->query('soort', []))));
        $q = trim((string) $request->query('q', ''));
        $archived = in_array($request->query('archief'), ['actief', 'gearchiveerd', 'alle'], true) ? $request->query('archief') : 'actief';
        $sort = (string) $request->query('sort', 'number');
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $query = $this->readable($request, Asset::query())->with(['type:id,name,icon', 'assignments.assignable'])
            // Uitgebreid zoeken: de gevonden assets
            ->when($request->boolean('zoekresultaten'), fn ($w) => $w->whereKey((array) $request->session()->get('search.assets', []) ?: [0]))
            ->when($archived === 'actief', fn ($w) => $w->whereNull('archived_at'))
            ->when($archived === 'gearchiveerd', fn ($w) => $w->whereNotNull('archived_at'))
            ->when($selected, fn ($w) => $w->whereIn('asset_type_id', $selected))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('number', 'ilike', "%{$q}%")->orWhere('summary', 'ilike', "%{$q}%")
                ->orWhereRaw('data::text ilike ?', ["%{$q}%"])));
        match (true) {
            $sort === 'type' => $query->orderBy(AssetType::select('name')->whereColumn('asset_types.id', 'assets.asset_type_id'), $dir),
            $sort === 'summary' => $query->orderBy('summary', $dir),
            $sort === 'status' => $query->orderBy('operational', $dir),
            $sort === 'updated' => $query->orderBy('updated_at', $dir),
            str_starts_with($sort, 'f:') && preg_match('/^f:[a-z0-9_]+$/', $sort) => $query->orderByRaw('data->>? '.$dir.' nulls last', [substr($sort, 2)]),
            default => $query->orderBy('number', $dir),
        };

        return [$query, ['soort' => $selected, 'q' => $q, 'archief' => $archived, 'sort' => $sort, 'dir' => $dir]];
    }

    protected function row(Asset $a): array
    {
        return [
            'id' => $a->id, 'number' => $a->number, 'type' => $a->type?->name, 'icon' => $a->type?->icon, 'summary' => $a->summary,
            'operational' => $a->operational, 'archived' => (bool) $a->archived_at,
            'assigned' => $a->assignments->map(fn ($as) => $this->assets->assignmentLabel($as))->filter()->implode(', '),
            'updated' => $a->updated_at?->format('d-m-Y H:i'),
            'data' => (object) ($a->data ?? []),
        ];
    }

    /** Leverancier-velden tonen met de naam in plaats van het ID (één query voor de hele pagina). */
    protected function withSupplierNames(Collection $rows): Collection
    {
        $keys = AssetField::query()->where('type', 'supplier')->pluck('key');
        if ($keys->isEmpty()) {
            return $rows;
        }
        $ids = $rows->flatMap(fn ($r) => $keys->map(fn ($k) => ((array) $r['data'])[$k] ?? null))->filter()->unique();
        $names = Supplier::query()->whereKey($ids)->pluck('name', 'id');

        return $rows->map(function ($r) use ($keys, $names) {
            $data = (array) $r['data'];
            foreach ($keys as $k) {
                if (isset($data[$k])) {
                    $data[$k] = $names[$data[$k]] ?? $data[$k];
                }
            }
            $r['data'] = (object) $data;

            return $r;
        });
    }

    /** Weergave-voorkeuren: kolommen en compacte weergave. */
    public function preferences(Request $request): RedirectResponse
    {
        $this->can($request, 'read');
        $data = $request->validate(['columns' => ['sometimes', 'array', 'max:20'], 'columns.*' => ['string', 'max:70', 'regex:/^(type|summary|assigned|status|updated|f:[a-z0-9_]+)$/'], 'compact' => ['sometimes', 'boolean']]);
        $user = $request->user();
        $prefs = $user->preferences ?? [];
        $prefs['assets'] = array_replace((array) ($prefs['assets'] ?? []), $data);
        $user->forceFill(['preferences' => $prefs])->save();

        return back();
    }

    /** Bulkbewerking: één veld voor alle geselecteerde middelen invullen, of archiveren/herstellen. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:1000'], 'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['field', 'archive', 'restore'])],
            'field' => ['required_if:action,field', 'nullable', 'string'], 'value' => ['nullable'],
        ]);
        $needed = $data['action'] === 'field' ? 'write' : 'archive';
        $this->can($request, $needed);
        $count = 0;
        foreach (Asset::query()->whereKey($data['ids'])->with('type')->get() as $asset) {
            if (! $request->user()->permitsAssetType($asset->asset_type_id, $needed)) {
                continue; // geen rechten op deze middelsoort
            }
            if ($data['action'] === 'field') {
                if (! in_array($data['field'], $asset->type->fieldKeys(), true)) {
                    continue; // veld zit niet in het sjabloon van deze soort
                }
                $this->assets->save($asset, $asset->type, ['data' => [$data['field'] => $data['value']]], $request->user());
            } else {
                $asset->forceFill(['archived_at' => $data['action'] === 'archive' ? now() : null])->save();
                $asset->history()->create(['user_id' => $request->user()->id, 'event' => $data['action'] === 'archive' ? 'archived' : 'unarchived']);
            }
            $count++;
        }

        return back();
    }

    /** Exporteren naar CSV (Excel), met dezelfde filters en kolommen als het overzicht. */
    public function export(Request $request): StreamedResponse
    {
        $this->can($request, 'read');
        [$query] = $this->filtered($request);
        $fields = AssetField::query()->orderBy('label')->get(['key', 'label']);
        Audit::record('exported', null, [], __('Asset overview (:count assets)', ['count' => (clone $query)->count()]));

        return response()->streamDownload(function () use ($query, $fields) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 voor Excel
            fputcsv($out, [__('Item ID'), __('Type'), __('Summary'), __('Assigned to'), __('Status'), ...$fields->pluck('label')], ';');
            $query->chunk(500, function ($assets) use ($out, $fields) {
                foreach ($assets as $a) {
                    $r = $this->row($a);
                    fputcsv($out, [$r['number'], $r['type'], $r['summary'], $r['assigned'], $r['operational'] ? __('Operational') : __('Not operational'),
                        ...$fields->map(fn ($f) => is_bool($a->data[$f->key] ?? null) ? (($a->data[$f->key]) ? __('Yes') : __('No')) : ($a->data[$f->key] ?? ''))], ';');
                }
            });
            fclose($out);
        }, 'middelen-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $this->can($request, 'create');
        $creatable = $request->user()->assetTypesFor('create');
        $type = AssetType::query()->active()->when($creatable !== null, fn ($q) => $q->whereKey($creatable))->find($request->integer('soort'));
        if (! $type) {
            return Inertia::render('assets/choose-type', ['types' => AssetType::query()->active()->when($creatable !== null, fn ($q) => $q->whereKey($creatable))->orderBy('name')->get(['id', 'name', 'icon'])]);
        }

        return Inertia::render('assets/card', $this->cardProps($request, new Asset(['asset_type_id' => $type->id, 'data' => [], 'operational' => true, 'auto_status' => true]), $type));
    }

    public function store(Request $request): RedirectResponse
    {
        $type = AssetType::query()->active()->findOrFail($request->integer('asset_type_id'));
        $this->can($request, 'create', $type->id);
        $asset = $this->assets->save(new Asset, $type, $this->input($request), $request->user());

        return redirect("/assets/{$asset->id}")->with('replaced_tab', '/assets/nieuw');
    }

    public function show(Request $request, Asset $asset): Response
    {
        $this->can($request, 'read', $asset->asset_type_id);

        return Inertia::render('assets/card', $this->cardProps($request, $asset, $asset->type));
    }

    /**
     * Object info op een melding: de assetkaart om te lezen — blokken met ingevulde velden,
     * toewijzingen en relaties. Bewerken gebeurt op de assetkaart zelf.
     */
    public function info(Request $request, Asset $asset): JsonResponse
    {
        $this->can($request, 'read', $asset->asset_type_id);
        $props = $this->cardProps($request, $asset, $asset->type);
        $data = (array) $props['values']['data'];
        // ?alle=1 (zijbalk van het universum): ook lege velden tonen
        $all = $request->boolean('alle');
        $blocks = collect($props['type']['layout'])->map(fn ($b) => [
            'title' => $b['title'],
            'rows' => collect($b['fields'])->map(function ($f) use ($data, $all) {
                $v = $data[$f['key']] ?? null;
                if ($v === null || $v === '' || $v === []) {
                    return $all ? [$f['label'], ''] : null;
                }
                if (is_bool($v)) {
                    $v = $v ? __('Yes') : __('No');
                }
                if ($f['type'] === 'date' && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $v)) {
                    $v = Carbon::parse($v)->format('d-m-Y');
                }

                return [$f['label'], is_array($v) ? implode(', ', $v) : (string) $v];
            })->filter()->values(),
        ])->filter(fn ($b) => $b['rows']->isNotEmpty())->values();

        return response()->json([
            'id' => $asset->id, 'number' => $asset->number, 'summary' => $asset->summary, 'type' => $asset->type?->name, 'icon' => $asset->type?->icon,
            'operational' => (bool) ($asset->operational ?? true), 'archived' => (bool) $asset->archived_at, 'archive_reason' => $asset->archiveReasonName(),
            'blocks' => $blocks, 'notes' => $asset->notes,
            'assignments' => $props['asset']['assignments'], 'related' => $props['asset']['related'],
            'open_tickets' => collect($props['asset']['tickets'])->where('closed', false)->values(),
            'created_at' => $props['asset']['created_at'], 'updated_at' => $props['asset']['updated_at'],
        ]);
    }

    /**
     * Boomweergaven (lijst, organogram, impact): het middel met alle voorouders en nakomelingen, gelijkwaardig
     * gekoppelde middelen en per middel de storingsstatus (niet operationeel / geraakt / storing eronder).
     */
    public function tree(Request $request, Asset $asset): JsonResponse
    {
        $this->can($request, 'read', $asset->asset_type_id);

        return response()->json((new AssetGraph)->around($asset, $request->user()));
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $this->can($request, 'write', $asset->asset_type_id);
        $this->abortIfArchived($asset);
        $this->assets->save($asset, $asset->type, $this->input($request), $request->user());

        return back();
    }

    /**
     * Definitief verwijderen (recht "Verwijderen" op de middelsoort): toewijzingen, relaties en geschiedenis gaan mee;
     * meldingen, wijzigingen en problemen blijven bestaan zonder object.
     */
    public function destroy(Request $request, Asset $asset): RedirectResponse
    {
        $this->can($request, 'delete', $asset->asset_type_id);
        $number = $asset->number;
        $asset->delete();

        return back()->with('deleted', "/assets/{$asset->id}");
    }

    public function archive(Request $request, Asset $asset): RedirectResponse
    {
        $this->can($request, 'archive', $asset->asset_type_id);
        $asset->archived_at ? $asset->restore() : $asset->archive(Asset::archiveReasonFrom($request));
        $reason = $asset->archiveReasonName();
        $asset->history()->create(['user_id' => $request->user()->id, 'event' => $asset->archived_at ? 'archived' : 'unarchived', 'new' => $asset->archived_at ? $reason : null]);

        return back();
    }

    public function assign(Request $request, Asset $asset): RedirectResponse
    {
        $this->can($request, 'write', $asset->asset_type_id);
        $data = $request->validate(['kind' => ['required', Rule::in(array_keys(AssetAssignment::KINDS))], 'id' => ['required', 'integer'], 'room_id' => ['nullable', 'integer', Rule::exists('rooms', 'id')]]);
        $this->assets->assign($asset, $data['kind'], $data['id'], $request->user(), $data['room_id'] ?? null);

        return back();
    }

    public function move(Request $request, Asset $asset, AssetAssignment $assignment): RedirectResponse
    {
        $this->can($request, 'write', $asset->asset_type_id);
        $data = $request->validate([
            'id' => ['nullable', 'required_without:organisation_id', 'integer', Rule::exists('locations', 'id')],
            'organisation_id' => ['nullable', 'integer', Rule::exists('organisations', 'id')],
            'room_id' => ['nullable', 'integer', Rule::exists('rooms', 'id')],
        ]);
        $this->assets->move($asset, $assignment, $data['id'] ?? null, $data['room_id'] ?? null, $request->user(), $data['organisation_id'] ?? null);

        return back();
    }

    public function unassign(Request $request, Asset $asset, AssetAssignment $assignment): RedirectResponse
    {
        $this->can($request, 'write', $asset->asset_type_id);
        $this->assets->unassign($asset, $assignment, $request->user());

        return back();
    }

    public function relate(Request $request, Asset $asset): RedirectResponse
    {
        $this->can($request, 'write', $asset->asset_type_id);
        $data = $request->validate([
            'related_id' => ['required_without:ids', 'integer', Rule::exists('assets', 'id')],
            'ids' => ['nullable', 'array', 'max:200'], 'ids.*' => ['integer', Rule::exists('assets', 'id')],
            'kind' => ['nullable', Rule::in(['related', 'child', 'parent'])], 'unlink' => ['boolean'],
        ]);
        foreach (Asset::whereIn('id', $data['ids'] ?? [$data['related_id']])->get() as $other) {
            $request->boolean('unlink')
                ? $this->assets->unrelate($asset, $other, $request->user())
                : $this->assets->relate($asset, $other, $data['kind'] ?? 'related', $request->user());
        }

        return back();
    }

    /** Zoeken voor keuzelijsten (ook bij meldingen: Object). */
    public function lookup(Request $request): JsonResponse
    {
        $this->can($request, 'read');
        $q = trim((string) $request->query('q'));

        $query = $this->readable($request, Asset::query())->whereNull('archived_at')->with('type:id,name')
            ->when($q !== '', fn ($w) => $w->matching($q))->orderBy('number');

        // Tabelvorm voor het koppelvenster (LinkDialog)
        if ($request->boolean('tabel')) {
            return response()->json([
                'columns' => [['key' => 'number', 'label' => __('Item ID')], ['key' => 'type', 'label' => __('Asset kind')], ['key' => 'summary', 'label' => __('Description')]],
                'rows' => $query->limit(200)->get()->map(fn ($a) => ['id' => $a->id, 'title' => $a->number, 'number' => $a->number, 'type' => $a->type?->name, 'summary' => $a->summary])->values(),
            ]);
        }

        return response()->json($query->limit(20)->get()
            ->map(fn ($a) => ['id' => $a->id, 'label' => $a->number, 'sub' => trim(($a->type?->name ?? '').' · '.($a->summary ?? ''), ' ·')]));
    }

    /** @return array<string, mixed> */
    /**
     * Geschiedenis van een asset. Automatische statusregels ("door melding …") staan op naam van het systeem;
     * meldingnummers in een regel krijgen een link (links: nummer → kaart-URL).
     *
     * @return list<array<string, mixed>>
     */
    protected function historyRows(Asset $asset): array
    {
        $rows = $asset->history()->with('user:id,name')->limit(200)->get();
        // Automatische regels staan in de taal van het moment van schrijven (Nederlands of Engels)
        $auto = fn ($h) => $h->field === 'Status' && preg_match('/^(Niet operationeel door melding |Operationeel \(storing opgelost\)|Not operational because of ticket |Operational \(fault resolved\))/', (string) $h->new);
        $numbers = $rows->filter($auto)->map(fn ($h) => preg_match('/(?:door melding|because of ticket) (.+)$/', (string) $h->new, $m) ? trim($m[1]) : null)->filter()->unique();
        $ids = $numbers->isEmpty() ? collect() : Ticket::query()->whereIn('number', $numbers->all())->pluck('id', 'number');

        return $rows->map(function ($h) use ($auto, $ids) {
            $links = [];
            foreach ($ids as $number => $id) {
                if (str_contains((string) $h->new, $number)) {
                    $links[$number] = "/meldingen/{$id}";
                }
            }

            return [
                'event' => $h->event, 'field' => $h->field, 'old' => $h->old, 'new' => $h->new, 'links' => (object) $links,
                'user' => $auto($h) ? null : $h->user?->name, 'at' => $h->created_at->format('d-m-Y H:i'), 'iso' => $h->created_at->toIso8601String(),
            ];
        })->all();
    }

    protected function input(Request $request): array
    {
        return $request->validate([
            'number' => ['nullable', 'string', 'max:60'],
            'data' => ['array'],
            'datasets' => ['array'],
            'datasets.*' => ['array', 'max:'.AssetDataset::MAX_ROWS],
            'operational' => ['boolean'],
            'auto_status' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:20000'],
        ]);
    }

    protected function cardProps(Request $request, Asset $asset, AssetType $type): array
    {
        $user = $request->user();
        $fields = AssetField::whereIn('key', $type->fieldKeys())->get()->keyBy('key');
        $isNew = ! $asset->exists;

        return [
            'asset' => $isNew ? null : [
                'id' => $asset->id,
                'number' => $asset->number,
                'summary' => $asset->summary,
                'archived' => (bool) $asset->archived_at,
                'archive_reason' => $asset->archiveReasonName(),
                'created_at' => $asset->created_at?->format('d-m-Y H:i'),
                'updated_at' => $asset->updated_at?->format('d-m-Y H:i'),
                'assignments' => $asset->assignments()->with(['assignable', 'roomCard'])->get()->map(fn ($as) => [
                    'id' => $as->id,
                    'kind' => array_search($as->assignable_type, AssetAssignment::KINDS, true),
                    'target' => ['id' => $as->assignable_id, 'label' => $this->assets->label($as->assignable)],
                    'room' => $as->roomCard ? ['id' => $as->roomCard->id, 'label' => $as->roomCard->name] : null,
                    'organisation' => match (true) {
                        $as->assignable instanceof Organisation => ['id' => $as->assignable->id, 'label' => $as->assignable->name],
                        $as->assignable instanceof Location && $as->assignable->organisation => ['id' => $as->assignable->organisation->id, 'label' => $as->assignable->organisation->name],
                        default => null,
                    },
                    'label' => $as->roomCard?->name ?? $as->room ?? $this->assets->label($as->assignable),
                    // Uitreiken en overeenkomst (Contractbeheer → Overeenkomsten)
                    'handout' => $as->assignable instanceof Person ? app(AgreementService::class)->handoutInfo($as) : null,
                    'sub' => match (true) {
                        $as->assignable instanceof Person => collect([$as->assignable->organisation?->name, $as->assignable->job_title])->filter()->implode(' · '),
                        // Locatie dik, vestiging en organisatie klein eronder; zonder locatie: organisatie eronder
                        $as->assignable instanceof Location => ($as->roomCard || $as->room)
                            ? collect([$as->assignable->name, $as->assignable->organisation?->name])->filter()->unique()->implode(' · ')
                            : $as->assignable->organisation?->name,
                        default => null,
                    },
                    'url' => match (true) {
                        $as->assignable instanceof Person => '/personen/'.$as->assignable_id,
                        $as->assignable instanceof Location => $as->room_id ? '/locaties/'.$as->room_id : '/vestigingen/'.$as->assignable_id,
                        $as->assignable instanceof Organisation => '/organisaties/'.$as->assignable_id,
                        default => null,
                    },
                ])->values(),
                'related' => $this->assets->relations($asset)->map(fn ($x) => ['id' => $x['asset']->id, 'number' => $x['asset']->number,
                    'type' => $x['asset']->type?->name, 'icon' => $x['asset']->type?->icon, 'summary' => $x['asset']->summary, 'relation' => $x['relation']]),
                'tickets' => Ticket::query()->where(fn ($q) => $q->where('asset_id', $asset->id)->orWhereHas('assets', fn ($a) => $a->whereKey($asset->id)))
                    ->with('status:id,name')->latest()->limit(50)->get()
                    ->map(fn ($t) => ['id' => $t->id, 'number' => $t->number, 'subject' => $t->subject, 'status' => $t->status?->name, 'line' => $t->line,
                        // "Huidige gebeurtenis" = melding die nog open staat (niet gereed/afgemeld)
                        'closed' => (bool) ($t->closed_at || $t->completed_at), 'at' => $t->created_at->format('d-m-Y H:i'), 'iso' => $t->created_at->toIso8601String()]),
                // Wijzigingen en problemen met dit middel als object: open = "Huidige gebeurtenis"
                'cases' => Change::query()->whereNull('archived_at')->where('asset_id', $asset->id)->with('status:id,name')->latest()->limit(50)->get()->toBase()
                    ->map(fn ($c) => ['key' => 'c'.$c->id, 'url' => '/wijzigingen/'.$c->id, 'kind' => __('Change'), 'number' => $c->number, 'subject' => $c->subject,
                        'status' => $c->status?->name ?? (isset(Change::PHASES[$c->phase]) ? __(Change::PHASES[$c->phase]) : null), 'closed' => ! $c->isOpen(),
                        'at' => $c->created_at->format('d-m-Y H:i'), 'iso' => $c->created_at->toIso8601String()])
                    ->merge(Problem::query()->whereNull('archived_at')
                        ->where(fn ($q) => $q->where('asset_id', $asset->id)->orWhereHas('linkedAssets', fn ($a) => $a->whereKey($asset->id)))
                        ->with('status:id,name')->latest()->limit(50)->get()
                        ->map(fn ($p) => ['key' => 'p'.$p->id, 'url' => '/problemen/'.$p->id, 'kind' => __('Problem'), 'number' => $p->number, 'subject' => $p->subject,
                            'status' => $p->status?->name, 'closed' => (bool) ($p->closed_at || $p->completed_at),
                            'at' => $p->created_at->format('d-m-Y H:i'), 'iso' => $p->created_at->toIso8601String()]))
                    // Gekoppelde wijzigingsactiviteiten (open = huidige gebeurtenis) en kennisitems (in gebruik = huidig)
                    ->merge(ChangeActivity::query()->whereHas('linkedAssets', fn ($a) => $a->whereKey($asset->id))->latest()->limit(50)->get()
                        ->map(fn ($a) => ['key' => 'a'.$a->id, 'url' => '/activiteiten/'.$a->id, 'kind' => __('Activity'), 'number' => $a->number, 'subject' => $a->subject,
                            'status' => $a->isDone() ? __('Resolved') : __('Open (status)'), 'closed' => $a->isDone(),
                            'at' => $a->created_at->format('d-m-Y H:i'), 'iso' => $a->created_at->toIso8601String()]))
                    // Gekoppelde taken (open = huidige gebeurtenis)
                    ->merge(! Modules::enabled('tasks') || ! $request->user()->permits('tasks.tasks', 'read') ? [] : Task::query()->whereNull('archived_at')
                        ->whereHas('linkedAssets', fn ($a) => $a->whereKey($asset->id))->with('status:id,name')->orderByDesc('start_at')->limit(50)->get()
                        ->map(fn (Task $t) => ['key' => 't'.$t->id, 'url' => '/taken/'.$t->id, 'kind' => __('Task'), 'number' => $t->number, 'subject' => $t->subject,
                            'status' => $t->outcome ? __(Task::OUTCOMES[$t->outcome]) : ($t->status?->name ?? $t->stateLabel()), 'closed' => $t->isDone(),
                            'at' => ($t->start_at ?? $t->created_at)->format('d-m-Y H:i'), 'iso' => ($t->start_at ?? $t->created_at)->toIso8601String()]))
                    ->merge(KnowledgeItem::query()->whereNull('archived_at')->whereHas('linkedAssets', fn ($a) => $a->whereKey($asset->id))->latest()->limit(50)->get()
                        ->map(fn ($k) => ['key' => 'k'.$k->id, 'url' => '/kennis/'.$k->id, 'kind' => __('Knowledge article'), 'number' => $k->number, 'subject' => $k->title,
                            'status' => isset(KnowledgeItem::STATUSES[$k->status]) ? __(KnowledgeItem::STATUSES[$k->status]) : $k->status, 'closed' => $k->status !== 'in_use',
                            'at' => $k->created_at->format('d-m-Y H:i'), 'iso' => $k->created_at->toIso8601String()]))
                    // Gekoppelde contracten (lopend = huidig, verlopen = oud)
                    ->merge(! Modules::enabled('contracts') || ! $request->user()->permits('contracts.contracts', 'read') ? [] : Contract::query()->whereNull('archived_at')
                        ->whereHas('linkedAssets', fn ($a) => $a->whereKey($asset->id))->latest()->limit(50)->get()
                        ->map(fn (Contract $c) => ['key' => 'c'.$c->id, 'url' => '/contracten/'.$c->id, 'kind' => __('Contract'), 'number' => $c->reference ?: __('Contract'), 'subject' => $c->name,
                            'status' => $c->end_date ? ($c->state() === 'expired' ? __('Expired') : __('Until :date', ['date' => $c->end_date->format('d-m-Y')])) : __('Running'), 'closed' => $c->state() === 'expired',
                            'at' => $c->created_at->format('d-m-Y H:i'), 'iso' => $c->created_at->toIso8601String()]))->values(),
                'history' => $this->historyRows($asset),
            ],
            // Keuzelijst voor velden van de soort Leverancier
            'suppliers' => $fields->contains('type', 'supplier')
                // Alleen waarden van leveranciersvelden, en alleen hele getallen (een veld als "versie 16.1" is geen id)
                ? Supplier::query()->where(fn ($q) => $q->whereNull('archived_at')->orWhereIn('id', $fields->where('type', 'supplier')->keys()
                    ->map(fn ($k) => ($asset->data ?? [])[$k] ?? null)->filter(fn ($v) => is_int($v) || (is_string($v) && ctype_digit($v)))->map(fn ($v) => (int) $v)->values()))
                    ->orderBy('name')->get(['id', 'name'])->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])
                : [],
            // Vorige/volgende in het overzicht gebeurt in de browser (lijst uit het laatst bekeken overzicht)
            'type' => [
                'id' => $type->id, 'name' => $type->name, 'icon' => $type->icon, 'auto_number' => $type->auto_number, 'example' => $type->example(),
                'layout_columns' => $type->layout_columns ?? 'equal',
                'layout' => collect($type->cardLayout())->map(fn ($b) => [
                    'kind' => $b['kind'], 'column' => $b['column'],
                    'title' => $b['title'],
                    'dataset_id' => $b['dataset_id'] ?? null,
                    'fields' => collect($b['fields'] ?? [])->filter(fn ($f) => $fields->has($f['key']))->map(fn ($f) => [
                        'key' => $f['key'], 'required' => (bool) ($f['required'] ?? false),
                        'label' => $fields[$f['key']]->label, 'type' => $fields[$f['key']]->type, 'options' => $fields[$f['key']]->options ?? [],
                    ])->values(),
                ])->values(),
            ],
            'values' => [
                'number' => $asset->number ?? '',
                'data' => (object) ($asset->data ?? []),
                'operational' => (bool) ($asset->operational ?? true),
                'auto_status' => (bool) ($asset->auto_status ?? true),
                'notes' => $asset->notes ?? '',
            ],
            // Tabelblokken (datasets) van deze middelsoort met hun kolommen
            'datasets' => AssetDataset::query()->whereIn('id', $type->datasetIds())->get()
                ->map(fn (AssetDataset $d) => ['id' => $d->id, 'name' => $d->name, 'columns' => $d->columns ?? []])->values(),
            'designer' => $user->permits('assets.settings', 'write') ? app(AssetTemplateController::class)->designerData($type) : null,
            'can' => [
                'write' => $isNew ? $user->permitsAssetType($type->id, 'create') : $user->permitsAssetType($type->id, 'write') && ! $asset->archived_at,
                'archive' => $user->permitsAssetType($type->id, 'archive'),
                'delete' => $user->permitsAssetType($type->id, 'delete'),
                'designer' => $user->permits('assets.settings', 'write'),
                'persons' => $user->permits('relations.persons', 'read'),
                // Instellingen → Asset Management: status automatisch bepalen (per omgeving uit te zetten)
                'auto_status' => AssetStatus::enabled(),
                'status' => AssetStatus::tracked(),
            ],
        ];
    }
}
