<?php

namespace App\Http\Controllers;

use App\Models\ActionEvent;
use App\Models\Appointment;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Change;
use App\Models\KnowledgeItem;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\MailAction;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\TicketAction;
use App\Models\User;
use App\Resources\AppointmentResource;
use App\Services\ActionService;
use App\Services\AssetStatus;
use App\Services\NotificationService;
use App\Services\ProblemService;
use App\Services\TaskService;
use App\Services\TicketService;
use App\Support\Attention;
use App\Support\Audit;
use App\Support\AutoCategorize;
use App\Support\BusinessTime;
use App\Support\Html;
use App\Support\Locales;
use App\Support\MailHtml;
use App\Support\Mentions;
use App\Support\Modules;
use App\Support\PersonSettings;
use App\Support\Terminology;
use App\Support\TicketFields;
use App\Support\TicketNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * De meldingkaart: velden links, tijdlijn rechts.
 */
class TicketController extends Controller
{
    public function __construct(protected TicketService $tickets) {}

    protected function linePermission(int $line): string
    {
        return $line === 2 ? 'tickets.second_line' : 'tickets.first_line';
    }

    protected function authorizeLine(Request $request, int $line, string $action): void
    {
        abort_unless($request->user()->permits($this->linePermission($line), $action), 403, __('You do not have permission for these tickets.'));
    }

    /**
     * Aanbevolen (sub)categorie bij het onderwerp van een melding, op de steekwoorden van de categorieën.
     * Klein onder het veld Categorie; klikken vult hem in. Uit als "Automatisch categoriseren" uit staat.
     */
    public function categorySuggestion(Request $request): JsonResponse
    {
        $ts = $this->tickets->settings();
        $text = mb_substr((string) $request->query('tekst', ''), 0, 4000);
        $guess = $ts['auto_categorize'] ? AutoCategorize::guess($text, (bool) $ts['keywords_exact']) : null;

        return response()->json(['suggestion' => $guess]);
    }

    public function create(Request $request): Response
    {
        // Nieuwe deelmelding vanuit een tweedelijns melding: altijd tweedelijns, nummer volgt bij opslaan (hoofdmelding-n)
        $parent = $request->filled('deel') ? Ticket::find($request->integer('deel')) : null;
        $anyLine = $this->tickets->settings()['partials_first_line'];
        abort_if($request->filled('deel') && (! $parent || ($parent->line !== 2 && ! $anyLine) || $parent->parent_ticket_id), 422,
            $anyLine ? __('A sub-ticket cannot have sub-tickets of its own.') : __('You create sub-tickets from a second-line ticket.'));
        $line = $parent || (int) $request->query('lijn', 1) === 2 ? 2 : 1;
        $this->authorizeLine($request, $line, 'create');

        // Nummer direct reserveren. Wordt de kaart niet opgeslagen, dan vervalt het nummer.
        $number = $parent ? null : TicketNumber::next();
        if ($number) {
            $request->session()->push('tickets.reserved_numbers', $number);
        }

        $values = [
            'reserved_number' => $number,
            'line' => $line,
            'caller_id' => $request->integer('aanmelder') ?: null,
            // Standaardwaarden per opzoeklijst ("Stel in als standaard"), anders de eerste
            'entry_type_id' => LookupValue::defaultId('entry_types') ?? LookupValue::query()->list('entry_types')->active()->value('id'),
            'status_id' => LookupValue::defaultId('statuses') ?? LookupValue::query()->list('statuses')->active()->value('id'),
            'ticket_type_id' => LookupValue::defaultId('ticket_types'),
            'impact_id' => LookupValue::defaultId('impacts'),
            'urgency_id' => LookupValue::defaultId('urgencies'),
            'subject' => '', 'request' => '', 'action' => '', 'action_internal' => false, 'action_flagged' => false, 'time_spent' => null,
            'completed' => false, 'closed' => false, 'is_major' => false,
            'major_published' => false, 'major_organisation_ids' => [], 'link_ticket_id' => null, 'supplier_id' => null, 'location_id' => null,
        ];
        // Standaardwaarden van de lijn (Meldingenbeheer → Eerstelijns/Tweedelijns meldingen) gaan voor de standaard van de lijst
        $values = array_merge($values, TicketFields::defaults($line));

        // Melding kopiëren (Aanmaken → Melding): gekozen onderdelen van een bestaande melding meenemen
        if ($source = Ticket::find($request->integer('kopie'))) {
            $this->authorizeLine($request, $source->line, 'read');
            $values = array_merge($values, $this->copyValues($source, explode(',', (string) $request->query('mee', 'aanmelder'))));
        }

        // Deelmelding: aanmelder, object, categorie en planning van de hoofdmelding; de groep kies je zelf
        if ($parent) {
            $this->authorizeLine($request, $parent->line, 'read');
            // Onderdelen zoals gekozen in Aanmaken → Melding (standaard aanmelder + overige gegevens); groep en planning kies je zelf
            $parts = $request->filled('mee') ? explode(',', (string) $request->query('mee')) : ['aanmelder', 'overig'];
            $values = array_merge($values, $this->copyValues($parent, $parts), [
                'line' => 2, 'parent_ticket_id' => $parent->id, 'parent_number' => $parent->number, 'operator_group_id' => null, 'operator_id' => null,
                'duration_id' => null, 'deadline_at' => null,
            ]);
            if (! in_array('overig', $parts, true)) {
                $values['subject'] = '';
            }
        }

        // Nieuwe melding vanuit een major (tabblad Meldingen / widget): gegevens van de major, direct gekoppeld
        if ($source?->is_major && $request->boolean('koppel')) {
            $values['major_ticket_id'] = $source->id;
        }

        // Nieuwe major melding (Aanmaken → Major melding): de bronmelding wordt bij opslaan gekoppeld
        if ($request->boolean('major') && $this->tickets->settings()['major_incidents']) {
            $values['is_major'] = true;
            $values['major_published'] = $request->boolean('publiceren');
            $values['major_organisation_ids'] = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('organisaties', '')))));
            $values['link_ticket_id'] = $source && ! $source->is_major ? $source->id : null;
        }

        // Probleem → Aanmaken → Melding: gegevens van het probleem overnemen; bij opslaan direct gekoppeld
        $pendingProblem = null;
        if (($pid = $request->integer('probleem')) && Modules::enabled('problems') && $request->user()->permits('problems.problems', 'read')
            && ($p = Problem::with('status')->find($pid)) && ! $p->archived_at) {
            $values = array_merge($values, array_filter([
                'subject' => $p->subject, 'category_id' => $p->category_id, 'subcategory_id' => $p->subcategory_id,
                'asset_id' => $p->asset_id, 'location_id' => $p->location_id, 'impact_id' => $p->impact_id,
                // Melding bij een probleem is een storing
                'ticket_type_id' => LookupValue::query()->list('ticket_types')->active()->whereRaw('lower(name) = ?', ['storing'])->value('id'),
                // Standaardgroep van deze lijn: die van de (sub)categorie, anders de eerste groep met deze lijn als taak
                'operator_group_id' => $this->tickets->defaultGroupFor($p->category_id, $p->subcategory_id, $line)
                    ?: OperatorGroup::query()->active()->orderBy('name')->get()->first(fn ($g) => $g->hasTask($line === 2 ? 'second_line' : 'first_line'))?->id,
            ], fn ($v) => $v !== null && $v !== ''), ['_problem' => $p->id]);
            $pendingProblem = self::problemInfo($p);
        }
        // Taak → Aanmaken → Melding: gegevens van de taak overnemen; bij opslaan aan de taak gekoppeld
        if (($tid = $request->integer('taak')) && Modules::enabled('tasks') && $request->user()->permits('tasks.tasks', 'read')
            && ($task = Task::query()->find($tid)) && ! $task->archived_at) {
            $values = array_merge($values, array_filter([
                'subject' => $task->subject, 'category_id' => $task->category_id, 'subcategory_id' => $task->subcategory_id,
                'asset_id' => Modules::enabled('assets') ? $task->linkedAssets()->orderBy('assets.number')->value('assets.id') : null,
            ], fn ($v) => $v !== null && $v !== ''), ['_task' => $task->id]);
        }

        return Inertia::render('tickets/card', $this->cardProps($request, null, $values) + ['pendingProblem' => $pendingProblem]);
    }

    /** Probleem zoals de melding het toont (blok bovenaan, met workaround bij een bekende fout). */
    protected static function problemInfo(Problem $p): array
    {
        return [
            'id' => $p->id, 'number' => $p->number, 'subject' => $p->subject, 'status' => $p->status?->name,
            'known_error' => $p->known_error, 'workaround' => $p->known_error ? $p->workaround : null,
            'closed' => (bool) $p->completed_at,
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $line = (int) $request->input('line', 1) === 2 ? 2 : 1;
        $this->authorizeLine($request, $line, 'create');

        $data = $this->validated($request, null);
        // Nieuwe major koppelt de bronmelding: daarvoor schrijfrechten op die melding nodig
        if (! empty($data['link_ticket_id'])) {
            $source = Ticket::findOrFail($data['link_ticket_id']);
            $this->authorizeLine($request, $source->line, 'write');
        }
        // Alleen een nummer gebruiken dat in deze sessie gereserveerd is
        $reserved = $request->session()->get('tickets.reserved_numbers', []);
        if (($n = $request->input('reserved_number')) && in_array($n, $reserved, true)) {
            $data['number'] = $n;
            $request->session()->put('tickets.reserved_numbers', array_values(array_diff($reserved, [$n])));
        }
        // Koppelingen die al bij de nieuwe melding gekozen zijn (tabblad Koppelingen vóór het eerste opslaan)
        $pending = $request->validate([
            'pending_links' => ['nullable', 'array'],
            'pending_links.personen' => ['nullable', 'array', 'max:200'], 'pending_links.personen.*' => ['integer'],
            'pending_links.middelen' => ['nullable', 'array', 'max:200'], 'pending_links.middelen.*' => ['integer'],
            'pending_links.kennisitems' => ['nullable', 'array', 'max:200'], 'pending_links.kennisitems.*' => ['integer'],
        ])['pending_links'] ?? [];
        $ticket = $this->tickets->save(new Ticket, $data, $request->user());
        // Aangemaakt vanuit een probleem: direct koppelen
        if (! empty($data['_problem']) && Modules::enabled('problems') && $request->user()->permits('problems.problems', 'read')) {
            app(ProblemService::class)->linkTicket(Problem::findOrFail($data['_problem']), $ticket, $request->user());
        }
        // Aangemaakt vanuit een taak: direct koppelen
        if (! empty($data['_task']) && Modules::enabled('tasks') && $request->user()->permits('tasks.tasks', 'read')) {
            app(TaskService::class)->link(Task::findOrFail($data['_task']), 'meldingen', [$ticket->id], $request->user());
        }
        foreach (['personen', 'middelen', 'kennisitems'] as $kind) {
            if (! empty($pending[$kind])) {
                $this->applyLinks($ticket, $kind, array_map('intval', $pending[$kind]), $request->user());
            }
        }
        // Geplakte of gesleepte bestanden van vóór het eerste opslaan aan de melding koppelen
        $staged = $request->validate(['staged_attachments' => ['nullable', 'array', 'max:50'], 'staged_attachments.*' => ['string', 'max:40']])['staged_attachments'] ?? [];
        AttachmentController::adoptStaged($ticket, $request->user(), $staged, ! $request->boolean('action_internal'));

        return redirect('/meldingen/'.$ticket->id)->with('replaced_tab', '/meldingen/nieuw');
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $this->authorizeLine($request, $ticket->line, 'read');

        return Inertia::render('tickets/card', $this->cardProps($request, $ticket, $this->values($ticket)));
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeLine($request, $ticket->line, 'write');
        $this->abortIfArchived($ticket);
        $data = $this->validated($request, $ticket);
        // Samenvoegen op veldniveau: alleen wat deze behandelaar echt wijzigde toepassen,
        // zodat gelijktijdige wijzigingen van een ander op andere velden blijven staan.
        if ($request->hasHeader('X-TF-Changed')) {
            $changed = array_filter(explode(',', (string) $request->header('X-TF-Changed')));
            $data = Arr::only($data, [...$changed, 'action', 'action_internal', 'action_flagged', 'time_spent', 'time_reason', 'time_reason_id', 'escalation_reason']);
        }
        // Bestede tijd verplicht bij (de-)escaleren, gereedmelden of statuswijziging (Instellingen → Meldingenbeheer → Bestede tijd)
        $ts = $this->tickets->settings();
        if ($ts['time_registration'] && $ts['time_required'] && empty($data['time_spent']) && $this->asksTime($ticket, $data, $ts)) {
            throw ValidationException::withMessages(['time_spent' => __('Enter the time spent.')]);
        }
        $this->tickets->save($ticket, $data, $request->user());

        return back();
    }

    /** Valt deze opslag onder een moment waarop naar de bestede tijd gevraagd wordt? */
    protected function asksTime(Ticket $ticket, array $data, array $ts): bool
    {
        $escalate = array_key_exists('line', $data) && (int) $data['line'] !== (int) $ticket->line;
        $complete = ! empty($data['completed']) && ! $ticket->completed_at;
        $status = array_key_exists('status_id', $data) && (int) ($data['status_id'] ?? 0) !== (int) ($ticket->status_id ?? 0);

        return ($ts['time_ask_escalate'] && $escalate) || ($ts['time_ask_complete'] && $complete) || ($ts['time_ask_status'] && $status);
    }

    public function archive(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeLine($request, $ticket->line, 'archive');
        $ticket->isArchived() ? $ticket->restore() : $ticket->archive(Ticket::archiveReasonFrom($request));
        $reason = $ticket->archiveReasonName();
        $ticket->history()->create(['user_id' => $request->user()->id, 'field' => 'Archief', 'old' => null, 'new' => $ticket->isArchived() ? ($reason ? __('Archived (:reason)', ['reason' => $reason]) : __('Archived')) : __('Unarchived')]);

        return back();
    }

    public function destroy(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeLine($request, $ticket->line, 'delete');
        $ticket->delete();

        return redirect($ticket->line === 2 ? '/meldingen/tweedelijns' : '/meldingen/eerstelijns')
            ->with('replaced_tab', '/meldingen/'.$ticket->id);
    }

    public function bookmark(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeLine($request, $ticket->line, 'read');
        $ticket->bookmarkedBy()->toggle([$request->user()->id]);

        return back();
    }

    /** Aanmeldergegevens + recente meldingen (voor automatisch invullen bij een nieuwe melding). */
    public function caller(Request $request, Person $person): JsonResponse
    {
        $u = $request->user();
        // Ook voor de aanvrager op wijzigingen en problemen (zelfde aanmelderblok)
        abort_unless($u->permits('tickets.first_line', 'read') || $u->permits('tickets.second_line', 'read') || $u->permits('changes.changes', 'read'), 403);
        $person->load('organisation', 'location');

        return response()->json([
            'id' => $person->id,
            'name' => $person->display_name,
            // Attentie van de persoon en/of zijn organisatie (opvallend tonen bij de aanmelder)
            'attention' => Attention::of($person),
            'number' => $person->number,
            'email' => $person->email,
            'phone' => $person->phone ?: $person->mobile,
            'organisation' => $person->organisation?->name,
            'organisation_id' => $person->organisation_id,
            'location' => $person->location?->name,
            'location_id' => $person->location_id,
            'department' => $person->department,
            'job_title' => $person->job_title,
            'mobile' => $person->mobile,
            'cost_centre' => $person->cost_centre,
            'recent' => Ticket::query()->where('caller_id', $person->id)->latest()->limit(5)->get()->map(fn ($t) => [
                'id' => $t->id, 'number' => $t->number, 'subject' => $t->subject, 'open' => ! $t->completed_at, 'created_at' => $t->created_at->format('d-m-Y'),
            ]),
        ]);
    }

    /** Vermelding markeren (geel), bewerken of de tekst van het verzoek aanpassen. */
    /** Wie kun je taggen met @: behandelaars (krijgen een notificatie) en personen (alleen markering). */
    public function mentionables(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        $user = $request->user();
        $out = [];

        // Ook op personeels-/klantnummer zoeken: "@0000001" → "@Jansen, Eva"
        $operators = User::query()->active()->with('person:id,first_name,name_prefix,last_name,number')
            ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('name', 'ilike', "%{$q}%")
                ->orWhereHas('person', fn ($p) => $p->where('number', 'ilike', "{$q}%")->orWhere('last_name', 'ilike', "%{$q}%"))))
            ->orderBy('name')->limit(6)->get(['id', 'name', 'person_id']);
        foreach ($operators as $o) {
            $out[] = ['id' => 'u:'.$o->id, 'label' => $o->person?->display_name ?? $o->name, 'sub' => trim(__('Operator').' '.($o->person?->number ? '· '.$o->person->number : '')), 'kind' => 'operator'];
        }

        if ($user->permits('relations.persons', 'read') && $q !== '') {
            $persons = Person::query()->active()
                ->where(fn ($w) => $w->where('last_name', 'ilike', "%{$q}%")->orWhere('first_name', 'ilike', "%{$q}%")->orWhere('number', 'ilike', "{$q}%"))
                ->whereDoesntHave('operator')->with('organisation:id,name')->orderBy('last_name')->limit(6)->get();
            foreach ($persons as $p) {
                $out[] = ['id' => 'p:'.$p->id, 'label' => $p->display_name, 'sub' => trim(($p->number ? $p->number.' · ' : '').($p->organisation?->name ?? __('Person'))), 'kind' => 'person'];
            }
        }

        return response()->json($out);
    }

    public function updateAction(Request $request, Ticket $ticket, TicketAction $action): RedirectResponse
    {
        abort_unless($action->ticket_id === $ticket->id, 404);
        $this->authorizeLine($request, $ticket->line, 'write');
        $data = $request->validate(['flagged' => ['sometimes', 'boolean'], 'body' => ['sometimes', 'string', 'max:50000'], 'visible' => ['sometimes', 'boolean']]);
        $user = $request->user();

        if (array_key_exists('body', $data) || array_key_exists('visible', $data)) {
            // Alleen eigen vermeldingen (of applicatiebeheerder); systeemregels nooit
            abort_if($action->type === 'system', 403);
            abort_unless($user->isSaasAdmin() || $action->author_id === $user->id, 403, __('You can only edit your own entries.'));
            if (array_key_exists('body', $data)) {
                abort_if(Html::isEmpty($data['body']), 422, __('The entry cannot be empty.'));
                // Nieuw getagde behandelaars (niet wie er al in stond) krijgen een notificatie
                $added = array_diff(Mentions::operatorIds(Html::clean($data['body'])), Mentions::operatorIds($action->body));
                if ($added) {
                    app(NotificationService::class)->mentioned($ticket, $user, array_values($added), $data['body']);
                }
                $ticket->history()->create(['user_id' => $user->id, 'field' => $action->type === 'request' ? 'verzoek' : 'actie', 'old' => strip_tags($action->body), 'new' => strip_tags(Html::clean($data['body']))]);
                $action->body = Html::clean($data['body']);
            }
            if (array_key_exists('visible', $data) && $action->type === 'action') {
                if ((bool) $action->visible_to_caller !== (bool) $data['visible']) {
                    $ticket->history()->create(['user_id' => $user->id, 'field' => 'actie zichtbaar voor aanmelder', 'old' => $action->visible_to_caller ? __('Yes') : __('No'), 'new' => $data['visible'] ? __('Yes') : __('No')]);
                }
                $action->visible_to_caller = $data['visible'];
            }
            $action->edited_at = now();
            $action->edited_by = $user->id;
        }
        if (array_key_exists('flagged', $data)) {
            $action->flagged = $data['flagged'];
        }
        $action->save();

        return back();
    }

    public function deleteAction(Request $request, Ticket $ticket, TicketAction $action): RedirectResponse
    {
        abort_unless($action->ticket_id === $ticket->id, 404);
        $this->authorizeLine($request, $ticket->line, 'write');
        $user = $request->user();
        abort_if($action->type !== 'action', 403, __('Only actions can be deleted.'));
        abort_unless($user->isSaasAdmin() || $action->author_id === $user->id, 403, __('You can only delete your own actions.'));

        $ticket->history()->create(['user_id' => $user->id, 'field' => 'actie verwijderd', 'old' => strip_tags($action->body), 'new' => null]);
        $ticket->decrement('time_spent_minutes', min($ticket->time_spent_minutes, $action->time_spent_minutes));
        $action->delete();

        return back();
    }

    /**
     * Aanvullen terwijl je typt: personen waarvan nummer/naam begint met de invoer,
     * of organisaties waarvan de naam begint met de invoer. Eerste resultaat = aanvulling.
     */
    public function complete(Request $request): JsonResponse
    {
        abort_unless($request->user()->permits('tickets.first_line', 'read') || $request->user()->permits('tickets.second_line', 'read'), 403);
        $field = $request->query('veld');
        $prefix = (string) $request->query('begin', '');
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($prefix)).'%';
        // Lijst: één meer dan er getoond wordt, zodat de keuzelijst weet dat er meer is ("typ om te filteren")
        $limit = $request->boolean('lijst') ? 51 : 1;

        if ($field === 'object') {
            abort_unless($request->user()->permitsAnyAsset('read'), 403);

            // Objectfilter (Instellingen → Meldingenbeheer → Algemeen): alleen middelen van de aanmelder of zijn organisatie.
            // Heeft de aanmelder geen objecten, dan alles; met alle=1 ("Andere objecten tonen") ook alles.
            $filter = $this->tickets->settings()['object_filter'] ?? 'none';
            $caller = $filter !== 'none' ? Person::find($request->integer('aanmelder')) : null;
            $ofCaller = fn ($q) => $q->whereHas('assignments', fn ($a) => $a->where(fn ($w) => $filter === 'organisation' && $caller->organisation_id
                ? $w->where(fn ($x) => $x->where('assignable_type', Person::class)->whereIn('assignable_id', Person::where('organisation_id', $caller->organisation_id)->select('id')))
                    ->orWhere(fn ($x) => $x->where('assignable_type', Organisation::class)->where('assignable_id', $caller->organisation_id))
                    ->orWhere(fn ($x) => $x->where('assignable_type', Location::class)->whereIn('assignable_id', Location::where('organisation_id', $caller->organisation_id)->select('id')))
                : $w->where(fn ($x) => $x->where('assignable_type', Person::class)->where('assignable_id', $caller->id))
                    ->when($caller->location_id, fn ($y) => $y->orWhere(fn ($x) => $x->where('assignable_type', Location::class)->where('assignable_id', $caller->location_id)))));
            if ($caller && ! Asset::query()->whereNull('archived_at')->where($ofCaller)->exists()) {
                $caller = null;
            }
            // Keuzelijst: X-Objectfilter "aan" = gefilterd (regel "Andere objecten tonen"), "uit" = alles op verzoek
            $state = $caller ? ($request->boolean('alle') ? 'uit' : 'aan') : null;
            if ($request->boolean('alle')) {
                $caller = null;
            }

            // Objecten zonder assetkaart (Opzoeklijst) eerst; id negatief zodat de keuzelijst ze van assets onderscheidt
            $free = collect(! $request->boolean('vrij') ? [] : LookupValue::query()->where('list', 'objects_without_asset')->whereNull('archived_at')
                ->when($prefix !== '', fn ($q) => $q->whereRaw('lower(name) like ?', [$like]))
                ->orderBy('name')->limit($limit)->get(['id', 'name'])
                ->map(fn ($v) => ['id' => -$v->id, 'text' => $v->name, 'sub' => __('Without asset card')])->all());

            return response()->json($free->concat(Asset::query()->whereNull('archived_at')->with('type:id,name')
                ->when($caller, $ofCaller)
                ->when($prefix !== '', fn ($q) => $q->whereRaw('lower(number) like ?', [$like])
                    // Exacte naam eerst, dan de kortste ("TicketF" → TicketFox vóór ticketfox.cloud)
                    ->orderByRaw('lower(number) = ? desc', [mb_strtolower($prefix)])->orderByRaw('length(number)'))
                ->orderBy('number')->limit($limit)->get()
                ->map(fn ($a) => ['id' => $a->id, 'text' => $a->number, 'sub' => collect([$a->type?->name, $a->summary])->filter()->implode(' · ')]))->take($limit)->values())->withHeaders($state ? ['X-Objectfilter' => $state] : []);
        }

        if ($field === 'organisatie') {
            return response()->json(Organisation::query()->active()
                ->when($prefix !== '', fn ($q) => $q->whereRaw('lower(name) like ?', [$like]))
                ->orderBy('name')->limit($limit)->get(['id', 'name'])
                ->map(fn ($o) => ['id' => $o->id, 'text' => $o->name, 'sub' => null]));
        }

        $query = Person::query()->active()->where('is_requester', true)->with('organisation');
        match ($field) {
            'nummer' => $query->whereNotNull('number')->when($prefix !== '', fn ($q) => $q->whereRaw('lower(number) like ?', [$like]))->orderBy('number'),
            default => $query->when($prefix !== '', fn ($q) => $q->whereRaw(
                "lower(concat(coalesce(last_name, ''), ', ', coalesce(first_name, ''))) like ?", [$like]
            ))->orderBy('last_name')->orderBy('first_name'),
        };
        if ($orgId = $request->integer('organisatie_id')) {
            $query->where('organisation_id', $orgId);
        }

        return response()->json($query->limit($limit)->get()->map(fn (Person $p) => [
            'id' => $p->id,
            'text' => $field === 'nummer' ? $p->number : $p->display_name,
            'sub' => collect([$field === 'nummer' ? $p->display_name : $p->number, $p->organisation?->name])->filter()->implode(' · '),
        ]));
    }

    /* ------------------------------------------------------------------ */

    /** Koppelingen → Personen / Middelen: koppelen of ontkoppelen (Koppelmagiër). */
    public function links(Request $request, Ticket $ticket, string $kind): RedirectResponse
    {
        $this->authorizeLine($request, $ticket->line, 'write');
        $data = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer'], 'unlink' => ['boolean']]);
        $count = $this->applyLinks($ticket, $kind, $data['ids'], $request->user(), $request->boolean('unlink'));

        return back();
    }

    /** Personen, middelen of kennisitems (ont)koppelen, met geschiedenis en audit. Ook voor koppelingen van een nieuwe melding. */
    protected function applyLinks(Ticket $ticket, string $kind, array $ids, User $user, bool $unlink = false): int
    {
        $data = ['ids' => $ids];

        if ($kind === 'personen') {
            abort_unless($user->permits('relations.persons', 'read'), 403);
            $models = Person::query()->whereKey($data['ids'])->get();
            $unlink ? $ticket->persons()->detach($models->modelKeys()) : $ticket->persons()->syncWithoutDetaching($models->modelKeys());
            $models->each(fn ($m) => Audit::linked($ticket, $m, $unlink));
            $label = fn ($m) => $m->display_name;
        } elseif ($kind === 'kennisitems') {
            abort_unless($user->permits('knowledge.items', 'read'), 403);
            $models = KnowledgeItem::query()->whereKey($data['ids'])->get();
            $unlink ? $ticket->knowledgeItems()->detach($models->modelKeys()) : $ticket->knowledgeItems()->syncWithoutDetaching($models->modelKeys());
            $models->each(fn ($m) => Audit::linked($ticket, $m, $unlink));
            $label = fn ($m) => $m->number;
        } else {
            abort_unless($user->permitsAnyAsset('read'), 403);
            $models = Asset::query()->whereKey($data['ids'])->get();
            $unlink ? $ticket->assets()->detach($models->modelKeys()) : $ticket->assets()->syncWithoutDetaching($models->modelKeys());
            $models->each(fn ($m) => Audit::linked($ticket, $m, $unlink));
            foreach ($models as $asset) {
                $asset->history()->create(['user_id' => $user->id, 'event' => 'ticket', 'new' => $unlink ? __('Unlinked from ticket :number :subject', ['number' => $ticket->number, 'subject' => $ticket->subject]) : __('Linked to ticket :number :subject', ['number' => $ticket->number, 'subject' => $ticket->subject])]);
            }
            AssetStatus::refresh($models, $user->id);
            $label = fn ($m) => $m->number;
        }
        if ($models->isNotEmpty()) {
            $names = $models->map($label)->join(', ');
            $ticket->history()->create(['user_id' => $user->id, 'field' => 'koppeling', 'old' => $unlink ? $names : null, 'new' => $unlink ? null : $names]);
            $ticket->forceFill(['updated_by' => $user->id])->touch();
        }

        return $models->count();
    }

    /** Melding koppelen aan een (bestaand) probleem. */
    public function linkProblem(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeLine($request, $ticket->line, 'write');
        abort_unless($request->user()->permits('problems.problems', 'read'), 403);
        $data = $request->validate(['problem_id' => ['required', 'integer', Rule::exists('problems', 'id')]]);
        app(ProblemService::class)->linkTicket(Problem::findOrFail($data['problem_id']), $ticket, $request->user());

        return back();
    }

    public function unlinkProblem(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeLine($request, $ticket->line, 'write');
        app(ProblemService::class)->unlinkTicket($ticket, $request->user());

        return back();
    }

    /** Mail naar aanmelder (Ctrl+M): concept op basis van een handmatige e-mailactie, ingevuld voor deze melding. */
    /**
     * Niet-geregistreerde aanmelder registreren: bestaande persoon met hetzelfde e-mailadres koppelen, anders een nieuwe
     * persoon maken van naam, e-mail en telefoon. De persoonskaart gaat open om aan te vullen.
     */
    public function registerCaller(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeLine($request, $ticket->line, 'write');
        abort_unless($request->user()->permits('relations.persons', 'create'), 403, __('You do not have permission to create persons.'));
        if ($ticket->caller_id || (blank($ticket->caller_name) && blank($ticket->caller_email))) {
            return back()->with('error', __('This ticket has no unregistered requester.'));
        }
        $email = mb_strtolower(trim((string) $ticket->caller_email));
        $person = $email !== '' ? Person::query()->active()->whereRaw('lower(email) = ?', [$email])->first() : null;
        if (! $person) {
            $name = trim((string) $ticket->caller_name);
            // Is de "naam" het mailadres, dan het deel vóór de @ als achternaam (aan te vullen op de kaart)
            if ($name === '' || str_contains($name, '@')) {
                $name = Str::before($name !== '' ? $name : $email, '@');
            }
            // "Jansen, Eva" of "Eva Jansen"
            [$first, $last] = str_contains($name, ',')
                ? array_map('trim', array_reverse(explode(',', $name, 2)))
                : (str_contains($name, ' ') ? [Str::beforeLast($name, ' '), Str::afterLast($name, ' ')] : ['', $name]);
            $person = Person::create(array_merge(PersonSettings::newPersonDefaults(), [
                'first_name' => $first ?: null, 'last_name' => $last, 'email' => $email ?: null, 'phone' => $ticket->caller_phone ?: null,
            ]));
        }
        // Alleen aanmelder en naam: e-mail/telefoon meegeven zou ze op de persoonskaart overschrijven (de service ruimt ze op)
        $this->tickets->save($ticket, ['caller_id' => $person->id, 'caller_name' => null], $request->user());
        $ticket->forceFill(['caller_email' => null, 'caller_phone' => null])->saveQuietly();
        session()->push('open_tabs', "/personen/{$person->id}");

        return back()->with('success', $person->wasRecentlyCreated ? __('Requester registered as a new person.') : __('Requester linked to the existing person with this email address.'));
    }

    public function mailDraft(Request $request, Ticket $ticket, ActionService $svc): JsonResponse
    {
        abort_if((bool) $ticket->archived_at, 422, __('This ticket is archived: no more email can be sent about it. Unarchive it first.'));
        $this->authorizeLine($request, $ticket->line, 'read');
        abort_unless($request->user()->permits('tickets.mail', 'write'), 403);
        $templates = MailAction::query()->whereNull('archived_at')->where('manual', true)->where('active', true)->orderBy('name')->get()
            ->filter(fn ($a) => in_array($ticket->line, array_map('intval', $a->lines ?? [1, 2]), true))->values();
        // Een gebeurtenismail (bv. gereedmelding, "e-mail eerst tonen") mag ook een niet-handmatige actie zijn
        $asked = $request->integer('actie') ? MailAction::query()->whereNull('archived_at')->where('active', true)->find($request->integer('actie')) : null;
        if ($asked && ! $templates->contains('id', $asked->id)) {
            $templates->prepend($asked);
        }
        // Mail naar behandelaar (puntjes naast Behandelaar): het sjabloon daarvoor, aan die behandelaar
        $toUser = $request->integer('behandelaar') ? User::query()->active()->find($request->integer('behandelaar')) : null;
        if ($toUser && ! $asked) {
            $asked = $templates->first(fn ($a) => str_contains((string) $a->to, '[E-mail_behandelaar]'));
        }
        $chosen = $asked ?? $templates->first();
        $values = $svc->values($ticket);
        // Ruw (gekoppelde meldingen van een major): plaatshouders blijven staan en worden per melding ingevuld
        $raw = $request->boolean('ruw');

        return response()->json([
            'templates' => $templates->map(fn ($a) => ['id' => $a->id, 'name' => $a->name]),
            'template_id' => $chosen?->id,
            'to' => $toUser ? (string) $toUser->email : ($raw ? '[E-mail_aanmelder]' : ($chosen ? $svc->render($chosen->to, $ticket, false, $values) : (string) $values['E-mail_aanmelder'])),
            'cc' => $raw ? '' : ($chosen?->cc ? $svc->render($chosen->cc, $ticket, false, $values) : ''),
            'subject' => $chosen ? ($raw ? $chosen->subject : $svc->render($chosen->subject, $ticket, false, $values)) : __('Your ticket :number: :subject', ['number' => $ticket->number, 'subject' => $ticket->subject], Locales::forPerson($ticket->caller)),
            'format' => $chosen?->format ?? 'editor',
            'body' => $chosen ? ($raw ? $chosen->body : $svc->body($chosen->format, $chosen->body, $ticket, $values)) : '',
            'attachments' => $ticket->attachments()->whereNull('url')->latest('id')->get(['id', 'name', 'size'])->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'size' => $a->size]),
        ]);
    }

    /**
     * Mail opstellen in een eigen tabblad ("E-mail versturen voor …"): sjabloon, adressen, bericht,
     * bijlagen; Verzenden of Weggooien. Met `gekoppeld` = één gereedmelding voor de aanmelders van gekoppelde meldingen.
     */
    public function mailCompose(Request $request, Ticket $ticket, ActionService $svc): Response
    {
        abort_if((bool) $ticket->archived_at, 422, __('This ticket is archived: no more email can be sent about it. Unarchive it first.'));
        $linkedIds = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('gekoppeld', '')))));
        if ($linkedIds && ! $request->has('actie')) {
            // Standaard de actie van de gebeurtenis "gereedgemeld" (of de eerste handmatige)
            $done = ActionEvent::query()->whereNull('archived_at')->get()
                ->first(fn ($e) => collect($e->conditions ?? [])->contains(fn ($c) => ($c['field'] ?? null) === 'completed'))?->actions()->first();
            if ($done) {
                $request->query->set('actie', $done->id);
            }
        }
        if ($linkedIds) {
            $request->query->set('ruw', 1);
        }
        $draft = $this->mailDraft($request, $ticket, $svc)->getData(true);
        $settings = (array) Setting::get('mail.settings', []);
        // Gereedmelding vanuit een probleem/bekende fout: de meldingen van dat probleem, deze melding is alleen de basis
        $problem = $request->filled('probleem') ? Problem::query()->whereKey($request->integer('probleem'))->first() : null;
        abort_if($problem && (int) $ticket->problem_id !== $problem->id, 404);
        $source = $problem ? $problem->tickets() : $ticket->linkedTickets();
        $linked = $linkedIds ? $source->whereKey($linkedIds)->with('caller')->get()->map(fn (Ticket $t) => [
            'id' => $t->id, 'number' => $t->number, 'caller' => $t->callerDisplayName(), 'email' => $t->caller?->email ?? $t->caller_email,
        ])->values() : [];

        return Inertia::render('tickets/mail', [
            'ticket' => ['id' => $ticket->id, 'number' => $ticket->number, 'subject' => $ticket->subject],
            'draft' => $draft,
            'from' => ($settings['from_address'] ?? null) ?: config('mail.from.address'),
            // Huisstijlopmaak om het bericht heen (bewerken zoals de klant de mail ziet)
            'layout' => $svc->layout('<!--TF-CONTENT-->', $ticket),
            'linked' => $linked,
            'problem' => $problem ? ['id' => $problem->id, 'number' => $problem->number] : null,
            'reason' => (string) $request->query('reden', ''),
        ]);
    }

    /** Mail versturen vanuit de melding; komt onder Bijlagen → E-mailberichten en als regel in de tijdlijn. */
    public function sendMail(Request $request, Ticket $ticket, ActionService $svc): JsonResponse
    {
        abort_if((bool) $ticket->archived_at, 422, __('This ticket is archived: no more email can be sent about it. Unarchive it first.'));
        $this->authorizeLine($request, $ticket->line, 'write');
        abort_unless($request->user()->permits('tickets.mail', 'write'), 403);
        $data = $request->validate([
            'to' => ['required', 'string', 'max:1000'], 'cc' => ['nullable', 'string', 'max:1000'],
            'subject' => ['required', 'string', 'max:250'], 'body' => ['required', 'string', 'max:'.MailHtml::MAX],
            'format' => ['nullable', Rule::in(['editor', 'html'])],
            'template_id' => ['nullable', 'integer', Rule::exists('mail_actions', 'id')],
            'attachment_ids' => ['nullable', 'array', 'max:20'], 'attachment_ids.*' => ['integer'],
            'reason' => ['nullable', 'string', 'max:150'],
        ], ['to.required' => __('Enter a recipient.'), 'body.required' => __('The message is empty.')]);
        $valid = collect(preg_split('/[,;\s]+/', $data['to']))->filter()->every(fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL));
        if (! $valid) {
            return response()->json(['ok' => false, 'title' => __('Invalid email address'), 'message' => __('Check the address in To and send again.')], 422);
        }

        $data['attachments'] = $ticket->attachments()->whereKey($data['attachment_ids'] ?? [])->whereNull('url')->get()->all();
        $mail = $svc->send($ticket, $data + ['from' => null], $request->user(), MailAction::find($data['template_id'] ?? null), $data['reason'] ?? null);
        $ticket->forceFill(['updated_by' => $request->user()->id])->touch();

        // Uitkomst gaat terug naar het mailtabblad (dat toont zelf het venster), niet nog eens via de sessie
        $request->session()->forget('notice');
        if ($mail->status === 'sent') {
            return response()->json(['ok' => true]);
        }

        return response()->json(['ok' => false, 'title' => __('Email not sent'), 'message' => $mail->status === 'blocked'
            ? __('The email to :to was blocked by the email restrictions of this environment.', ['to' => $mail->to])."\n\n".__('Check Settings → Email settings to see which addresses or domains are allowed.')
            : ActionService::failureHelp((string) $mail->error, (string) $mail->to)], 422);
    }

    /** Rijen voor het tabblad "Meldingen" van een major melding. */
    protected function staleDays(Ticket $ticket): ?int
    {
        $watch = (int) ($this->tickets->settings()['watch_days'] ?? 0);
        if ($watch <= 0 || $ticket->line !== 2 || $ticket->completed_at || $ticket->on_hold) {
            return null;
        }
        $last = $ticket->actions()->whereIn('type', ['action', 'request'])->max('created_at') ?? $ticket->created_at;
        $days = (int) Carbon::parse($last)->diffInDays(now());

        return $days >= $watch ? $days : null;
    }

    protected function partialRows(Ticket $ticket): array
    {
        return $ticket->partials()->with(['caller', 'status', 'operator', 'operatorGroup', 'category', 'subcategory', 'impact'])
            ->orderBy('id')->get()->map(fn (Ticket $t) => [
                'id' => $t->id, 'number' => $t->number, 'subject' => $t->subject, 'caller' => $t->callerDisplayName(),
                'status' => $t->status?->name, 'operator' => $t->operator?->name, 'group' => $t->operatorGroup?->name,
                'completed' => (bool) $t->completed_at, 'deadline' => $t->deadline_at?->format('d-m-Y H:i'),
                'overdue' => $t->isOverdue(), 'category' => $t->category?->name, 'impact' => $t->impact?->name,
            ])->all();
    }

    protected function linkedRows(Ticket $major): array
    {
        return $major->linkedTickets()->with(['caller.organisation', 'callerOrganisation', 'ticketType', 'status', 'operator', 'operatorGroup', 'category', 'subcategory', 'impact'])
            ->orderByDesc('id')->get()->map(fn (Ticket $t) => [
                'id' => $t->id, 'number' => $t->number, 'line' => $t->line, 'subject' => $t->subject,
                'caller' => $t->callerDisplayName(), 'organisation' => $t->caller?->organisation?->name ?? $t->callerOrganisation?->name,
                'type' => $t->ticketType?->name, 'status' => $t->status?->name, 'operator' => $t->operator?->name, 'group' => $t->operatorGroup?->name,
                'completed' => (bool) $t->completed_at, 'closed' => (bool) $t->closed_at,
                'deadline' => $t->deadline_at?->format('d-m-Y H:i'), 'impact' => $t->impact?->name,
                'category' => $t->category?->name, 'subcategory' => $t->subcategory?->name,
            ])->all();
    }

    /** Open meldingen zoeken om aan deze major te koppelen (Koppelmagiër). */
    public function linkable(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeLine($request, $ticket->line, 'read');
        $q = trim((string) $request->query('q', ''));
        $digits = preg_replace('/\D/', '', $q);

        $rows = Ticket::query()->active()->where('is_major', false)->whereKeyNot($ticket->id)
            ->where(fn ($w) => $w->whereNull('major_ticket_id')->orWhere('major_ticket_id', '!=', $ticket->id))
            ->whereNull('closed_at')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('subject', 'ilike', "%{$q}%")
                ->orWhere('caller_name', 'ilike', "%{$q}%")
                ->when($digits !== '', fn ($y) => $y->orWhereRaw("replace(number, ' ', '') like ?", ["%{$digits}%"]))
                ->orWhereHas('caller', fn ($c) => $c->where('last_name', 'ilike', "%{$q}%")->orWhere('first_name', 'ilike', "%{$q}%"))))
            ->with(['caller', 'status', 'majorTicket'])->latest('id')->limit(50)->get()
            ->filter(fn (Ticket $t) => $request->user()->permits($this->linePermission($t->line), 'read'))
            ->map(fn (Ticket $t) => [
                'id' => $t->id, 'number' => $t->number, 'line' => $t->line, 'subject' => $t->subject, 'caller' => $t->callerDisplayName(),
                'status' => $t->status?->name, 'major' => $t->majorTicket?->number,
            ])->values();

        return response()->json($rows);
    }

    /** Meldingen koppelen aan / ontkoppelen van deze major (tabblad "Meldingen"). */
    public function linkToMajor(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->is_major, 422);
        $this->authorizeLine($request, $ticket->line, 'write');
        $data = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer'], 'unlink' => ['boolean']]);
        $user = $request->user();
        $targets = Ticket::query()->whereKey($data['ids'])->get()
            ->filter(fn (Ticket $t) => $user->permits($this->linePermission($t->line), 'write'));

        $n = $request->boolean('unlink')
            ? $this->tickets->unlinkFromMajor($ticket, $targets, $user)
            : $this->tickets->linkToMajor($ticket, $targets, $user);

        return back();
    }

    /** Afmeldmagiër: gekoppelde meldingen in één keer een afrondende status geven, met actietekst. */
    public function closeLinked(Request $request, Ticket $ticket): JsonResponse
    {
        abort_unless($ticket->is_major, 422);
        $this->authorizeLine($request, $ticket->line, 'write');
        $data = $request->validate([
            'ids' => ['nullable', 'array', 'max:2000'], 'ids.*' => ['integer'],
            'status_id' => ['required', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'statuses')],
            'action' => ['nullable', 'string', 'max:50000'],
            // events = gebeurtenismails van actiebeheer direct versturen; compose = één gereedmelding zelf opstellen; none = geen mail
            'mail' => ['nullable', Rule::in(['events', 'compose', 'none'])],
        ]);
        $meta = (array) (LookupValue::find($data['status_id'])?->meta ?? []);
        abort_unless(($meta['completes'] ?? false) || ($meta['closes'] ?? false), 422, __('Choose a status that resolves or closes the ticket.'));
        $user = $request->user();
        if (($meta['closes'] ?? false) && ! $user->permits('tickets.close', 'write')) {
            abort(403, __('You do not have permission to close tickets.'));
        }

        $query = $ticket->linkedTickets();
        if (! empty($data['ids'])) {
            $query->whereKey($data['ids']);
        }
        $targets = $query->get()->filter(fn (Ticket $t) => $user->permits($this->linePermission($t->line), 'write'));

        // Nooit tientallen mailvensters: gebeurtenismails gaan direct, of helemaal niet als je zelf één mail opstelt
        ActionService::$noReview = true;
        ActionService::$muted = in_array($data['mail'] ?? 'events', ['compose', 'none'], true);
        try {
            $result = $this->tickets->closeLinked($ticket, $targets, (int) $data['status_id'], $data['action'] ?? null, $user);
        } finally {
            ActionService::$noReview = false;
            ActionService::$muted = false;
        }

        return response()->json($result);
    }

    /**
     * Eén gereedmelding naar de aanmelders van de gekoppelde meldingen van een major: per melding verstuurd en
     * vastgelegd, met de plaatshouders ([Naam_aanmelder], [Meldingnummer], …) van die melding ingevuld.
     */
    public function mailLinked(Request $request, Ticket $ticket, ActionService $svc): JsonResponse
    {
        // Vanuit een probleem/bekende fout: de meldingen van dat probleem (deze melding is er één van)
        $problem = $request->filled('problem_id') ? Problem::query()->whereKey($request->integer('problem_id'))->first() : null;
        abort_if($problem && (int) $ticket->problem_id !== $problem->id, 404);
        abort_unless($problem || $ticket->is_major, 422);
        $this->authorizeLine($request, $ticket->line, 'write');
        abort_unless($request->user()->permits('tickets.mail', 'write'), 403);
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:2000'], 'ids.*' => ['integer'],
            'subject' => ['required', 'string', 'max:250'], 'body' => ['required', 'string', 'max:'.MailHtml::MAX],
            'format' => ['nullable', Rule::in(['editor', 'html'])], 'cc' => ['nullable', 'string', 'max:1000'],
            'template_id' => ['nullable', 'integer', Rule::exists('mail_actions', 'id')],
            'attachment_ids' => ['nullable', 'array', 'max:20'], 'attachment_ids.*' => ['integer'],
        ]);
        $attachments = $ticket->attachments()->whereKey($data['attachment_ids'] ?? [])->whereNull('url')->get()->all();
        $action = MailAction::find($data['template_id'] ?? null);
        $user = $request->user();
        $sent = $failed = 0;
        $reason = $problem
            ? ($problem->known_error ? __('Resolution notice known error :number', ['number' => $problem->number]) : __('Resolution notice problem :number', ['number' => $problem->number]))
            : __('Resolution notice major :number', ['number' => $ticket->number]);
        foreach (($problem ? $problem->tickets() : $ticket->linkedTickets())->whereKey($data['ids'])->get() as $t) {
            if (! $user->permits($this->linePermission($t->line), 'write')) {
                continue;
            }
            $mail = $svc->send($t, ['to' => '[E-mail_aanmelder]', 'cc' => $data['cc'] ?? null, 'subject' => $data['subject'], 'body' => $data['body'],
                'format' => $data['format'] ?? 'editor', 'attachments' => $attachments, 'from' => null], $user, $action, $reason);
            $mail->status === 'sent' ? $sent++ : $failed++;
        }
        $summary = e($failed
            ? __('Resolution notice emailed to the requesters of :sent linked ticket(s), :failed not sent', ['sent' => $sent, 'failed' => $failed])
            : __('Resolution notice emailed to the requesters of :sent linked ticket(s)', ['sent' => $sent]));
        $problem
            ? $problem->logAction($summary, $user->id, 'system')
            : $ticket->actions()->create(['type' => 'system', 'visible_to_caller' => false, 'author_id' => $user->id, 'body' => $summary]);

        return response()->json(['sent' => $sent, 'failed' => $failed]);
    }

    protected function validated(Request $request, ?Ticket $ticket): array
    {
        $lookup = fn (string $list) => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', $list)];

        // Verplichte velden volgens Instellingen → Meldingenbeheer → Eerstelijns/Tweedelijns meldingen
        $line = (int) $request->input('line', $ticket?->line ?? 1);
        $statusMeta = (array) (LookupValue::find($request->input('status_id'))?->meta ?? []);
        $closing = $request->boolean('closed') || ($statusMeta['closes'] ?? false);
        $completing = $closing || $request->boolean('completed') || ($statusMeta['completes'] ?? false);
        $req = fn (string $field) => TicketFields::isRequired($line, $field, $completing, $closing) ? 'required' : 'nullable';
        // Verzoek alleen bij aanmaken, actie alleen als er nog niets staat
        $actionRequired = $req('action') === 'required' && ! ($ticket?->actions()->where('type', 'action')->exists());

        $labels = collect(TicketFields::catalog())->map(fn ($d) => $d['label']);
        $messages = ['caller_id.required_without' => __('Choose a requester.'), 'asset_id.required_without' => __('Fill in Object.')];
        foreach ($labels as $field => $label) {
            $messages["{$field}.required"] = __('Fill in :field.', ['field' => __($label)]);
        }

        // Automatisch categoriseren op steekwoorden: nieuwe melding zonder categorie krijgt de best passende
        $ts = $this->tickets->settings();
        if (! $ticket && ! $request->filled('category_id') && $ts['auto_categorize']
            && ($guess = AutoCategorize::guess((string) $request->input('subject', ''), (bool) $ts['keywords_exact']))) {
            $request->merge(['category_id' => $guess['category_id'], 'subcategory_id' => $guess['subcategory_id']]);
        }

        // Aanmelderblok: niet-geregistreerde aanmelders alleen als dat is toegestaan
        if (! (SettingsController::callerBlock()['allow_unregistered'] ?? true) && ! $request->filled('caller_id') && $request->filled('caller_name')) {
            throw ValidationException::withMessages(['caller_id' => __('Choose a registered requester.')]);
        }

        return $request->validate([
            'line' => ['required', Rule::in([1, 2])],
            'caller_id' => ['nullable', 'integer', Rule::exists('persons', 'id'), 'required_without:caller_name'],
            'caller_name' => ['nullable', 'string', 'max:150'],
            'caller_email' => ['nullable', 'email', 'max:150'],
            'caller_phone' => ['nullable', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:200'],
            'request' => [$ticket ? 'nullable' : $req('request'), 'string', 'max:50000'],
            'ticket_type_id' => [...$lookup('ticket_types'), $req('ticket_type_id')],
            'entry_type_id' => [...$lookup('entry_types'), $req('entry_type_id')],
            'category_id' => [$req('category_id'), 'integer', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'subcategory_id' => [$req('subcategory_id'), 'integer', Rule::exists('categories', 'id')->where('parent_id', $request->input('category_id'))],
            'external_number' => [$req('external_number'), 'string', 'max:100'],
            'impact_id' => [...$lookup('impacts'), $req('impact_id')],
            'urgency_id' => [...$lookup('urgencies'), $req('urgency_id')],
            'priority_id' => [...$lookup('priorities'), $req('priority_id')],
            'duration_id' => [...$lookup('durations'), $req('duration_id')],
            'deadline_at' => [$req('deadline_at'), 'date'],
            'deadline_manual' => ['boolean'],
            // Verplicht, maar mag leeg binnenkomen: de server vult de standaardbak van de categorie in (TicketService controleert)
            'operator_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'operator_id' => [$req('operator_id'), 'integer', Rule::exists('users', 'id')],
            'status_id' => [...$lookup('statuses'), $req('status_id')],
            'closure_code_id' => [...$lookup('closure_codes'), $req('closure_code_id')],
            'completed' => ['boolean'],
            'closed' => ['boolean'],
            'is_major' => ['boolean'],
            'escalation_reason' => ['nullable', 'string', 'max:255'],
            'reported_at' => ['nullable', 'date', 'before_or_equal:now'],
            // Object verplicht: een asset óf een object zonder assetkaart
            'asset_id' => [Modules::enabled('assets') && $req('asset_id') === 'required' ? 'required_without:object_value_id' : 'nullable', 'nullable', 'integer', Rule::exists('assets', 'id')],
            'object_value_id' => $lookup('objects_without_asset'),
            // Betreft vestiging (naast of in plaats van een object)
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            '_problem' => ['nullable', 'integer', Rule::exists('problems', 'id')],
            '_task' => ['nullable', 'integer', Rule::exists('tasks', 'id')],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')],
            'major_ticket_id' => ['nullable', 'integer', Rule::exists('tickets', 'id')->where('is_major', true)],
            'parent_ticket_id' => ['nullable', 'integer', Rule::exists('tickets', 'id')->whereNull('parent_ticket_id')],
            'major_published' => ['boolean'],
            'major_organisation_ids' => ['nullable', 'array', 'max:500'],
            'major_organisation_ids.*' => ['integer', Rule::exists('organisations', 'id')],
            'link_ticket_id' => ['nullable', 'integer', Rule::exists('tickets', 'id')],
            'action' => [$actionRequired ? 'required' : 'nullable', 'string', 'max:50000'],
            'action_internal' => ['boolean'],
            'action_flagged' => ['boolean'],
            'time_spent' => [$req('time_spent') === 'required' ? 'required' : 'nullable', 'integer', 'min:'.($req('time_spent') === 'required' ? 1 : 0), 'max:6000'],
            'time_reason' => ['nullable', 'string', 'max:250'],
            'time_reason_id' => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'time_reasons')],
        ], $messages);
    }

    /** Gegevens voor het tabblad Informatie: melding, totalen, escalatie, major. */
    protected function info(Ticket $t): array
    {
        $reported = $t->reported_at ?? $t->created_at;
        $end = $t->closed_at ?? $t->completed_at ?? now();
        $realised = max(0, BusinessTime::minutesBetween($reported, $end) - (int) $t->on_hold_minutes);
        $major = $t->major_ticket_id ? Ticket::find($t->major_ticket_id, ['id', 'number', 'subject']) : null;

        // Bestede tijd uitgesplitst (alleen acties met tijd)
        $timed = $t->actions()->where('time_spent_minutes', '>', 0)->with(['author:id,name', 'timeReason:id,name'])->get(['id', 'author_id', 'time_spent_minutes', 'time_reason_id', 'time_reason']);
        $split = fn ($key) => $timed->groupBy($key)->map(fn ($g, $k) => ['label' => (string) $k, 'minutes' => (int) $g->sum('time_spent_minutes')])->sortByDesc('minutes')->values()->all();

        return [
            'time_by_operator' => $split(fn ($a) => $a->author?->name ?? __('Unknown')),
            'time_by_reason' => $timed->whereNotNull('time_reason_id')->isNotEmpty() ? $split(fn ($a) => $a->timeReason?->name ?? __('Without reason')) : [],
            'time_entries' => $timed->count(),
            'reported_at' => $reported?->format('Y-m-d\TH:i'),
            'triage_by' => $t->triage_by ? User::find($t->triage_by)?->name : null,
            'triage_at' => $t->triage_at?->format('d-m-Y H:i'),
            'realised_minutes' => $realised,
            'completed_minutes' => $t->completed_at ? max(0, BusinessTime::minutesBetween($reported, $t->completed_at) - (int) $t->on_hold_minutes) : null,
            'time_spent_minutes' => (int) $t->time_spent_minutes,
            'on_hold_minutes' => (int) $t->on_hold_minutes,
            'deadline_met' => $t->deadline_at ? ($t->completed_at ? $t->completed_at->lte($t->deadline_at) : ($t->deadline_at->isPast() ? false : null)) : null,
            'escalated' => $t->line === 2 || (bool) $t->escalated_at,
            'escalated_at' => $t->escalated_at?->format('d-m-Y H:i'),
            'escalation_reason' => $t->escalation_reason,
            'escalated_by' => $t->escalated_by ? User::find($t->escalated_by)?->name : null,
            'is_major' => (bool) $t->is_major,
            'major' => $major ? ['id' => $major->id, 'label' => $major->number.' '.$major->subject] : null,
            'majors' => Ticket::query()->where('is_major', true)->whereKeyNot($t->id)->whereNull('closed_at')->latest()->limit(50)->get(['id', 'number', 'subject'])
                ->map(fn ($m) => ['value' => $m->id, 'label' => $m->number.' '.$m->subject])->all(),
        ];
    }

    /**
     * Te kopiëren velden per onderdeel (venster "Nieuwe melding"):
     * aanmelder = aanmeldergegevens, aanvraag = tekst van het verzoek, overig = melding-, object-, planning- en afhandelingsgegevens.
     * De status, gereed/afgemeld en de koppeling aan een major melding gaan nooit mee.
     *
     * @param  list<string>  $parts
     */
    protected function copyValues(Ticket $t, array $parts): array
    {
        $all = $this->values($t);
        $out = [];
        if (in_array('aanmelder', $parts, true)) {
            $out += array_intersect_key($all, array_flip(['caller_id', 'caller_name', 'caller_email', 'caller_phone']));
        }
        if (in_array('aanvraag', $parts, true)) {
            $out['request'] = (string) $t->actions()->where('type', 'request')->oldest('id')->value('body');
        }
        if (in_array('overig', $parts, true)) {
            $out += array_intersect_key($all, array_flip([
                'subject', 'ticket_type_id', 'entry_type_id', 'category_id', 'subcategory_id', 'external_number', 'asset_id', 'object_value_id', 'location_id',
                'impact_id', 'urgency_id', 'priority_id', 'duration_id', 'operator_group_id', 'operator_id',
            ]));
            // Streefdatum opnieuw vanaf nu met dezelfde doorlooptijd
            $out['deadline_at'] = $this->tickets->deadlineFor($t->duration_id, now())?->format('Y-m-d\TH:i');
        }

        return $out;
    }

    protected function values(Ticket $t): array
    {
        return [
            'line' => $t->line,
            'caller_id' => $t->caller_id, 'caller_name' => $t->caller_name,
            'caller_email' => $t->caller_id ? $t->caller?->email : $t->caller_email,
            'caller_phone' => $t->caller_id ? ($t->caller?->phone ?: $t->caller?->mobile) : $t->caller_phone,
            'subject' => $t->subject, 'ticket_type_id' => $t->ticket_type_id, 'entry_type_id' => $t->entry_type_id,
            'category_id' => $t->category_id, 'subcategory_id' => $t->subcategory_id, 'external_number' => $t->external_number,
            'impact_id' => $t->impact_id, 'urgency_id' => $t->urgency_id, 'priority_id' => $t->priority_id, 'duration_id' => $t->duration_id,
            'deadline_at' => $t->deadline_at?->format('Y-m-d\TH:i'), 'deadline_manual' => false,
            'operator_group_id' => $t->operator_group_id, 'operator_id' => $t->operator_id, 'status_id' => $t->status_id,
            'closure_code_id' => $t->closure_code_id,
            'completed' => (bool) $t->completed_at, 'closed' => (bool) $t->closed_at, 'is_major' => $t->is_major,
            'escalation_reason' => null, 'action' => '', 'action_internal' => false, 'action_flagged' => false, 'time_spent' => null,
            'reported_at' => ($t->reported_at ?? $t->created_at)?->format('Y-m-d\TH:i'), 'major_ticket_id' => $t->major_ticket_id, 'parent_ticket_id' => $t->parent_ticket_id,
            'asset_id' => $t->asset_id, 'object_value_id' => $t->object_value_id, 'location_id' => $t->location_id, 'supplier_id' => $t->supplier_id,
            'major_published' => (bool) $t->major_published, 'major_organisation_ids' => $t->major_organisation_ids ?? [], 'link_ticket_id' => null,
        ];
    }

    protected function cardProps(Request $request, ?Ticket $ticket, array $values): array
    {
        $user = $request->user();
        // Keuzelijst = actieve waarden + de huidige waarde (ook als die inmiddels gearchiveerd is)
        $fieldFor = [
            'ticket_types' => 'ticket_type_id', 'entry_types' => 'entry_type_id', 'impacts' => 'impact_id', 'urgencies' => 'urgency_id',
            'priorities' => 'priority_id', 'durations' => 'duration_id', 'statuses' => 'status_id', 'closure_codes' => 'closure_code_id',
        ];
        $opt = fn (string $list) => LookupValue::query()->list($list)
            ->where(fn ($q) => $q->whereNull('archived_at')->orWhere('id', $values[$fieldFor[$list] ?? ''] ?? 0))
            ->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'meta' => (object) ($v->meta ?? [])])->all();

        $ticket?->load(['caller.organisation', 'caller.location', 'actions.author', 'actions.authorPerson', 'actions.timeReason', 'history.user', 'createdBy', 'updatedBy', 'operatorGroup']);

        return [
            'ticket' => $ticket ? [
                'id' => $ticket->id,
                'number' => $ticket->number,
                'line' => $ticket->line,
                'bookmarked' => $ticket->bookmarkedBy()->whereKey($user->id)->exists(),
                'archived' => $ticket->isArchived(),
                'archive_reason' => $ticket->archiveReasonName(),
                'overdue' => $ticket->isOverdue(),
                // Bewaakte periode: tweedelijns melding zonder nieuwe actie in X dagen
                'stale_days' => $this->staleDays($ticket),
                'on_hold' => $ticket->on_hold,
                'created_at' => $ticket->created_at->format('d-m-Y H:i'),
                'updated_at' => $ticket->updated_at->format('d-m-Y H:i'),
                'created_by' => $ticket->createdBy?->name,
                'updated_by' => $ticket->updatedBy?->name,
                'escalated_at' => $ticket->escalated_at?->format('d-m-Y H:i'),
                'completed_at' => $ticket->completed_at?->format('d-m-Y H:i'),
                'closed_at' => $ticket->closed_at?->format('d-m-Y H:i'),
                // Feedback van de aanmelder (klanttevredenheid): alleen als die gegeven is
                'feedback' => $ticket->feedback_at ? [
                    'rating' => (int) $ticket->feedback_rating, 'comment' => $ticket->feedback_comment, 'at' => $ticket->feedback_at->format('d-m-Y H:i'),
                    'operator' => $ticket->feedbackOperator?->name,
                ] : null,
                'time_spent_minutes' => $ticket->time_spent_minutes,
                'on_hold_minutes' => $ticket->on_hold_minutes,
                // Tabblad Informatie
                'info' => $this->info($ticket),
                // Major melding: gekoppelde meldingen (tabblad "Meldingen") en publicatie
                'linked' => $ticket->is_major ? $this->linkedRows($ticket) : [],
                // Deelmeldingen (tabblad op een tweedelijns melding) en de hoofdmelding van een deelmelding
                // Contracten (Contractbeheer): gekoppeld en, voor deze klant, als suggestie
                'contracts' => ContractLinkController::cardData($ticket, $ticket->caller_organisation_id),
                'partials' => ($ticket->line === 2 || $this->tickets->settings()['partials_first_line']) && ! $ticket->parent_ticket_id ? $this->partialRows($ticket) : [],
                'parent' => $ticket->parentTicket ? ['id' => $ticket->parentTicket->id, 'number' => $ticket->parentTicket->number, 'subject' => $ticket->parentTicket->subject] : null,
                // Tabblad Koppelingen
                'link_persons' => $user->permits('relations.persons', 'read') ? $ticket->persons()->with(['organisation', 'location'])->orderBy('last_name')->get()->map(fn ($p) => [
                    'id' => $p->id, 'name' => $p->display_name, 'number' => $p->number, 'organisation' => $p->organisation?->name, 'location' => $p->location?->name,
                    'phone' => $p->phone ?: $p->mobile, 'department' => $p->department, 'job_title' => $p->job_title,
                ])->all() : [],
                'link_appointments' => AppointmentResource::allows($user, 'read') ? Appointment::query()->whereNull('archived_at')
                    // Afspraken met deze melding als veld Melding, of gekoppeld via Koppelingen op de afspraak
                    ->where(fn ($q) => $q->where('ticket_id', $ticket->id)->orWhereIn('id', DB::table('appointment_links')->where('linkable_type', $ticket->getMorphClass())->where('linkable_id', $ticket->id)->select('appointment_id')))
                    ->with('user:id,name')->orderBy('starts_at')->get()->map(fn ($a) => [
                        'id' => $a->id, 'number' => $a->number, 'title' => $a->title, 'operator' => $a->user?->name,
                        'when' => $a->starts_at->format('d-m-Y H:i').' – '.$a->ends_at->format($a->starts_at->isSameDay($a->ends_at) ? 'H:i' : 'd-m-Y H:i'),
                        'past' => $a->ends_at->isPast(),
                    ])->all() : [],
                'can_plan' => $user->permits('planning.appointments', 'create'),
                'link_knowledge' => $user->permits('knowledge.items', 'read') ? $ticket->knowledgeItems()->with('folder')->orderBy('number')->get()->map(fn ($k) => [
                    'id' => $k->id, 'number' => $k->number, 'title' => $k->title, 'folder' => $k->folder?->name, 'archived' => (bool) $k->archived_at,
                ])->all() : [],
                'can_knowledge' => $user->permits('knowledge.items', 'read'),
                'link_assets' => $user->permitsAnyAsset('read') ? $ticket->assets()->with('type:id,name')->orderBy('number')->get()->map(fn ($a) => [
                    'id' => $a->id, 'number' => $a->number, 'type' => $a->type?->name, 'summary' => $a->summary, 'operational' => (bool) $a->operational,
                    'is_object' => $a->id === $ticket->asset_id,
                ])->all() : [],
                'emails' => $ticket->emails()->with('sender:id,name')->limit(200)->get()->map(fn ($m) => [
                    'id' => $m->id, 'direction' => $m->direction, 'to' => $m->to, 'cc' => $m->cc, 'subject' => $m->subject, 'format' => $m->format, 'body' => $m->body,
                    'status' => $m->status, 'error' => $m->error, 'by' => $m->sender?->name ?? __('System'), 'at' => $m->created_at->format('d-m-Y H:i'),
                ])->all(),
                // Gearchiveerd: geen mail meer over deze melding (eerst de-archiveren)
                'can_mail' => $user->permits('tickets.mail', 'write') && ! $ticket->archived_at,
                // Meldingsbevestiging (puntjes bij Aanmelder): de mailactie naar de aanmelder bij "Aanmaken melding"
                'confirmation_action_id' => ActionService::confirmationAction($ticket->line)?->id,
                'can_problems' => $user->permits('problems.problems', 'read'),
                'can_create_problem' => $user->permits('problems.problems', 'create'),
                'can_create_change' => $user->permits('changes.changes', 'create'),
                'can_changes' => $user->permits('changes.changes', 'read'),
                'link_activities' => $user->permits('changes.activities', 'read') ? ActivityLinkController::activitiesFor($ticket) : [],
                'link_changes' => $user->permits('changes.changes', 'read') ? Change::query()
                    ->whereHas('tickets', fn ($q) => $q->whereKey($ticket->id))->with('tickets')->orderByDesc('id')->get()
                    ->map(fn ($c) => ['id' => $c->id, 'number' => $c->number, 'subject' => $c->subject,
                        'phase' => isset(Change::PHASES[$c->phase]) ? __(Change::PHASES[$c->phase]) : $c->phase,
                        'relation' => $c->tickets->firstWhere('id', $ticket->id)?->pivot->relation])->all() : [],
                'problem' => Modules::enabled('problems') && ($p = $ticket->problem()->with('status')->first()) ? self::problemInfo($p) : null,
                'attachments' => $ticket->attachments()->with('uploader:id,name')->get()->map(fn ($a) => [
                    'id' => $a->id, 'name' => $a->name, 'is_url' => $a->isUrl(), 'url' => $a->isUrl() ? $a->url : '/bijlagen/'.$a->id,
                    'mime' => $a->mime, 'size' => $a->size, 'description' => $a->description, 'visible' => $a->visible_to_caller, 'flagged' => (bool) $a->flagged,
                    'by' => $a->uploader?->name, 'at' => $a->created_at->format('d-m-Y H:i'),
                    // Originele aanvraag (pdf van het portaalformulier) en bijlagen die bij het verzoek zijn meegestuurd
                    'is_original' => (bool) $a->is_original,
                    // Originele e-mail bij een reactie: in de tijdlijn onder die actie
                    'action_id' => $a->is_original ? $a->ticket_action_id : null,
                    'with_request' => ! $a->uploaded_by && ! $a->isUrl() && $a->created_at->diffInMinutes($ticket->created_at, true) <= 5,
                ])->all(),
                'major_organisations' => collect($ticket->major_organisation_ids ?? [])->isEmpty() ? [] : Organisation::whereKey($ticket->major_organisation_ids)->orderBy('name')->get(['id', 'name'])->map(fn ($o) => ['id' => $o->id, 'label' => $o->name])->all(),
                'timeline' => $ticket->actions->map(fn (TicketAction $a) => [
                    'id' => $a->id, 'type' => $a->type, 'body' => $a->body, 'visible' => $a->visible_to_caller,
                    'author' => $a->type === 'request' ? ($ticket->callerDisplayName() ?? $a->author?->name) : ($a->author?->name ?? $a->authorPerson?->display_name),
                    'time_spent' => $a->time_spent_minutes, 'time_reason' => $a->timeReasonText(), 'created_at' => $a->created_at->format('d-m-Y H:i'), 'iso' => $a->created_at->toIso8601String(),
                    'flagged' => $a->flagged, 'edited_at' => $a->edited_at?->format('d-m-Y H:i'),
                    // Van de aanmelder (verzoek, reactie via portaal of e-mail) of van de servicedesk
                    'from_caller' => $a->type === 'request' || (! $a->author_id && $a->author_person_id),
                    'can_edit' => $a->type !== 'system' && ($user->isSaasAdmin() || $a->author_id === $user->id),
                ]),
                // Bekende nummers in verzoek/acties klikbaar (persoon, melding)
                'links' => (object) Mentions::autoLinks($ticket->actions->pluck('body'), $ticket->id),
                'history' => $ticket->history->map(fn ($h) => [
                    'field' => TicketService::trackedLabel($h->field), 'old' => $h->old, 'new' => $h->new,
                    'user' => $h->user?->name, 'at' => $h->created_at->format('d-m-Y H:i'),
                ]),
            ] : null,
            'values' => $values,
            'caller' => $ticket?->caller ? [
                'id' => $ticket->caller->id, 'name' => $ticket->caller->display_name, 'number' => $ticket->caller->number,
                'email' => $ticket->caller->email, 'phone' => $ticket->caller->phone ?: $ticket->caller->mobile,
                'organisation' => $ticket->caller->organisation?->name, 'location' => $ticket->caller->location?->name,
                'department' => $ticket->caller->department, 'job_title' => $ticket->caller->job_title,
                'attention' => Attention::of($ticket->caller),
            ] : null,
            // Object (asset) op de melding
            'asset' => Modules::enabled('assets') && ($assetId = $values['asset_id'] ?? null) && ($a = Asset::with('type:id,name,icon')->find($assetId))
                ? ['id' => $a->id, 'number' => $a->number, 'type' => $a->type?->name, 'icon' => $a->type?->icon, 'summary' => $a->summary]
                : (($ov = ($values['object_value_id'] ?? null)) && ($lv = LookupValue::find($ov))
                    ? ['id' => $lv->id, 'number' => $lv->name, 'type' => null, 'summary' => __('Without asset card'), 'free' => true] : null),
            'canAssets' => $user->permitsAnyAsset('read'),
            'location' => ($lid = $values['location_id'] ?? null) && ($loc = Location::find($lid)) ? ['id' => $loc->id, 'label' => $loc->name] : null,
            // Zichtbaar/verplicht per veld, per lijn (Instellingen → Meldingenbeheer)
            'fieldConfig' => [1 => TicketFields::config(1)['fields'], 2 => TicketFields::config(2)['fields']],
            'options' => [
                'ticket_types' => $opt('ticket_types'),
                'entry_types' => $opt('entry_types'),
                'impacts' => $opt('impacts'),
                'urgencies' => $opt('urgencies'),
                'priorities' => $opt('priorities'),
                'durations' => $opt('durations'),
                'statuses' => $opt('statuses'),
                'closure_codes' => $opt('closure_codes'),
                // Venster Bestede tijd: reden uit de opzoeklijst (leeg = vrije tekst)
                'time_reasons' => $opt('time_reasons'),
                // Leveranciers die bij meldingen gebruikt worden (plus de huidige, ook als die gearchiveerd is)
                'suppliers' => Supplier::query()->where(fn ($q) => $q->whereNull('archived_at')->where((int) ($ticket?->line ?? $values['line'] ?? 1) === 2 ? 'for_second_line' : 'for_first_line', true)
                    ->orWhere('id', $values['supplier_id'] ?? 0))->orderBy('name')->get(['id', 'name'])->map(fn ($s) => ['value' => $s->id, 'label' => $s->name]),
                // Redenen als tekst (de reden wordt als tekst bij de melding en in de tijdlijn bewaard)
                // Lopende major meldingen (koppelen kan ook al bij een nieuwe melding)
                'majors' => ($this->tickets->settings()['major_incidents'] ?? false) ? Ticket::query()->where('is_major', true)->whereNull('closed_at')
                    ->when($ticket, fn ($q) => $q->whereKeyNot($ticket->id))->latest()->limit(50)->get(['id', 'number', 'subject'])
                    ->map(fn ($m) => ['value' => $m->id, 'label' => $m->number.' '.$m->subject])->all() : [],
                'escalation_reasons' => LookupValue::query()->list('escalation_reasons')->active()->pluck('name'),
                'deescalation_reasons' => LookupValue::query()->list('deescalation_reasons')->active()->pluck('name'),
                'categories' => Category::query()->whereNull('parent_id')->active()->orderBy('position')->orderBy('name')->with(['children' => fn ($q) => $q->active()])->get()
                    ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'first' => $c->first_line_group_id, 'second' => $c->second_line_group_id,
                        'children' => $c->children->map(fn ($s) => ['value' => $s->id, 'label' => $s->name, 'first' => $s->first_line_group_id, 'second' => $s->second_line_group_id])]),
                'groups' => OperatorGroup::query()->active()->orderBy('name')->with(['operators' => fn ($q) => $q->active()->orderBy('name')])->get()
                    ->map(fn ($g) => [
                        'value' => $g->id, 'label' => $g->name, 'first_line' => $g->hasTask('first_line'), 'second_line' => $g->hasTask('second_line'),
                        'operators' => $g->operators->map(fn ($u) => ['value' => $u->id, 'label' => $u->name]),
                    ]),
            ],
            'matrix' => (object) Setting::get('tickets.priority_matrix', []),
            'settings' => $this->tickets->settings(),
            'labels' => ['person_number' => Terminology::personNumber()],
            'callerBlock' => SettingsController::callerBlock(),
            'can' => [
                // Gearchiveerd: alleen lezen (de-archiveren gaat via het archiveerrecht)
                'write' => $user->permits($this->linePermission($ticket?->line ?? (int) $values['line']), $ticket ? 'write' : 'create') && ! $ticket?->archived_at,
                'escalate' => $user->permits('tickets.escalate', 'write') && $user->permits('tickets.second_line', 'create'),
                'deescalate' => $user->permits('tickets.escalate', 'write'),
                'close' => $user->permits('tickets.close', 'write'),
                'archive' => $ticket ? $user->permits($this->linePermission($ticket->line), 'archive') : false,
                'delete' => $ticket ? $user->permits($this->linePermission($ticket->line), 'delete') : false,
                'knowledge' => $user->permits('knowledge.items', 'read'),
            ],
            'me' => ['id' => $user->id, 'name' => $user->name, 'groups' => $user->operatorGroups()->pluck('operator_groups.id')],
        ];
    }
}
