<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Change;
use App\Models\ChangeTemplate;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\User;
use App\Support\Html;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Wijzigingssjablonen: soort, categorie, verzoek en vaste activiteiten per fase. */
class ChangeTemplateController extends Controller
{
    protected function can(Request $request, string $action): void
    {
        abort_unless($request->user()->permits('changes.settings', $action), 403);
    }

    public function index(Request $request): Response
    {
        $this->can($request, 'read');
        $archived = $request->boolean('gearchiveerd');

        return Inertia::render('wijzigingssjablonen/index', [
            'archived' => $archived,
            'archivedCount' => ChangeTemplate::query()->whereNotNull('archived_at')->count(),
            'rows' => ChangeTemplate::query()->when($archived, fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))->orderBy('name')->get()->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->name, 'kind' => $t->kind, 'activities' => count($t->activities ?? []),
            ]),
            'canCreate' => $request->user()->permits('changes.settings', 'create'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->can($request, 'create');

        return $this->card($request, null, ['name' => '', 'kind' => $request->query('soort') === 'eenvoudig' ? 'simple' : 'extended',
            'change_type_id' => null, 'category_id' => null, 'subcategory_id' => null, 'subject' => '', 'request' => '', 'evaluation' => true, 'acceptance' => false,
            'operator_group_id' => null, 'coordinator_id' => null, 'description' => '', 'activities' => []]);
    }

    public function show(Request $request, ChangeTemplate $template): Response
    {
        $this->can($request, 'read');

        return $this->card($request, $template, $template->only(['name', 'kind', 'change_type_id', 'category_id', 'subcategory_id', 'subject', 'request',
            'evaluation', 'acceptance', 'operator_group_id', 'coordinator_id', 'description']) + ['activities' => $template->activities ?? []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $t = ChangeTemplate::create($this->validated($request));

        return redirect("/wijzigingssjablonen/{$t->id}")->with('replaced_tab', '/wijzigingssjablonen/nieuw');
    }

    public function update(Request $request, ChangeTemplate $template): RedirectResponse
    {
        $this->can($request, 'write');
        $template->update($this->validated($request));

        return back();
    }

    public function archive(Request $request, ChangeTemplate $template): RedirectResponse
    {
        $this->can($request, 'archive');
        $template->archive(ChangeTemplate::archiveReasonFrom($request));

        return redirect('/wijzigingssjablonen');
    }

    public function restore(Request $request, ChangeTemplate $template): RedirectResponse
    {
        $this->can($request, 'archive');
        $template->restore();

        return back();
    }

    protected function validated(Request $request): array
    {
        $id = fn (string $table) => ['nullable', 'integer', Rule::exists($table, 'id')];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'], 'kind' => ['required', Rule::in(['simple', 'extended'])],
            'change_type_id' => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'change_types')],
            'category_id' => $id('categories'), 'subcategory_id' => $id('categories'), 'subject' => ['nullable', 'string', 'max:255'],
            'request' => ['nullable', 'string', 'max:100000'], 'evaluation' => ['boolean'], 'acceptance' => ['boolean'], 'operator_group_id' => $id('operator_groups'),
            'coordinator_id' => $id('users'), 'description' => ['nullable', 'string', 'max:2000'],
            'activities' => ['array', 'max:100'],
            'activities.*.subject' => ['required', 'string', 'max:255'],
            'activities.*.kind' => ['required', Rule::in(['normal', 'authorization'])],
            'activities.*.phase' => ['required', Rule::in(Change::OPEN_PHASES)],
            'activities.*.operator_group_id' => $id('operator_groups'),
            'activities.*.offset_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'activities.*.duration_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'activities.*.after_previous' => ['boolean'],
            'activities.*.description' => ['nullable', 'string', 'max:5000'],
        ], ['name.required' => __('Give the template a name.'), 'activities.*.subject.required' => __('Every activity needs a brief description.')]);
        $data['request'] = Html::isEmpty($data['request'] ?? null) ? null : Html::clean($data['request']);
        $data['activities'] = array_values($data['activities'] ?? []);

        return $data;
    }

    protected function card(Request $request, ?ChangeTemplate $t, array $values): Response
    {
        return Inertia::render('wijzigingssjablonen/card', [
            'template' => $t ? ['id' => $t->id, 'archived_at' => $t->archived_at?->format('d-m-Y'), 'archive_reason' => $t->archiveReasonName()] : null,
            'canRestore' => (bool) $t?->archived_at && $request->user()->permits('changes.settings', 'archive'),
            'values' => $values,
            'options' => [
                'change_types' => LookupValue::query()->list('change_types')->active()->get(['id', 'name'])->map(fn ($v) => ['value' => $v->id, 'label' => $v->name]),
                'categories' => Category::query()->whereNull('parent_id')->active()->orderBy('position')->orderBy('name')->with(['children' => fn ($q) => $q->active()])->get()
                    ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'children' => $c->children->map(fn ($x) => ['value' => $x->id, 'label' => $x->name])]),
                'groups' => OperatorGroup::query()->active()->orderBy('name')->get(['id', 'name'])->map(fn ($g) => ['value' => $g->id, 'label' => $g->name]),
                'operators' => User::query()->active()->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => $u->id, 'label' => $u->name]),
            ],
            'canWrite' => $request->user()->permits('changes.settings', $t ? 'write' : 'create'),
        ]);
    }
}
