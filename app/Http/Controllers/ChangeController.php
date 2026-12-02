<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Category;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\ChangeTemplate;
use App\Models\KnowledgeItem;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\PortalApproval;
use App\Models\Problem;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ChangeService;
use App\Services\NotificationService;
use App\Support\Audit;
use App\Support\ChangeFields;
use App\Support\Mentions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Wijzigingskaart (eenvoudig/uitgebreid) en activiteitkaart (Wijzigingsbeheer). */
class ChangeController extends Controller
{
    public function __construct(protected ChangeService $service) {}

    protected function can(Request $request, string $item, string $action): void
    {
        abort_unless($request->user()->permits($item, $action), 403, __('You do not have permission for this action.'));
    }

    /* ------------------------------------------------------------------ Wijziging */

    public function create(Request $request): Response
    {
        $this->can($request, 'changes.changes', 'create');
        $kind = $request->query('soort') === 'uitgebreid' ? 'extended' : 'simple';
        $values = array_fill_keys(ChangeService::FIELDS, null) + ['kind' => $kind, 'template_id' => null, 'action' => '', '_ticket' => null, '_problem' => null,
            'started' => false, 'implemented' => false, 'closed' => false];
        // Standaardwaarden uit Wijzigingsbeheer → Algemeen (een sjabloon gaat hiervoor)
        $general = ChangeFields::general();
        $coordinator = match (array_key_exists('coordinator', $general) ? (string) $general['coordinator'] : 'self') {
            'self' => $request->user()->id, '' => null, default => (int) $general['coordinator'],
        };
        $values = array_replace($values, ['regarding' => 'object', 'acceptance' => false, 'evaluation' => $kind === 'extended' && ($general['evaluation_default'] ?? true),
            'emergency' => false, 'asap' => false, 'new_application' => false, 'known_errors' => false,
            'time_spent_minutes' => 0, 'costs' => 0, 'budget_minutes' => 0, 'budget_costs' => 0, 'coordinator_id' => $coordinator,
            'operator_group_id' => filled($general['operator_group_id'] ?? null) ? (int) $general['operator_group_id'] : null,
            'status_id' => LookupValue::query()->list('change_statuses')->active()->value('id')]);
        $asset = null;

        if (($tpl = ChangeTemplate::find($request->integer('sjabloon'))) && ! $tpl->archived_at) {
            $values = array_replace($values, array_filter([
                'template_id' => $tpl->id, 'kind' => $tpl->kind, 'change_type_id' => $tpl->change_type_id, 'category_id' => $tpl->category_id,
                'subcategory_id' => $tpl->subcategory_id, 'subject' => $tpl->subject, 'request' => $tpl->request, 'evaluation' => $tpl->evaluation, 'acceptance' => $tpl->acceptance,
                'operator_group_id' => $tpl->operator_group_id, 'coordinator_id' => $tpl->coordinator_id ?? $values['coordinator_id'],
            ], fn ($v) => $v !== null));
        }
        // Aanmaken → Wijziging vanuit een melding of probleem: gegevens overnemen en koppelen (wordt hiermee opgelost)
        if (($t = Ticket::with('asset.type')->find($request->integer('melding'))) && $request->user()->permits($t->line === 2 ? 'tickets.second_line' : 'tickets.first_line', 'read')) {
            $req = $t->actions()->where('type', 'request')->oldest('id')->value('body');
            $values = array_replace($values, ['_ticket' => $t->id, 'subject' => $values['subject'] ?? $t->subject, 'caller_id' => $t->caller_id,
                'category_id' => $values['category_id'] ?? $t->category_id, 'subcategory_id' => $values['subcategory_id'] ?? $t->subcategory_id,
                'impact_id' => $t->impact_id, 'urgency_id' => $t->urgency_id, 'priority_id' => $t->priority_id, 'asset_id' => $t->asset_id,
                'request' => trim(($values['request'] ?? '').($req ?? '').'<p>— '.e(__('Copied from ticket :number', ['number' => $t->number])).'</p>')]);
            $asset = $t->asset;
        }
        if (($p = Problem::with('asset.type')->find($request->integer('probleem'))) && $request->user()->permits('problems.problems', 'read')) {
            $values = array_replace($values, ['_problem' => $p->id, 'subject' => $values['subject'] ?? $p->subject,
                'category_id' => $values['category_id'] ?? $p->category_id, 'subcategory_id' => $values['subcategory_id'] ?? $p->subcategory_id,
                'impact_id' => $p->impact_id, 'urgency_id' => $p->urgency_id, 'priority_id' => $p->priority_id, 'asset_id' => $p->asset_id,
                'request' => trim(($values['request'] ?? '').($p->description ?? '').'<p>— '.e(__('Created from problem :number', ['number' => $p->number])).'</p>')]);
            $asset ??= $p->asset;
        }

        return $this->card($request, null, $values, $asset);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'create');
        $data = $this->validated($request, true);
        $data = ChangeFields::enforce($data['kind'], $data, [], false);
        $c = $this->service->save(new Change, $data, $request->user());

        return redirect("/wijzigingen/{$c->id}")->with('replaced_tab', '/wijzigingen/nieuw');
    }

    public function show(Request $request, Change $change): Response
    {
        $this->can($request, 'changes.changes', 'read');
        $values = $change->only(ChangeService::FIELDS) + ['kind' => $change->kind, 'template_id' => $change->template_id, 'action' => '',
            'started' => (bool) $change->started_at, 'implemented' => (bool) $change->implemented_at, 'closed' => ! $change->isOpen()];
        foreach (['submitted_at', 'planned_authorization_at', 'planned_start_at', 'planned_implementation_at', 'planned_end_at'] as $d) {
            $values[$d] = $change->{$d}?->format('Y-m-d\TH:i');
        }
        $values['costs'] = (float) $change->costs;
        $values['budget_costs'] = (float) $change->budget_costs;

        return $this->card($request, $change, $values, $change->asset()->with('type')->first());
    }

    /** Bladwijzer (ster) aan/uit: bij een wijziging door iemand anders krijg je een notificatie. */
    public function bookmark(Request $request, Change $change): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'read');
        $change->toggleBookmark($request->user());

        return back();
    }

    public function update(Request $request, Change $change): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'write');
        $this->abortIfArchived($change);
        $data = $this->validated($request, false);
        // Eenvoudige wijziging sluiten via het vinkje: ook de velden die "verplicht bij sluiten" zijn
        $closing = $change->kind === 'simple' && $change->isOpen() && ! empty($data['closed']);
        $data = ChangeFields::enforce($change->kind, $data, $change->only(ChangeService::FIELDS), $closing);
        $this->service->save($change, $data, $request->user());
        // Volgers (bladwijzer) een notificatie als er iets is gewijzigd of een actie is toegevoegd
        $action = trim(html_entity_decode(strip_tags((string) ($data['action'] ?? ''))));
        if ($change->wasChanged() || $action !== '') {
            app(NotificationService::class)->bookmarkUpdated($change->bookmarkedBy()->pluck('users.id')->all(), $request->user(), 'wijziging',
                $change->number.' '.$change->subject, '/wijzigingen/'.$change->id, $action !== '' ? fn () => __('New action: :text', ['text' => Str::limit($action, 140)]) : '');
        }

        return back();
    }

    public function archive(Request $request, Change $change): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'archive');
        $change->archive(Change::archiveReasonFrom($request));
        $reason = $change->archiveReasonName();
        $change->logSystem($reason ? __('Archived (reason: :reason)', ['reason' => $reason]) : __('Archived'));

        return back();
    }

    /** Fase goedkeuren of afwijzen (traject). */
    /** Doorzetten naar een andere behandelaarsgroep (bv. Servicedesk → Autorisaties), met reden in de tijdlijn. */
    public function forward(Request $request, Change $change): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'write');
        abort_unless($change->isOpen(), 422, __('This change is closed.'));
        $data = $request->validate([
            'operator_group_id' => ['required', 'integer', Rule::exists('operator_groups', 'id')],
            'operator_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'reason' => ['required', 'string', 'max:2000'],
        ], ['reason.required' => __('Give a reason for forwarding.'), 'operator_group_id.required' => __('Choose an operator group.')]);
        $group = OperatorGroup::findOrFail($data['operator_group_id']);
        $from = $change->operatorGroup?->name ?? __('no operator group');
        $fromId = $change->operator_group_id;
        $this->service->save($change, ['operator_group_id' => $group->id, 'operator_id' => $data['operator_id'] ?? null], $request->user());
        $change->forceFill(['forwarded_from_group_id' => $fromId, 'forwarded_by' => $request->user()->id, 'forwarded_at' => now(), 'forward_reason' => $data['reason']])->save();
        $change->logAction('<p><strong>'.e(__('Forwarded from :from to :to:', ['from' => $from, 'to' => $group->name])).'</strong> '.e($data['reason']).'</p>', $request->user()->id);
        app(NotificationService::class)->notify($data['operator_id'] ?? null, $data['operator_id'] ?? null ? null : $group->id, 'assigned',
            $request->user(), __('Change forwarded to :group', ['group' => $group->name]), "{$change->number} {$change->subject}\n{$data['reason']}", "/wijzigingen/{$change->id}");

        return back();
    }

    /** Afsluiten zonder implementatie (overbodig, geen akkoord, …): wijziging afgewezen met reden. */
    public function cancelChange(Request $request, Change $change): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'write');
        abort_unless($change->isOpen(), 422, __('This change is already closed.'));
        $reason = $request->validate(['reason' => ['required', 'string', 'max:2000']], ['reason.required' => __('Give a reason.')])['reason'];
        $this->service->reject($change, $request->user(), __('Closed without implementation: :reason', ['reason' => $reason]));

        return back();
    }

    /** Terugzetten naar de bak waar de wijziging vandaan kwam. */
    public function forwardBack(Request $request, Change $change): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'write');
        abort_unless($change->isOpen() && $change->forwarded_from_group_id, 422);
        $note = trim((string) $request->validate(['note' => ['nullable', 'string', 'max:2000']])['note'] ?? '');
        $back = OperatorGroup::findOrFail($change->forwarded_from_group_id);
        $from = $change->operatorGroup?->name ?? __('no operator group');
        $by = $change->forwarded_by;
        $this->service->save($change, ['operator_group_id' => $back->id, 'operator_id' => null], $request->user());
        $change->forceFill(['forwarded_from_group_id' => null, 'forwarded_by' => null, 'forwarded_at' => null, 'forward_reason' => null])->save();
        $change->logAction('<p><strong>'.e(__('Returned from :from to :to', ['from' => $from, 'to' => $back->name])).'</strong>'.($note ? ': '.e($note) : '').'</p>', $request->user()->id);
        app(NotificationService::class)->notify($by, $by ? null : $back->id, 'updated', $request->user(),
            __('Change returned to :group', ['group' => $back->name]), "{$change->number} {$change->subject}".($note ? "\n{$note}" : ''), "/wijzigingen/{$change->id}");

        return back();
    }

    public function decide(Request $request, Change $change): RedirectResponse
    {
        abort_unless($this->service->canApprove($change, $request->user()), 403, __('You may not approve this phase.'));
        if ($request->input('decision') === 'reopen') {
            $this->service->reopen($change, $request->user(), $request->input('note'), $request->input('phase'));

            return back();
        }
        $reason = (bool) (ChangeFields::general()['reject_reason'] ?? true);
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'note' => ['nullable', ...($reason ? ['required_if:decision,reject'] : []), 'string', 'max:2000']],
            ['note.required_if' => __('Give a reason for rejecting.')]);
        if ($data['decision'] === 'reject') {
            $this->service->reject($change, $request->user(), (string) ($data['note'] ?? ''));

            return back();
        }
        // Laatste fase goedkeuren = sluiten: velden die "verplicht bij sluiten" zijn moeten gevuld zijn
        if ($change->nextPhase() === 'closed') {
            try {
                ChangeFields::assertComplete($change->kind, $change->only(ChangeService::FIELDS), true);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages(['phase' => __('First fill in the required fields: :fields', ['fields' => implode(' ', collect($e->errors())->flatten()->all())])]);
            }
        }
        $this->service->advance($change, $request->user(), $data['note'] ?? null);

        return back();
    }

    public function link(Request $request, Change $change): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'write');
        $data = $request->validate(['type' => ['required', Rule::in(['tickets', 'problems'])], 'relation' => ['required', Rule::in(['solves', 'caused'])],
            'ids' => ['required', 'array'], 'ids.*' => ['integer']]);
        foreach ($data['ids'] as $id) {
            if ($data['type'] === 'tickets' && ($t = Ticket::find($id))) {
                $this->service->linkTicket($change, $t, $data['relation'], $request->user());
            } elseif ($data['type'] === 'problems' && ($p = Problem::find($id))) {
                $this->service->linkProblem($change, $p, $data['relation'], $request->user());
            }
        }

        return back();
    }

    /** Kennisitems koppelen aan de wijziging (koppelvenster op het tabblad Koppelingen → Kennisitems). */
    public function linkKnowledge(Request $request, Change $change): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'write');
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer', Rule::exists('knowledge_items', 'id')]])['ids'];
        $change->knowledgeItems()->syncWithoutDetaching($ids);
        foreach (KnowledgeItem::whereIn('id', $ids)->get() as $k) {
            $change->logSystem(__('Knowledge article :number linked', ['number' => $k->number]), $request->user()->id);
            Audit::linked($change, $k);
        }

        return back();
    }

    public function unlinkKnowledge(Request $request, Change $change, KnowledgeItem $item): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'write');
        $change->knowledgeItems()->detach($item->id);
        Audit::linked($change, $item, unlink: true);

        return back();
    }

    public function unlink(Request $request, Change $change, string $type, int $id): RedirectResponse
    {
        $this->can($request, 'changes.changes', 'write');
        $type === 'meldingen' ? $change->tickets()->detach($id) : $change->problems()->detach($id);
        if ($target = ($type === 'meldingen' ? Ticket::find($id) : Problem::find($id))) {
            Audit::linked($change, $target, unlink: true);
        }

        return back();
    }

    protected function validated(Request $request, bool $new): array
    {
        $lookup = fn (string $list) => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', $list)];
        $id = fn (string $table) => ['nullable', 'integer', Rule::exists($table, 'id')];
        $html = ['nullable', 'string', 'max:200000'];
        $text = ['nullable', 'string', 'max:150'];

        return $request->validate([
            'kind' => [$new ? 'required' : 'nullable', Rule::in(['simple', 'extended'])], 'template_id' => $id('change_templates'),
            'subject' => ['required', 'string', 'max:255'], 'request' => $html, 'caller_id' => $id('persons'),
            'change_type_id' => $lookup('change_types'), 'change_reason_id' => $lookup('change_reasons'), 'status_id' => $lookup('change_statuses'),
            'category_id' => $id('categories'), 'subcategory_id' => $id('categories'), 'evaluation' => ['boolean'], 'acceptance' => ['boolean'], 'external_number' => ['nullable', 'string', 'max:100'],
            'regarding' => ['nullable', Rule::in(['object', 'location'])], 'asset_id' => $id('assets'), 'location_id' => $id('locations'),
            'emergency' => ['boolean'], 'asap' => ['boolean'], 'impact_id' => $lookup('impacts'), 'urgency_id' => $lookup('urgencies'), 'priority_id' => $lookup('priorities'),
            'coordinator_id' => $id('users'), 'operator_group_id' => $id('operator_groups'), 'operator_id' => $id('users'), 'supplier_id' => $id('suppliers'),
            'approver_group_id' => $id('operator_groups'), 'approver_id' => $id('users'),
            'submitted_at' => ['nullable', 'date'], 'planned_authorization_at' => ['nullable', 'date'], 'planned_start_at' => ['nullable', 'date'],
            'planned_implementation_at' => ['nullable', 'date'], 'planned_end_at' => ['nullable', 'date'],
            'time_spent_minutes' => ['nullable', 'integer', 'min:0'], 'costs' => ['nullable', 'numeric', 'min:0'],
            'budget_minutes' => ['nullable', 'integer', 'min:0'], 'budget_costs' => ['nullable', 'numeric', 'min:0'], 'remarks' => $html,
            'involved_internal' => ['nullable', 'string', 'max:2000'], 'involved_external' => ['nullable', 'string', 'max:2000'], 'new_application' => ['boolean'],
            'risks' => $html, 'communication' => $html, 'fallback' => $html,
            'test_method' => $text, 'tested_by' => $text, 'test_notes' => $html, 'acceptance_method' => $text, 'acceptant' => $text, 'known_errors' => ['boolean'],
            'started' => ['boolean'], 'implemented' => ['boolean'], 'closed' => ['boolean'],
            'action' => $html, '_ticket' => $id('tickets'), '_problem' => $id('problems'),
        ], ['subject.required' => __('Enter a brief description.')]) + ['time_spent_minutes' => 0, 'costs' => 0, 'budget_minutes' => 0, 'budget_costs' => 0];
    }

    protected function options(): array
    {
        $opt = fn (string $list) => LookupValue::query()->list($list)->active()->get(['id', 'name', 'meta'])
            ->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'meta' => (object) ($v->meta ?? [])])->all();

        return [
            'change_types' => $opt('change_types'), 'change_reasons' => $opt('change_reasons'), 'statuses' => $opt('change_statuses'), 'activity_statuses' => $opt('activity_statuses'),
            'impacts' => $opt('impacts'), 'urgencies' => $opt('urgencies'), 'priorities' => $opt('priorities'),
            'categories' => Category::query()->whereNull('parent_id')->active()->orderBy('position')->orderBy('name')->with(['children' => fn ($q) => $q->active()])->get()
                ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'children' => $c->children->map(fn ($x) => ['value' => $x->id, 'label' => $x->name])]),
            'groups' => OperatorGroup::query()->active()->orderBy('name')->with(['operators' => fn ($q) => $q->active()->with('person:id,number')->orderBy('name')])->get()
                ->map(fn ($g) => ['value' => $g->id, 'label' => $g->name, 'operators' => $g->operators->map(fn ($u) => ['value' => $u->id, 'label' => $u->name, 'code' => $u->person?->number])]),
            // Met personeelsnummer: aanvullen werkt ook op nummer
            'operators' => User::query()->active()->with('person:id,number')->orderBy('name')->get(['id', 'name', 'person_id'])->map(fn ($u) => ['value' => $u->id, 'label' => $u->name, 'code' => $u->person?->number]),
            'templates' => ChangeTemplate::query()->whereNull('archived_at')->orderBy('name')->get(['id', 'name', 'kind'])->map(fn ($t) => ['value' => $t->id, 'label' => $t->name, 'kind' => $t->kind]),
        ];
    }

    protected function card(Request $request, ?Change $c, array $values, $asset): Response
    {
        $user = $request->user();
        $c?->load(['caller', 'location', 'supplier']);
        $labels = [
            'caller_id' => $c?->caller ? ['id' => $c->caller->id, 'label' => $c->caller->display_name] : null,
            'location_id' => $c?->location ? ['id' => $c->location->id, 'label' => $c->location->name] : null,
            'supplier_id' => $c?->supplier ? ['id' => $c->supplier->id, 'label' => $c->supplier->name] : null,
        ];
        if (! $c && ($values['caller_id'] ?? null) && ($person = Person::find($values['caller_id']))) {
            $labels['caller_id'] = ['id' => $person->id, 'label' => $person->display_name];
        }

        return Inertia::render('wijzigingen/card', [
            'change' => $c ? [
                'id' => $c->id, 'number' => $c->number, 'kind' => $c->kind, 'phase' => $c->phase, 'archived' => (bool) $c->archived_at, 'archive_reason' => $c->archiveReasonName(),
                'bookmarked' => $c->bookmarkedBy()->whereKey($request->user()->id)->exists(),
                'created' => $c->created_at->format('d-m-Y H:i').($c->creator ? ' ('.$c->creator->name.')' : ''), 'updated' => $c->updated_at->format('d-m-Y H:i'),
                'dates' => collect(['requested_at', 'submitted_at', 'authorized_at', 'started_at', 'implemented_at', 'closed_at'])
                    ->mapWithKeys(fn ($f) => [$f => $c->{$f}?->format('d-m-Y H:i')]),
                'next_phase' => $c->nextPhase(), 'blockers' => $c->isOpen() ? $this->service->blockerItems($c) : [],
                'can_approve' => $c->isOpen() && $this->service->canApprove($c, $user),
                'can_reopen' => ! $c->isOpen() && $this->service->canApprove($c, $user),
                'can_forward' => $c->isOpen() && $user->permits('changes.changes', 'write'),
                'forwarded' => $c->forwarded_from_group_id ? [
                    'from' => OperatorGroup::find($c->forwarded_from_group_id)?->name, 'by' => User::find($c->forwarded_by)?->name,
                    'at' => $c->forwarded_at?->format('d-m-Y H:i'), 'reason' => $c->forward_reason,
                ] : null,
                'timeline' => $tl = $c->timeline(),
                // Nummers in de tijdlijn aanklikbaar (wijzigingen, activiteiten, problemen, meldingen, …)
                'links' => (object) Mentions::autoLinks(collect($tl)->pluck('body')),
                'activities' => $c->activities()->with(['operator', 'operatorGroup', 'status', 'dependsOn'])->get()->map(fn (ChangeActivity $a) => self::activityRow($a))->all(),
                'phase_logs' => $c->phaseLogs()->with('user')->get()->map(fn ($l) => [
                    'from' => isset(Change::PHASES[$l->from_phase]) ? __(Change::PHASES[$l->from_phase]) : null, 'to' => isset(Change::PHASES[$l->to_phase]) ? __(Change::PHASES[$l->to_phase]) : $l->to_phase, 'decision' => $l->decision,
                    'user' => $l->user?->name, 'as' => $l->approved_as, 'note' => $l->note, 'at' => $l->created_at->format('d-m-Y H:i'),
                ])->all(),
                'tickets' => $c->tickets()->with(['caller', 'status'])->get()->map(fn (Ticket $t) => [
                    'id' => $t->id, 'number' => $t->number, 'line' => $t->line, 'subject' => $t->subject, 'caller' => $t->callerDisplayName(),
                    'status' => $t->status?->name, 'relation' => $t->pivot->relation, 'closed' => (bool) $t->closed_at,
                ])->all(),
                'problems' => $c->problems()->with('status')->get()->map(fn (Problem $p) => [
                    'id' => $p->id, 'number' => $p->number, 'subject' => $p->subject, 'status' => $p->status?->name, 'relation' => $p->pivot->relation, 'known_error' => $p->known_error,
                ])->all(),
                'linked_activities' => ActivityLinkController::activitiesFor($c),
                'appointments' => Appointment::linkedTo($c),
                'contracts' => ContractLinkController::cardData($c, $c->caller?->organisation_id),
                'knowledge' => $c->knowledgeItems()->orderBy('number')->get(['knowledge_items.id', 'number', 'title'])
                    ->map(fn ($k) => ['id' => $k->id, 'number' => $k->number, 'title' => $k->title])->all(),
            ] : null,
            'values' => $values,
            'labels' => $labels,
            'asset' => $asset ? ['id' => $asset->id, 'number' => $asset->number, 'type' => $asset->type?->name, 'summary' => $asset->summary] : null,
            'phases' => self::translated(Change::PHASES),
            'kinds' => self::translated(Change::KINDS),
            'options' => $this->options(),
            // Per soort: op een nieuwe kaart kan de soort nog wisselen
            'fields' => ['simple' => ChangeFields::config('simple')['fields'], 'extended' => ChangeFields::config('extended')['fields']],
            'evaluationDefault' => (bool) (ChangeFields::general()['evaluation_default'] ?? true),
            'can' => [
                'write' => $user->permits('changes.changes', $c ? 'write' : 'create') && ! $c?->archived_at,
                'archive' => $user->permits('changes.changes', 'archive'),
                'activities' => $user->permits('changes.activities', 'create'),
            ],
        ]);
    }

    public static function activityRow(ChangeActivity $a): array
    {
        return [
            'id' => $a->id, 'number' => $a->number, 'subject' => $a->subject, 'kind' => $a->kind, 'phase' => $a->phase, 'position' => $a->position,
            'operator' => $a->operator?->name, 'group' => $a->operatorGroup?->name, 'status' => $a->status?->name,
            'planned_start' => $a->planned_start_at?->format('Y-m-d\TH:i'), 'planned_end' => $a->planned_end_at?->format('Y-m-d\TH:i'),
            'started' => (bool) $a->started_at, 'completed' => (bool) $a->completed_at, 'skipped' => $a->skipped, 'skip_reason' => $a->skip_reason,
            'approval' => $a->approval, 'done' => $a->isDone(), 'depends_on' => $a->dependsOn ? ['id' => $a->dependsOn->id, 'number' => $a->dependsOn->number] : null,
            'updated' => $a->updated_at?->format('d-m-Y H:i'),
        ];
    }

    /* ------------------------------------------------------------------ Activiteit */

    public function createActivity(Request $request, Change $change): Response
    {
        $this->can($request, 'changes.activities', 'create');
        $phase = in_array($request->query('fase'), Change::OPEN_PHASES, true) ? $request->query('fase') : ($change->isOpen() ? $change->phase : 'progress');
        $start = now()->addHour()->startOfHour();

        $kind = $request->query('soort') === 'autorisatie' ? 'authorization' : 'normal';

        return $this->activityCard($request, $change, null, [
            'subject' => '', 'description' => '', 'kind' => $kind,
            // Eenvoudig: activiteiten in uitvoering; een autorisatie kan ook in de aanvraagfase (akkoord vóór uitvoering)
            'phase' => match (true) {
                // Autorisatie: eerst akkoord, dan uitvoeren → aanvraagfase zolang die loopt
                $kind === 'authorization' && $change->phase === 'request' && ! $request->has('fase') => 'request',
                $change->kind === 'simple' && ($kind === 'normal' || $phase === 'evaluation') => 'progress',
                default => $phase,
            }, 'depends_on_id' => null,
            'planned_start_at' => $start->format('Y-m-d\TH:i'), 'planned_end_at' => $start->copy()->addDay()->format('Y-m-d\TH:i'), 'fixed_planning' => false,
            'operator_group_id' => $change->operator_group_id, 'operator_id' => null,
            'status_id' => ChangeService::defaultActivityStatus(),
            'started' => false, 'completed' => false, 'skipped' => false, 'skip_reason' => '', 'approval' => null, 'time_spent_minutes' => 0, 'action' => '',
            'approvers' => [], 'approval_mode' => 'all',
        ]);
    }

    public function storeActivity(Request $request, Change $change): RedirectResponse
    {
        $this->can($request, 'changes.activities', 'create');
        $a = $this->service->saveActivity(new ChangeActivity(['change_id' => $change->id]), $this->activityData($request, $change, null), $request->user());

        return redirect("/activiteiten/{$a->id}")->with('replaced_tab', "/wijzigingen/{$change->id}/activiteiten/nieuw");
    }

    public function showActivity(Request $request, ChangeActivity $activity): Response
    {
        $this->can($request, 'changes.activities', 'read');
        $v = $activity->only(ChangeService::ACTIVITY_FIELDS) + ['started' => (bool) $activity->started_at, 'completed' => (bool) $activity->completed_at,
            'skipped' => $activity->skipped, 'approval' => $activity->approval, 'action' => '',
            'approvers' => $activity->approvers()->with(['user', 'person'])->get()->map(fn ($r) => ['user_id' => $r->user_id, 'person_id' => $r->person_id, 'label' => $r->name()])->all()];
        foreach (['planned_start_at', 'planned_end_at'] as $d) {
            $v[$d] = $activity->{$d}?->format('Y-m-d\TH:i');
        }

        return $this->activityCard($request, $activity->change, $activity, $v);
    }

    /** Besluit van de ingelogde behandelaar als goedkeurder van een autorisatie-activiteit. */
    public function decideActivity(Request $request, ChangeActivity $activity): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'note' => ['nullable', 'string', 'max:2000', 'required_if:decision,reject']],
            ['note.required_if' => __('Indicate why you are rejecting.')]);
        $row = $activity->approvers()->where('user_id', $request->user()->id)->where('status', 'pending')->first();
        abort_unless($row, 403, __('You are not a (pending) approver of this activity.'));
        $this->service->decideApprover($row, $data['decision'] === 'approve', $data['note'] ?? null, $request->user());

        return back();
    }

    public function updateActivity(Request $request, ChangeActivity $activity): RedirectResponse
    {
        $this->can($request, 'changes.activities', 'write');
        $this->abortIfArchived($activity->change);
        $this->service->saveActivity($activity, $this->activityData($request, $activity->change, $activity), $request->user());

        return back();
    }

    /** Planner: activiteit verslepen (start/eind) of afhankelijkheid leggen (Ctrl+klik). */
    public function planActivity(Request $request, ChangeActivity $activity): RedirectResponse
    {
        $this->can($request, 'changes.activities', 'write');
        $data = $request->validate([
            'planned_start_at' => ['sometimes', 'required', 'date'],
            'planned_end_at' => ['sometimes', 'required', 'date', 'after_or_equal:planned_start_at'],
            'depends_on_id' => ['sometimes', 'nullable', 'integer', Rule::exists('change_activities', 'id')->where('change_id', $activity->change_id)],
        ]);
        if (array_key_exists('depends_on_id', $data) && (int) $data['depends_on_id'] === $activity->id) {
            return back()->withErrors(['depends_on_id' => __('An activity cannot come after itself.')]);
        }
        // Geen kringverwijzing (A na B na A)
        for ($dep = isset($data['depends_on_id']) ? ChangeActivity::find($data['depends_on_id']) : null, $i = 0; $dep && $i < 100; $dep = $dep->dependsOn, $i++) {
            if ($dep->id === $activity->id) {
                return back()->withErrors(['depends_on_id' => __('That would create a circular reference.')]);
            }
        }
        $activity->fill($data)->save();
        $change = $activity->change;
        if (isset($data['planned_start_at'])) {
            $line = __(':number moved to :start – :end', ['number' => $activity->number, 'start' => $activity->planned_start_at->format('d-m-Y H:i'), 'end' => (string) $activity->planned_end_at?->format('d-m-Y H:i')]);
        } else {
            $line = $activity->depends_on_id
                ? __(':number comes after :other', ['number' => $activity->number, 'other' => (string) ChangeActivity::find($activity->depends_on_id)?->number])
                : __(':number: dependency removed', ['number' => $activity->number]);
        }
        $activity->logSystem($line, $request->user()->id);
        $change->logSystem($line, $request->user()->id);

        return back();
    }

    public function deleteActivity(Request $request, ChangeActivity $activity): RedirectResponse
    {
        $this->can($request, 'changes.activities', 'delete');
        abort_if($activity->isDone(), 422, __('A completed activity cannot be deleted.'));
        $activity->change->logSystem(__('Activity :number :subject deleted', ['number' => $activity->number, 'subject' => $activity->subject]), $request->user()->id);
        $activity->delete();

        return redirect("/wijzigingen/{$activity->change_id}")->with('replaced_tab', "/activiteiten/{$activity->id}");
    }

    protected function activityData(Request $request, Change $change, ?ChangeActivity $a): array
    {
        $id = fn (string $table) => ['nullable', 'integer', Rule::exists($table, 'id')];

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:200000'],
            'kind' => ['required', Rule::in(['normal', 'authorization'])], 'phase' => ['required', Rule::in(Change::OPEN_PHASES)],
            'depends_on_id' => ['nullable', 'integer', Rule::exists('change_activities', 'id')->where('change_id', $change->id)],
            'planned_start_at' => ['nullable', 'date'], 'planned_end_at' => ['nullable', 'date', 'after_or_equal:planned_start_at'], 'fixed_planning' => ['boolean'],
            'operator_group_id' => $id('operator_groups'), 'operator_id' => $id('users'),
            'status_id' => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'activity_statuses')],
            'started' => ['boolean'], 'completed' => ['boolean'], 'skipped' => ['boolean'], 'skip_reason' => ['nullable', 'string', 'max:255'],
            'approval' => ['nullable', Rule::in(['approved', 'rejected'])], 'time_spent_minutes' => ['nullable', 'integer', 'min:0'],
            'asap' => ['boolean'], 'approval_mode' => ['nullable', Rule::in(['all', 'any'])],
            'approvers' => ['sometimes', 'array', 'max:100'],
            'approvers.*.user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'approvers.*.person_id' => ['nullable', 'integer', Rule::exists('persons', 'id')],
            'action' => ['nullable', 'string', 'max:200000'],
        ], ['subject.required' => __('Enter a brief description.'), 'planned_end_at.after_or_equal' => __('The end date is earlier than the start date.')]) + ['time_spent_minutes' => 0];

        // Afronden (of akkoord geven): ook de velden die "verplicht bij afronden" zijn
        $closing = (! empty($data['completed']) && ! $a?->completed_at) || (($data['approval'] ?? null) === 'approved' && $a?->approval !== 'approved');

        return ChangeFields::enforce('activity', $data, $a?->only(ChangeService::ACTIVITY_FIELDS) ?? [], $closing);
    }

    protected function activityCard(Request $request, Change $change, ?ChangeActivity $a, array $values): Response
    {
        $user = $request->user();
        $change->load(['caller', 'changeType', 'category', 'subcategory', 'priority', 'impact', 'coordinator', 'asset']);

        return Inertia::render('wijzigingen/activiteit', [
            'activity' => $a ? ['id' => $a->id, 'number' => $a->number, 'done' => $a->isDone(), 'objects' => $a->linkedAssetRows(), 'links_cards' => ActivityLinkController::rows($a), 'appointments' => Appointment::linkedTo($a), 'timeline' => $atl = $a->timeline(), 'links' => (object) Mentions::autoLinks(collect($atl)->pluck('body')),
                // Goedkeurders met hun besluit; "mine" = de ingelogde behandelaar mag nu beslissen
                'approvers' => $a->approvers()->with(['user', 'person'])->get()->map(fn ($r) => [
                    'id' => $r->id, 'kind' => $r->user_id ? 'user' : 'person', 'name' => $r->name(), 'status' => $r->status, 'note' => $r->note,
                    'at' => $r->decided_at?->format('d-m-Y H:i'), 'mine' => $r->user_id === $user->id && $r->status === 'pending' && ! $a->approval,
                ])->all(),
                'portal_approval' => ($pa = PortalApproval::query()->where('subject_type', ChangeActivity::class)->where('subject_id', $a->id)->where('status', '!=', 'cancelled')->latest('id')->first())
                    ? ['status' => $pa->status, 'note' => $pa->note, 'at' => ($pa->decided_at ?? $pa->created_at)->format('d-m-Y H:i')] : null,
                'created' => $a->created_at->format('d-m-Y H:i'), 'updated' => $a->updated_at->format('d-m-Y H:i')] : null,
            'change' => [
                'id' => $change->id, 'number' => $change->number, 'subject' => $change->subject, 'kind' => $change->kind, 'phase' => $change->phase,
                // Fasen die deze wijziging doet (activiteit plannen in een fase)
                'phase_keys' => array_values(array_filter(Change::OPEN_PHASES, fn ($p) => $change->hasPhase($p))),
                'caller' => $change->caller?->display_name, 'type' => $change->changeType?->name,
                'category' => trim(($change->category?->name ?? '').($change->subcategory ? ' - '.$change->subcategory->name : '')),
                'object' => $change->asset?->number, 'priority' => $change->priority?->name, 'impact' => $change->impact?->name,
                'coordinator' => $change->coordinator?->name,
                'activities' => $change->activities()->with(['operator', 'operatorGroup', 'status', 'dependsOn'])->get()->map(fn ($x) => self::activityRow($x))->all(),
            ],
            'values' => $values,
            'phases' => self::translated(Change::PHASES),
            'options' => $this->options(),
            'fields' => ChangeFields::config('activity')['fields'],
            'can' => ['write' => $user->permits('changes.activities', $a ? 'write' : 'create') && ! $change->archived_at, 'delete' => $user->permits('changes.activities', 'delete')],
        ]);
    }
}
