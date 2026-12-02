<?php

namespace App\Http\Controllers;

use App\Models\AssetType;
use App\Models\Category;
use App\Models\Change;
use App\Models\ChangeTemplate;
use App\Models\KnowledgeItem;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\PortalForm;
use App\Models\PortalLayout;
use App\Models\PortalService;
use App\Models\PortalTile;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Modules;
use App\Support\PortalAudience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Beheer van de selfserviceportal: diensten (tegels) en hun formulieren (formulierbouwer). */
class PortalServiceController extends Controller
{
    protected function can(Request $request, string $action): void
    {
        abort_unless($request->user()->permits('portal.services', $action), 403);
    }

    public function index(Request $request): Response
    {
        $this->can($request, 'read');
        $archived = $request->boolean('gearchiveerd');

        return Inertia::render('portaaldiensten/index', [
            'archived' => $archived,
            'archivedCount' => PortalService::query()->whereNotNull('archived_at')->count(),
            'rows' => PortalService::query()->when($archived, fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->active())->withCount(['forms', 'forms as active_forms_count' => fn ($q) => $q->where('active', true)])
                ->orderBy('position')->orderBy('name')->get()->map(fn (PortalService $s) => [
                    'id' => $s->id, 'name' => $s->name, 'description' => $s->description, 'icon' => $s->icon, 'active' => $s->active,
                    'forms' => $s->forms_count, 'active_forms' => $s->active_forms_count,
                    'for' => self::audienceLabel($s),
                ]),
            'canCreate' => $request->user()->permits('portal.services', 'create'),
            'canWrite' => $request->user()->permits('portal.services', 'write'),
        ]);
    }

    /** Volgorde van de tegels (slepen in het overzicht). */
    public function reorder(Request $request): RedirectResponse
    {
        $this->can($request, 'write');
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];
        foreach (array_values($ids) as $i => $id) {
            PortalService::whereKey($id)->update(['position' => $i]);
        }

        return back();
    }

    public function create(Request $request): Response
    {
        $this->can($request, 'create');

        return $this->card($request, null);
    }

    public function show(Request $request, PortalService $service): Response
    {
        $this->can($request, 'read');

        return $this->card($request, $service);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $s = PortalService::create($this->validated($request) + ['position' => (int) PortalService::max('position') + 1]);
        // Nieuwe dienst komt meteen als tegel op de startpagina van het portaal (in de designer te verplaatsen of weg te halen)
        PortalTile::create(['type' => 'service', 'target_id' => $s->id, 'position' => (int) PortalTile::query()->whereNull('parent_id')->max('position') + 1]);
        // Ook in voorbereide indelingen (anders mist de dienst als je zo'n indeling later live zet)
        foreach (PortalLayout::query()->where('is_live', false)->whereNotNull('data')->get() as $layout) {
            $data = $layout->data;
            $data['tiles'][] = ['id' => null, 'type' => 'service', 'target_id' => (string) $s->id, 'active' => true, 'added_at' => now()->format('Y-m-d\\TH:i:s.uP')];
            $layout->data = $data;
            $layout->timestamps = false;
            $layout->save();
        }

        return redirect("/portaaldiensten/{$s->id}")->with('replaced_tab', '/portaaldiensten/nieuw');
    }

    public function update(Request $request, PortalService $service): RedirectResponse
    {
        $this->can($request, 'write');
        $service->update($this->validated($request));

        return back();
    }

    public function archive(Request $request, PortalService $service): RedirectResponse
    {
        $this->can($request, 'archive');
        $service->archive(PortalService::archiveReasonFrom($request));

        return redirect('/portaaldiensten');
    }

    /** Gearchiveerde dienst terugzetten (komt weer in het portaal als hij zichtbaar staat). */
    public function restore(Request $request, PortalService $service): RedirectResponse
    {
        $this->can($request, 'archive');
        $service->restore();

        return back();
    }

    /** Dienst met zijn formulieren verwijderen; meldingen en wijzigingen die ermee gemaakt zijn blijven bestaan. */
    public function destroy(Request $request, PortalService $service): RedirectResponse
    {
        $this->can($request, 'delete');
        $service->delete();

        return redirect('/portaaldiensten'.($request->boolean('gearchiveerd') ? '?gearchiveerd=1' : ''));
    }

    /** "Beschikbaar voor" (dienst en formulier): organisaties, vestigingen en persoonsgroepen (zie PortalAudience). */
    protected static function audienceRules(): array
    {
        return PortalAudience::rules();
    }

    protected static function normalizeAudience(array $data): array
    {
        return PortalAudience::normalize($data + ['organisation_ids' => null, 'location_ids' => null, 'person_group_ids' => null]);
    }

    /** Voor het formulier: gekozen organisaties, vestigingen en persoonsgroepen als opties. */
    protected static function audience(PortalService|PortalForm|null $m): array
    {
        return PortalAudience::form($m);
    }

    /** "Iedereen" of "Foxsoft · Kan servers aanvragen" (overzicht). */
    protected static function audienceLabel(PortalService|PortalForm $m): string
    {
        return PortalAudience::label($m);
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['required', Rule::in(PortalService::ICONS)], 'keywords' => ['nullable', 'string', 'max:255'], 'active' => ['boolean'],
            ...self::audienceRules(),
        ], ['name.required' => __('Give the service a name.')]);
        $data = self::normalizeAudience($data);

        return $data;
    }

    protected function card(Request $request, ?PortalService $s): Response
    {
        return Inertia::render('portaaldiensten/card', [
            'service' => $s ? ['id' => $s->id, 'archived_at' => $s->archived_at?->format('d-m-Y'), 'archive_reason' => $s->archiveReasonName(),
                'used' => Ticket::query()->whereIn('portal_form_id', $s->forms()->select('id'))->count()
                    + Change::query()->whereIn('portal_form_id', $s->forms()->select('id'))->count()] : null,
            'values' => $s ? array_map(fn ($v) => $v ?? '', $s->only(['name', 'description', 'icon', 'keywords'])) + ['active' => $s->active, 'audience' => self::audience($s)]
                : ['name' => '', 'description' => '', 'icon' => 'ticket', 'keywords' => '', 'active' => true, 'audience' => self::audience(null)],
            'forms' => $s ? $s->forms()->get()->map(fn (PortalForm $f) => ['id' => $f->id, 'name' => $f->name, 'result' => isset(PortalForm::RESULTS[$f->result]) ? __(PortalForm::RESULTS[$f->result]) : $f->result,
                'active' => $f->active, 'fields' => count(array_filter($f->fields ?? [], fn ($x) => ! in_array($x['type'], PortalForm::DISPLAY_TYPES, true))),
                'approval' => $f->needs_approval, 'for' => self::audienceLabel($f) === __('Everyone') ? null : self::audienceLabel($f)]) : [],
            'icons' => PortalService::ICONS,
            'canWrite' => $request->user()->permits('portal.services', $s ? 'write' : 'create'),
            'canArchive' => (bool) $s && $request->user()->permits('portal.services', 'archive'),
            'canDelete' => (bool) $s && $request->user()->permits('portal.services', 'delete'),
        ]);
    }

    /* ------------------------------------------------------------------ Formulieren */

    public function builderCreate(Request $request, PortalService $service): Response
    {
        $this->can($request, 'write');

        return $this->builder($request, $service, null);
    }

    public function builderShow(Request $request, PortalService $service, PortalForm $form): Response
    {
        $this->can($request, 'read');
        abort_unless($form->portal_service_id === $service->id, 404);

        return $this->builder($request, $service, $form);
    }

    public function builderStore(Request $request, PortalService $service): RedirectResponse
    {
        $this->can($request, 'write');
        $f = $service->forms()->create($this->validatedForm($request) + ['position' => (int) $service->forms()->max('position') + 1]);

        return redirect("/portaaldiensten/{$service->id}/formulieren/{$f->id}")
            ->with('replaced_tab', "/portaaldiensten/{$service->id}/formulieren/nieuw");
    }

    public function builderUpdate(Request $request, PortalService $service, PortalForm $form): RedirectResponse
    {
        $this->can($request, 'write');
        abort_unless($form->portal_service_id === $service->id, 404);
        $form->update($this->validatedForm($request));

        return back();
    }

    public function builderDestroy(Request $request, PortalService $service, PortalForm $form): RedirectResponse
    {
        $this->can($request, 'delete');
        abort_unless($form->portal_service_id === $service->id, 404);
        $form->delete();

        return redirect("/portaaldiensten/{$service->id}");
    }

    protected function validatedForm(Request $request): array
    {
        $id = fn (string $table) => ['nullable', 'integer', Rule::exists($table, 'id')];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'], 'intro' => ['nullable', 'string', 'max:5000'], 'active' => ['boolean'],
            'result' => ['required', Rule::in(array_keys(PortalForm::RESULTS))],
            'link_url' => ['nullable', 'required_if:result,link', 'string', 'max:500', 'regex:/^https?:\/\//i'],
            'needs_approval' => ['boolean'],
            'knowledge_item_ids' => ['nullable', 'array', 'max:10'], 'knowledge_item_ids.*' => ['integer', Rule::exists('knowledge_items', 'id')],
            'fields' => ['array', 'max:60'],
            'fields.*.key' => ['required', 'string', 'max:20', 'regex:/^[a-z0-9]+$/', 'distinct'],
            'fields.*.type' => ['required', Rule::in(array_keys(PortalForm::FIELD_TYPES))],
            'fields.*.label' => ['required', 'string', 'max:255'],
            'fields.*.help' => ['nullable', 'string', 'max:1000'],
            'fields.*.required' => ['boolean'],
            'fields.*.options' => ['nullable', 'array', 'max:50'], 'fields.*.options.*' => ['nullable', 'string', 'max:150'],
            'fields.*.maps_to' => ['nullable', Rule::in(['subject', 'request', 'asset', 'emergency', 'urgency', 'impact'])],
            // Keuzeveld → urgentie/impact: per keuze (tekst) de waarde uit de opzoeklijst
            'fields.*.show_if' => ['nullable', 'array'], 'fields.*.show_if.key' => ['nullable', 'string', 'max:20'], 'fields.*.show_if.value' => ['nullable', 'string', 'max:150'],
            'fields.*.option_values' => ['nullable', 'array', 'max:50'], 'fields.*.option_values.*' => ['nullable', 'integer', Rule::exists('lookup_values', 'id')],
            'fields.*.confirm_number' => ['boolean'],
            'fields.*.scope' => ['nullable', Rule::in(['organisation', 'location', 'all'])],
            'fields.*.asset_scope' => ['nullable', Rule::in(['own', 'organisation'])],
            'fields.*.asset_types' => ['nullable', 'array', 'max:50'], 'fields.*.asset_types.*' => ['integer', Rule::exists('asset_types', 'id')],
            'defaults' => ['nullable', 'array'],
            'defaults.ticket_type_id' => $id('lookup_values'), 'defaults.change_type_id' => $id('lookup_values'),
            'defaults.category_id' => $id('categories'), 'defaults.subcategory_id' => $id('categories'),
            'defaults.operator_group_id' => $id('operator_groups'), 'defaults.coordinator_id' => $id('users'),
            'defaults.change_template_id' => $id('change_templates'), 'defaults.impact_id' => $id('lookup_values'), 'defaults.urgency_id' => $id('lookup_values'),
            'defaults.subject_prefix' => ['nullable', 'boolean'],
            ...self::audienceRules(),
        ], [
            'name.required' => __('Give the form a name.'), 'link_url.required_if' => __('Enter the link.'), 'link_url.regex' => __('The link must start with http:// or https://.'),
            'fields.*.label.required' => __('Every field needs a question/label.'), 'fields.*.key.distinct' => __('Two fields have the same key.'),
        ]);
        $fields = [];
        $choices = []; // eerdere keuzevelden: sleutel → keuzes (voor "alleen tonen als")
        foreach ($data['fields'] ?? [] as $f) {
            $choice = in_array($f['type'], ['select', 'radio'], true);
            $options = $choice ? array_values(array_unique(array_filter(array_map(fn ($o) => trim((string) $o), $f['options'] ?? []), fn ($o) => $o !== ''))) : [];
            if ($choice && ! $options) {
                abort(back()->withErrors(['fields' => __('Enter at least one choice for ":label".', ['label' => $f['label']])])->withInput());
            }
            if ($f['type'] === 'file' && $data['result'] === 'change') {
                abort(back()->withErrors(['fields' => __('Attachments are only possible on forms that create a ticket.')])->withInput());
            }
            $maps = $f['maps_to'] ?? null;
            $maps = match (true) {
                $maps === 'asset' && $f['type'] !== 'asset' => null,
                $maps === 'emergency' && $f['type'] !== 'checkbox' => null,
                in_array($maps, ['urgency', 'impact'], true) && ! $choice => null,
                $maps === 'subject' && ! in_array($f['type'], ['text', 'select', 'radio', 'asset', 'person'], true) => null,
                $maps === 'request' && ! in_array($f['type'], ['textarea', 'text'], true) => null,
                default => $maps,
            };
            $fields[] = ['key' => $f['key'], 'type' => $f['type'], 'label' => trim($f['label']), 'help' => trim((string) ($f['help'] ?? '')) ?: null,
                'required' => in_array($f['type'], PortalForm::DISPLAY_TYPES, true) ? false : (bool) ($f['required'] ?? false),
                'options' => $options ?: null, 'maps_to' => $maps]
                // Keuze bepaalt urgentie/impact: alleen keuzes die echt bestaan, met een waarde uit de juiste lijst
                + (in_array($maps, ['urgency', 'impact'], true) ? ['option_values' => $this->optionValues($f['options'] ?? [], $f['option_values'] ?? [], $maps)] : [])
                // Alleen tonen als een eerder keuzeveld een bepaalde keuze heeft
                + (($if = $f['show_if'] ?? null) && in_array((string) ($if['value'] ?? ''), $choices[$if['key'] ?? ''] ?? [], true)
                    ? ['show_if' => ['key' => $if['key'], 'value' => (string) $if['value']]] : [])
                + ($f['type'] === 'person' ? ['scope' => $f['scope'] ?? 'organisation', 'confirm_number' => (bool) ($f['confirm_number'] ?? true)] : [])
                // Mijn object: kiezen uit eigen objecten of die van de organisatie, eventueel alleen bepaalde middelsoorten (sjablonen)
                + ($f['type'] === 'asset' ? ['asset_scope' => $f['asset_scope'] ?? 'own',
                    'asset_types' => array_values(array_unique(array_map('intval', $f['asset_types'] ?? [])))] : []);
            if ($choice) {
                $choices[$f['key']] = $options;
            }
        }
        $data['fields'] = $fields;
        $data['defaults'] = array_filter($data['defaults'] ?? [], fn ($v) => $v !== null && $v !== '');
        $data['knowledge_item_ids'] = array_values($data['knowledge_item_ids'] ?? []) ?: null;
        $data = self::normalizeAudience($data);
        if ($data['result'] !== 'link') {
            $data['link_url'] = null;
        }

        return $data;
    }

    /**
     * Keuzes → waarde uit de lijst urgenties of impacts. In het verzoek staat `option_values` als lijst naast `options`
     * (keuzeteksten kunnen punten bevatten); opgeslagen als keuzetekst → id.
     *
     * @return array<string, int>
     */
    protected function optionValues(array $options, array $values, string $maps): array
    {
        $allowed = LookupValue::query()->list($maps === 'urgency' ? 'urgencies' : 'impacts')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $out = [];
        foreach (array_values($options) as $i => $o) {
            $o = trim((string) $o);
            $v = (int) ($values[$i] ?? 0);
            if ($o !== '' && ! isset($out[$o]) && in_array($v, $allowed, true)) {
                $out[$o] = $v;
            }
        }

        return $out;
    }

    protected function builder(Request $request, PortalService $service, ?PortalForm $f): Response
    {
        $list = fn (string $l) => LookupValue::query()->list($l)->active()->get(['id', 'name'])->map(fn ($v) => ['value' => $v->id, 'label' => $v->name]);

        return Inertia::render('portaaldiensten/formulier', [
            'service' => ['id' => $service->id, 'name' => $service->name],
            'form' => $f ? ['id' => $f->id] : null,
            'values' => $f ? [
                'name' => $f->name, 'intro' => $f->intro ?? '', 'active' => $f->active, 'result' => $f->result, 'link_url' => $f->link_url ?? '',
                'needs_approval' => $f->needs_approval, 'knowledge_item_ids' => $f->knowledge_item_ids ?? [], 'fields' => $f->fields ?? [], 'defaults' => (object) ($f->defaults ?? []),
                'audience' => self::audience($f),
            ] : [
                'name' => '', 'intro' => '', 'active' => true, 'result' => 'ticket1', 'link_url' => '', 'needs_approval' => false, 'knowledge_item_ids' => [],
                'fields' => [
                    ['key' => Str::lower(Str::random(6)), 'type' => 'text', 'label' => __('Brief description'), 'help' => null, 'required' => true, 'options' => null, 'maps_to' => 'subject'],
                    ['key' => Str::lower(Str::random(6)), 'type' => 'textarea', 'label' => __('Clarification'), 'help' => null, 'required' => false, 'options' => null, 'maps_to' => 'request'],
                ],
                'defaults' => (object) [],
                'audience' => self::audience(null),
            ],
            'fieldTypes' => self::translated(PortalForm::FIELD_TYPES),
            // Wijzigingsbeheer uit: formulieren kunnen geen wijziging meer aanmaken (een bestaand wijzigingsformulier houdt zijn keuze zichtbaar)
            'results' => array_filter(self::translated(PortalForm::RESULTS), fn ($r) => $r !== 'change' || Modules::enabled('changes') || ($f?->result ?? null) === 'change', ARRAY_FILTER_USE_KEY),
            'assetsEnabled' => Modules::enabled('assets'),
            'assetTypes' => Modules::enabled('assets') ? AssetType::query()->active()->orderBy('name')->get(['id', 'name'])->map(fn ($t) => ['value' => $t->id, 'label' => $t->name]) : [],
            'options' => [
                'ticket_types' => $list('ticket_types'), 'change_types' => $list('change_types'), 'impacts' => $list('impacts'), 'urgencies' => $list('urgencies'),
                'categories' => Category::query()->whereNull('parent_id')->active()->orderBy('position')->orderBy('name')->with(['children' => fn ($q) => $q->active()])->get()
                    ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'children' => $c->children->map(fn ($x) => ['value' => $x->id, 'label' => $x->name])]),
                'groups' => OperatorGroup::query()->active()->orderBy('name')->get()->map(fn ($g) => ['value' => $g->id, 'label' => $g->name,
                    'first' => $g->hasTask('first_line'), 'second' => $g->hasTask('second_line'), 'changes' => $g->hasTask('changes')]),
                'operators' => User::query()->active()->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => $u->id, 'label' => $u->name]),
                'templates' => ChangeTemplate::query()->active()->where('kind', 'simple')->orderBy('name')->get(['id', 'name'])->map(fn ($t) => ['value' => $t->id, 'label' => $t->name]),
                'knowledge' => KnowledgeItem::query()->forPortal()->orderBy('title')->limit(500)->get(['id', 'number', 'title'])->map(fn ($k) => ['value' => $k->id, 'label' => trim($k->number.' '.$k->title)]),
            ],
            'canWrite' => $request->user()->permits('portal.services', 'write'),
            'canDelete' => (bool) $f && $request->user()->permits('portal.services', 'delete'),
        ]);
    }
}
