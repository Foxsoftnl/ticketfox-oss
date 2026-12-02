<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Category;
use App\Models\Change;
use App\Models\KnowledgeItem;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Problem;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ActionService;
use App\Services\NotificationService;
use App\Services\ProblemService;
use App\Services\TicketService;
use App\Support\Audit;
use App\Support\Mentions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Probleemkaart: Algemeen · Bekende fout · Koppelingen · Beheer · Aantekeningen · Extra informatie. */
class ProblemController extends Controller
{
    public function __construct(protected ProblemService $service) {}

    protected function can(Request $request, string $action): void
    {
        abort_unless($request->user()->permits('problems.problems', $action), 403, __('You do not have permission for problems.'));
    }

    public function create(Request $request): Response
    {
        $this->can($request, 'create');
        $first = fn (string $list) => LookupValue::query()->list($list)->active()->value('id');
        $values = array_fill_keys(ProblemService::FIELDS, null) + ['known_error' => false, 'completed' => false, 'closed' => false, 'ke_completed' => false, 'ke_closed' => false, 'action' => '', '_ticket' => null];
        $values = array_replace($values, ['status_id' => $first('problem_statuses'), 'problem_type_id' => $first('problem_types'),
            'time_spent_minutes' => 0, 'costs' => 0, 'budget_minutes' => 0, 'budget_costs' => 0, 'expected_minutes' => 0, 'expected_costs' => 0, 'ke_time_spent_minutes' => 0, 'ke_costs' => 0]);
        $asset = null;

        // Aanmaken → Probleem vanuit een melding: gegevens overnemen, melding wordt bij opslaan gekoppeld
        if (($id = $request->integer('melding')) && ($t = Ticket::with('asset.type')->find($id))
            && $request->user()->permits($t->line === 2 ? 'tickets.second_line' : 'tickets.first_line', 'read')) {
            $values = array_replace($values, [
                '_ticket' => $t->id, 'subject' => $t->subject, 'category_id' => $t->category_id, 'subcategory_id' => $t->subcategory_id,
                'impact_id' => $t->impact_id, 'urgency_id' => $t->urgency_id, 'priority_id' => $t->priority_id,
                'operator_group_id' => $t->operator_group_id, 'asset_id' => $t->asset_id, 'location_id' => $t->location_id,
                'description' => $t->actions()->where('type', 'request')->oldest('id')->value('body'),
            ]);
            $asset = $t->asset;
        }

        return $this->card($request, null, $values, $asset);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $p = $this->service->save(new Problem, $this->validated($request), $request->user());

        return redirect("/problemen/{$p->id}")->with('replaced_tab', $request->header('X-TF-Tab') ?: '/problemen/nieuw');
    }

    public function show(Request $request, Problem $problem): Response
    {
        $this->can($request, 'read');
        $values = $problem->only(ProblemService::FIELDS) + [
            'known_error' => $problem->known_error, 'completed' => (bool) $problem->completed_at, 'closed' => (bool) $problem->closed_at,
            'ke_completed' => (bool) $problem->ke_completed_at, 'ke_closed' => (bool) $problem->ke_closed_at, 'action' => '', '_ticket' => null,
        ];
        foreach (['deadline_at', 'ke_deadline_at'] as $d) {
            $values[$d] = $problem->{$d}?->format('Y-m-d\TH:i');
        }
        foreach (['costs', 'budget_costs', 'expected_costs', 'ke_costs'] as $c) {
            $values[$c] = (float) $problem->{$c};
        }

        return $this->card($request, $problem, $values, $problem->asset()->with('type')->first());
    }

    /** Bladwijzer (ster) aan/uit: bij een wijziging door iemand anders krijg je een notificatie. */
    public function bookmark(Request $request, Problem $problem): RedirectResponse
    {
        $this->can($request, 'read');
        $problem->toggleBookmark($request->user());

        return back();
    }

    public function update(Request $request, Problem $problem): RedirectResponse
    {
        $this->can($request, 'write');
        $this->abortIfArchived($problem);
        $data = $this->validated($request, $problem);
        $this->service->save($problem, $data, $request->user());
        // Volgers (bladwijzer) een notificatie als er iets is gewijzigd of een actie is toegevoegd
        $action = trim(html_entity_decode(strip_tags((string) ($data['action'] ?? ''))));
        if ($problem->wasChanged() || $action !== '') {
            app(NotificationService::class)->bookmarkUpdated($problem->bookmarkedBy()->pluck('users.id')->all(), $request->user(), 'probleem',
                $problem->number.' '.$problem->subject, '/problemen/'.$problem->id, $action !== '' ? fn () => __('New action: :text', ['text' => Str::limit($action, 140)]) : '');
        }

        return back();
    }

    public function archive(Request $request, Problem $problem): RedirectResponse
    {
        $this->can($request, 'archive');
        $problem->archive(Problem::archiveReasonFrom($request));
        $reason = $problem->archiveReasonName();
        $problem->logSystem($reason ? __('Archived (reason: :reason)', ['reason' => $reason]) : __('Archived'));

        return back();
    }

    /** Koppelmagiër: meldingen aan dit probleem koppelen. */
    public function linkTickets(Request $request, Problem $problem): RedirectResponse
    {
        $this->can($request, 'write');
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer', Rule::exists('tickets', 'id')]])['ids'];
        foreach (Ticket::whereIn('id', $ids)->get() as $t) {
            $this->service->linkTicket($problem, $t, $request->user());
        }

        return back();
    }

    public function unlinkTicket(Request $request, Problem $problem, Ticket $ticket): RedirectResponse
    {
        $this->can($request, 'write');
        abort_unless((int) $ticket->problem_id === $problem->id, 404);
        $this->service->unlinkTicket($ticket, $request->user());

        return back();
    }

    public function linkKnowledge(Request $request, Problem $problem): RedirectResponse
    {
        $this->can($request, 'write');
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer', Rule::exists('knowledge_items', 'id')]])['ids'];
        $problem->knowledgeItems()->syncWithoutDetaching($ids);
        foreach (KnowledgeItem::whereIn('id', $ids)->get() as $k) {
            $problem->logSystem(__('Knowledge article :number linked', ['number' => $k->number]), $request->user()->id);
            Audit::linked($problem, $k);
        }

        return back();
    }

    public function unlinkKnowledge(Request $request, Problem $problem, KnowledgeItem $item): RedirectResponse
    {
        $this->can($request, 'write');
        $problem->knowledgeItems()->detach($item->id);
        Audit::linked($problem, $item, unlink: true);

        return back();
    }

    /* ------------------------------------------------------------------ */

    /**
     * Afmeldmagiër na gereedmelden van het probleem/de bekende fout: (een selectie van) de gekoppelde meldingen in één
     * keer gereed- of afmelden, met actietekst en de gereedmelding naar de aanmelders.
     */
    public function closeTickets(Request $request, Problem $problem, TicketService $tickets): JsonResponse
    {
        $this->can($request, 'write');
        $data = $request->validate([
            'ids' => ['nullable', 'array', 'max:2000'], 'ids.*' => ['integer'],
            'status_id' => ['required', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'statuses')],
            'action' => ['nullable', 'string', 'max:50000'],
            'mail' => ['nullable', Rule::in(['events', 'compose', 'none'])],
        ]);
        $meta = (array) (LookupValue::find($data['status_id'])?->meta ?? []);
        abort_unless(($meta['completes'] ?? false) || ($meta['closes'] ?? false), 422, __('Choose a status that resolves or closes the ticket.'));
        $user = $request->user();
        if (($meta['closes'] ?? false) && ! $user->permits('tickets.close', 'write')) {
            abort(403, __('You do not have permission to close tickets.'));
        }

        $query = $problem->tickets();
        if (! empty($data['ids'])) {
            $query->whereKey($data['ids']);
        }
        $all = $query->get();
        $targets = $all->filter(fn (Ticket $t) => $user->permits($t->line === 2 ? 'tickets.second_line' : 'tickets.first_line', 'write'));

        ActionService::$noReview = true;
        ActionService::$muted = in_array($data['mail'] ?? 'events', ['compose', 'none'], true);
        try {
            $result = $tickets->closeTickets($targets, (int) $data['status_id'], $data['action'] ?? null, $user, $all->count());
        } finally {
            ActionService::$noReview = false;
            ActionService::$muted = false;
        }
        if ($result['changed']) {
            $problem->logAction(e(__(':count linked ticket(s) resolved/closed with the Close wizard', ['count' => $result['changed']])), $user->id, 'system');
        }

        return response()->json($result);
    }

    protected function validated(Request $request, ?Problem $p = null): array
    {
        $lookup = fn (string $list) => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', $list)];
        $id = fn (string $table) => ['nullable', 'integer', Rule::exists($table, 'id')];
        $html = ['nullable', 'string', 'max:200000'];
        $minutes = ['nullable', 'integer', 'min:0', 'max:10000000'];
        $money = ['nullable', 'numeric', 'min:0', 'max:9999999999'];

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'problem_type_id' => $lookup('problem_types'), 'status_id' => $lookup('problem_statuses'),
            'category_id' => $id('categories'), 'subcategory_id' => $id('categories'), 'asset_id' => $id('assets'), 'location_id' => $id('locations'),
            'impact_id' => $lookup('impacts'), 'urgency_id' => $lookup('urgencies'), 'priority_id' => $lookup('priorities'), 'duration_id' => $lookup('durations'),
            'manager_id' => $id('users'), 'operator_group_id' => $id('operator_groups'), 'operator_id' => $id('users'),
            'deadline_at' => ['nullable', 'date'], 'closure_code_id' => $lookup('problem_closure_codes'), 'external_number' => ['nullable', 'string', 'max:100'],
            'time_spent_minutes' => $minutes, 'costs' => $money, 'budget_minutes' => $minutes, 'budget_costs' => $money,
            'expected_minutes' => $minutes, 'expected_costs' => $money,
            'description' => $html, 'cause' => $html, 'workaround' => $html, 'solution' => $html, 'notes' => $html, 'time_notes' => $html, 'cost_notes' => $html,
            'completed' => ['boolean'], 'closed' => ['boolean'], 'known_error' => ['boolean'],
            'ke_subject' => ['nullable', 'string', 'max:255'], 'ke_category_id' => $id('categories'), 'ke_subcategory_id' => $id('categories'),
            'ke_cause_id' => $lookup('known_error_causes'), 'ke_impact_id' => $lookup('impacts'), 'ke_manager_id' => $id('users'),
            'ke_duration_id' => $lookup('durations'), 'ke_deadline_at' => ['nullable', 'date'], 'ke_operator_group_id' => $id('operator_groups'),
            'ke_operator_id' => $id('users'), 'ke_status_id' => $lookup('known_error_statuses'), 'ke_solution' => $html,
            'ke_time_spent_minutes' => $minutes, 'ke_costs' => $money, 'ke_completed' => ['boolean'], 'ke_closed' => ['boolean'],
            'action' => $html, '_ticket' => $id('tickets'),
        ], ['subject.required' => __('Enter a brief description.')]);

        foreach (['time_spent_minutes', 'costs', 'budget_minutes', 'budget_costs', 'expected_minutes', 'expected_costs', 'ke_time_spent_minutes', 'ke_costs'] as $n) {
            $data[$n] = $data[$n] ?? 0;
        }
        // Afmelden mag alleen als ook gereed (zoals op de melding)
        if (! empty($data['closed'])) {
            $data['completed'] = true;
        }

        return $data;
    }

    protected function card(Request $request, ?Problem $p, array $values, $asset): Response
    {
        $opt = fn (string $list) => LookupValue::query()->list($list)->active()->get(['id', 'name', 'meta'])
            ->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'meta' => (object) ($v->meta ?? [])])->all();
        $user = $request->user();

        return Inertia::render('problemen/card', [
            'problem' => $p ? [
                'id' => $p->id, 'number' => $p->number, 'archived' => (bool) $p->archived_at, 'archive_reason' => $p->archiveReasonName(),
                'bookmarked' => $p->bookmarkedBy()->whereKey($user->id)->exists(),
                'created' => $p->created_at->format('d-m-Y H:i').($p->creator ? ' ('.$p->creator->name.')' : ''),
                'updated' => $p->updated_at->format('d-m-Y H:i'),
                'known_error_at' => $p->known_error_at?->format('d-m-Y H:i'),
                'timeline' => $tl = $p->timeline(),
                // Nummers in de tijdlijn aanklikbaar (wijzigingen, meldingen, …)
                'links' => (object) Mentions::autoLinks(collect($tl)->pluck('body')),
                'tickets' => $p->tickets()->with(['caller', 'status', 'operator', 'operatorGroup', 'category', 'subcategory', 'ticketType'])->latest('id')->limit(500)->get()
                    ->map(fn (Ticket $t) => [
                        'id' => $t->id, 'number' => $t->number, 'line' => $t->line, 'caller' => $t->callerDisplayName(), 'subject' => $t->subject,
                        'type' => $t->ticketType?->name, 'status' => $t->status?->name, 'operator' => $t->operator?->name, 'group' => $t->operatorGroup?->name,
                        'category' => $t->category?->name, 'subcategory' => $t->subcategory?->name,
                        'completed' => (bool) $t->completed_at, 'closed' => (bool) $t->closed_at, 'deadline' => $t->deadline_at?->format('d-m-Y H:i'),
                    ])->all(),
                'objects' => $p->linkedAssetRows(),
                'contracts' => ContractLinkController::cardData($p, null),
                'activities' => ActivityLinkController::activitiesFor($p),
                'appointments' => Appointment::linkedTo($p),
                'knowledge' => $p->knowledgeItems()->orderBy('number')->get(['knowledge_items.id', 'number', 'title'])->map(fn ($k) => ['id' => $k->id, 'number' => $k->number, 'title' => $k->title])->all(),
                'changes' => $p->changes()->get()->map(fn ($c) => ['id' => $c->id, 'number' => $c->number, 'subject' => $c->subject,
                    'relation' => ($c->pivot->relation === 'caused' ? __('Caused by') : __('Solved by')).' · '.(isset(Change::PHASES[$c->phase]) ? __(Change::PHASES[$c->phase]) : '')])->all(),
            ] : null,
            'values' => $values,
            'asset' => $asset ? ['id' => $asset->id, 'number' => $asset->number, 'type' => $asset->type?->name, 'summary' => $asset->summary] : null,
            'location' => ($lid = $values['location_id'] ?? null) && ($loc = Location::find($lid)) ? ['id' => $loc->id, 'label' => $loc->name] : null,
            'options' => [
                'problem_types' => $opt('problem_types'), 'statuses' => $opt('problem_statuses'), 'impacts' => $opt('impacts'), 'urgencies' => $opt('urgencies'),
                'priorities' => $opt('priorities'), 'durations' => $opt('durations'), 'closure_codes' => $opt('problem_closure_codes'),
                'ke_causes' => $opt('known_error_causes'), 'ke_statuses' => $opt('known_error_statuses'),
                'ticket_statuses' => $opt('statuses'),
                'categories' => Category::query()->whereNull('parent_id')->active()->orderBy('position')->orderBy('name')->with(['children' => fn ($q) => $q->active()])->get()
                    ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'children' => $c->children->map(fn ($x) => ['value' => $x->id, 'label' => $x->name])]),
                'groups' => OperatorGroup::query()->active()->orderBy('name')->with(['operators' => fn ($q) => $q->active()->with('person:id,number')->orderBy('name')])->get()
                    ->map(fn ($g) => ['value' => $g->id, 'label' => $g->name, 'operators' => $g->operators->map(fn ($u) => ['value' => $u->id, 'label' => $u->name, 'code' => $u->person?->number])]),
                // Met personeelsnummer: aanvullen werkt ook op nummer
                'operators' => User::query()->active()->with('person:id,number')->orderBy('name')->get(['id', 'name', 'person_id'])->map(fn ($u) => ['value' => $u->id, 'label' => $u->name, 'code' => $u->person?->number]),
            ],
            'can' => [
                'write' => $user->permits('problems.problems', $p ? 'write' : 'create') && ! $p?->archived_at,
                'archive' => $user->permits('problems.problems', 'archive'),
                'knowledge' => $user->permits('knowledge.items', 'read'),
                'create_change' => $user->permits('changes.changes', 'create'),
                // Aanmaken → Melding (gekoppeld aan dit probleem)
                'create_ticket1' => $user->permits('tickets.first_line', 'create'),
                'create_ticket2' => $user->permits('tickets.second_line', 'create'),
                'mail' => $user->permits('tickets.mail', 'write'),
            ],
        ]);
    }
}
