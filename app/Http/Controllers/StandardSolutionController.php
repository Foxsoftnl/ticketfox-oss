<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\StandardSolution;
use App\Support\Html;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Standaardoplossingen (standaardantwoorden): per categorie/subcategorie, vullen velden van de melding in. */
class StandardSolutionController extends Controller
{
    protected function can(Request $request, string $action = 'read'): void
    {
        abort_unless($request->user()->permits('tickets.solutions', $action), 403);
    }

    public function index(Request $request): Response
    {
        $this->can($request);
        $archived = $request->boolean('gearchiveerd');

        return Inertia::render('standaardoplossingen/index', [
            'archived' => $archived,
            'archivedCount' => StandardSolution::query()->whereNotNull('archived_at')->count(),
            'rows' => StandardSolution::query()->when($archived, fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))->with(['category:id,name', 'subcategory:id,name'])->orderBy('name')->get()
                ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'category' => $s->category?->name, 'subcategory' => $s->subcategory?->name, 'lines' => $s->lines, 'used' => $s->used]),
            'canCreate' => $request->user()->permits('tickets.solutions', 'create'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->can($request, 'create');

        return $this->card($request, null, ['name' => '', 'description' => '', 'category_id' => $request->integer('categorie') ?: null, 'subcategory_id' => null,
            'lines' => [1, 2], 'fields' => (object) [], 'request' => '', 'action' => '', 'action_internal' => false]);
    }

    public function show(Request $request, StandardSolution $solution): Response
    {
        $this->can($request);

        return $this->card($request, $solution, $solution->only(['name', 'description', 'category_id', 'subcategory_id', 'lines', 'request', 'action', 'action_internal'])
            + ['fields' => (object) ($solution->fields ?? [])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $s = StandardSolution::create($this->validated($request));

        return redirect("/standaardoplossingen/{$s->id}")->with('replaced_tab', '/standaardoplossingen/nieuw');
    }

    public function update(Request $request, StandardSolution $solution): RedirectResponse
    {
        $this->can($request, 'write');
        $solution->update($this->validated($request));

        return back();
    }

    public function archive(Request $request, StandardSolution $solution): RedirectResponse
    {
        $this->can($request, 'archive');
        $solution->archive(StandardSolution::archiveReasonFrom($request));

        return redirect('/standaardoplossingen');
    }

    public function restore(Request $request, StandardSolution $solution): RedirectResponse
    {
        $this->can($request, 'archive');
        $solution->restore();

        return back();
    }

    /** Voor het lampje bij "Details" op de melding: standaardoplossingen die passen bij categorie/subcategorie en lijn. */
    public function forTicket(Request $request): JsonResponse
    {
        abort_unless($request->user()->permits('tickets.first_line', 'read') || $request->user()->permits('tickets.second_line', 'read'), 403);
        $cat = $request->integer('categorie') ?: null;
        $sub = $request->integer('subcategorie') ?: null;
        $line = $request->integer('lijn') === 2 ? 2 : 1;

        $list = StandardSolution::query()->whereNull('archived_at')
            ->where(fn ($q) => $q->whereNull('category_id')->orWhere('category_id', $cat))
            ->where(fn ($q) => $q->whereNull('subcategory_id')->orWhere('subcategory_id', $sub))
            ->orderByRaw('subcategory_id is null, category_id is null')->orderByDesc('used')->orderBy('name')->limit(50)->get()
            ->filter(fn ($s) => in_array($line, array_map('intval', $s->lines ?? [1, 2]), true))->values();

        $assets = Asset::query()->whereIn('id', $list->pluck('fields.asset_id')->filter())->get(['id', 'number', 'summary'])->keyBy('id');

        return response()->json($list->map(fn ($s) => [
            'id' => $s->id, 'name' => $s->name, 'description' => $s->description,
            'scope' => $s->subcategory_id ? 'subcategorie' : ($s->category_id ? 'categorie' : 'algemeen'),
            'fields' => (object) ($s->fields ?? []), 'request' => $s->request, 'action' => $s->action, 'action_internal' => $s->action_internal,
            'asset' => ($a = $assets[$s->fields['asset_id'] ?? 0] ?? null) ? ['id' => $a->id, 'label' => $a->number, 'sub' => $a->summary] : null,
        ]));
    }

    /** Teller "gebruikt" (voor de volgorde in het menu). */
    public function used(Request $request, StandardSolution $solution): JsonResponse
    {
        $solution->increment('used');

        return response()->json(['ok' => true]);
    }

    /* ---------------------------------------------------------------- */

    protected function validated(Request $request): array
    {
        $lookup = fn (string $list) => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', $list)];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'subcategory_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNotNull('parent_id')],
            'lines' => ['required', 'array', 'min:1'], 'lines.*' => [Rule::in([1, 2])],
            'fields' => ['array'],
            'fields.ticket_type_id' => $lookup('ticket_types'), 'fields.entry_type_id' => $lookup('entry_types'),
            'fields.impact_id' => $lookup('impacts'), 'fields.urgency_id' => $lookup('urgencies'), 'fields.priority_id' => $lookup('priorities'),
            'fields.duration_id' => $lookup('durations'), 'fields.status_id' => $lookup('statuses'), 'fields.closure_code_id' => $lookup('closure_codes'),
            'fields.operator_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'fields.operator_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'fields.asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')],
            'fields.subject' => ['nullable', 'string', 'max:255'],
            'request' => ['nullable', 'string', 'max:100000'],
            'action' => ['nullable', 'string', 'max:100000'],
            'action_internal' => ['boolean'],
        ], ['name.required' => __('Give the standard solution a name.')]);
        if (! empty($data['subcategory_id'])) {
            $data['category_id'] = Category::find($data['subcategory_id'])?->parent_id; // subcategorie bepaalt de categorie
        }
        $data['fields'] = collect($data['fields'] ?? [])->only(StandardSolution::FIELDS)->filter(fn ($v) => $v !== null && $v !== '')->all();
        $data['lines'] = array_values(array_unique(array_map('intval', $data['lines'])));
        foreach (['request', 'action'] as $f) {
            $data[$f] = Html::isEmpty($data[$f] ?? null) ? null : Html::clean($data[$f]);
        }

        return $data;
    }

    protected function card(Request $request, ?StandardSolution $s, array $values): Response
    {
        $opt = fn (string $list) => LookupValue::query()->list($list)->active()->get(['id', 'name'])->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all();
        $asset = ($id = $values['fields']->asset_id ?? null) ? Asset::find($id) : null;

        return Inertia::render('standaardoplossingen/card', [
            'solution' => $s ? ['id' => $s->id, 'used' => $s->used, 'archived_at' => $s->archived_at?->format('d-m-Y'), 'archive_reason' => $s->archiveReasonName()] : null,
            'canRestore' => (bool) $s?->archived_at && $request->user()->permits('tickets.solutions', 'archive'),
            'values' => $values,
            'asset' => $asset ? ['id' => $asset->id, 'label' => $asset->number, 'sub' => $asset->summary] : null,
            'options' => [
                'ticket_types' => $opt('ticket_types'), 'entry_types' => $opt('entry_types'), 'impacts' => $opt('impacts'), 'urgencies' => $opt('urgencies'),
                'priorities' => $opt('priorities'), 'durations' => $opt('durations'), 'statuses' => $opt('statuses'), 'closure_codes' => $opt('closure_codes'),
                'categories' => Category::query()->whereNull('parent_id')->active()->orderBy('position')->orderBy('name')->with(['children' => fn ($q) => $q->active()])->get()
                    ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'children' => $c->children->map(fn ($x) => ['value' => $x->id, 'label' => $x->name])]),
                'groups' => OperatorGroup::query()->active()->orderBy('name')->with(['operators' => fn ($q) => $q->active()->orderBy('name')])->get()
                    ->map(fn ($g) => ['value' => $g->id, 'label' => $g->name, 'operators' => $g->operators->map(fn ($u) => ['value' => $u->id, 'label' => $u->name])]),
            ],
            'canWrite' => $request->user()->permits('tickets.solutions', $s ? 'write' : 'create'),
        ]);
    }
}
