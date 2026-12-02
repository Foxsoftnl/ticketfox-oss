<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Settings\SecurityController;
use App\Http\Middleware\MobileDeviceLock;
use App\Jobs\SendPushNotification;
use App\Models\Appointment;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\MobileDevice;
use App\Models\OperatorGroup;
use App\Models\OperatorNotification;
use App\Models\Person;
use App\Models\PushSubscription;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Resources\DayScheduleResource;
use App\Services\AssetService;
use App\Services\TaskService;
use App\Support\BrandIcon;
use App\Support\CompanyName;
use App\Support\Duty;
use App\Support\MobileSettings;
use App\Support\Modules;
use App\Support\SettingsSchema;
use App\Support\TicketFields;
use App\Support\WebPushKeys;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * TicketFox Mobiel (/m) voor behandelaars op locatie: mijn werk (meldingen), melding bekijken en afhandelen,
 * nieuwe melding, assets zoeken of scannen, notificaties. Bouwt op de meldingkaart (zelfde rechten, velden en regels).
 */
class MobileController extends TicketController
{
    /**
     * Gekozen weergave op dit apparaat: 'mobiel' of 'desktop'. Zonder keuze: telefoon = mobiel, tablet en computer =
     * desktop. Zo kies je op een iPad zelf (grote werkplek of de app), en opent de geïnstalleerde app die keuze.
     */
    public const VIEW_COOKIE = 'tf_view';

    public static function wantsMobile(Request $request): bool
    {
        $s = MobileSettings::get();
        if (! $s['enabled']) {
            return false;
        }
        $view = $request->cookie(self::VIEW_COOKIE);

        return $view ? $view === 'mobiel' : (($s['auto_open'] ?? true) && self::isPhone($request));
    }

    /** Telefoon (geen tablet): dan opent TicketFox standaard de mobiele app. */
    public static function isPhone(Request $request): bool
    {
        $ua = (string) $request->userAgent();

        return (bool) preg_match('/iPhone|iPod|Android.+Mobile|Windows Phone|Mobile.+Firefox/i', $ua);
    }

    /** @return list<int> lijnen die deze behandelaar mag lezen */
    protected function readableLines(Request $request): array
    {
        $u = $request->user();

        return array_keys(array_filter([1 => $u->permits('tickets.first_line', 'read'), 2 => $u->permits('tickets.second_line', 'read')]));
    }

    /** Vaste weergaven; daarnaast maakt elke behandelaar eigen weergaven (bv. "Werkplekbeheer Alkmaar"). Labels hier en hieronder zijn Engelse brontekst, vertaald bij het tonen. */
    public const DEFAULT_VIEWS = [
        ['id' => 'mijn', 'name' => 'My tickets', 'wie' => 'mijn', 'groepen' => [], 'vestiging' => null, 'categorie' => null, 'lijn' => null, 'fixed' => true],
        ['id' => 'mijnopen', 'name' => 'Mine and unassigned', 'wie' => 'mijn_open', 'groepen' => [], 'vestiging' => null, 'categorie' => null, 'lijn' => null, 'fixed' => true],
        ['id' => 'alles', 'name' => 'All tickets of my groups', 'wie' => 'alle', 'groepen' => [], 'vestiging' => null, 'categorie' => null, 'lijn' => null, 'fixed' => true],
    ];

    public const WHO = ['mijn' => 'My tickets', 'open' => 'Unassigned', 'mijn_open' => 'Mine and unassigned', 'alle' => 'Everything'];

    /** Wat een weergave toont (functie Taken aan): meldingen, taken of beide. */
    public const SHOW = ['meldingen' => 'Tickets', 'taken' => 'Tasks', 'beide' => 'Tickets and tasks'];

    /** Mag deze behandelaar taken zien in de app? */
    protected function tasksOn(User $user): bool
    {
        return Modules::enabled('tasks') && $user->permits('tasks.tasks', 'read');
    }

    /** Sortering per weergave. */
    public const SORTS = ['streefdatum' => 'Target date', 'nieuw' => 'Newest first', 'oud' => 'Oldest first', 'gewijzigd' => 'Last modified', 'prioriteit' => 'Priority'];

    /**
     * Vaste weergaven (eventueel door de behandelaar aangepast; opgeslagen onder hetzelfde id) gevolgd door eigen weergaven.
     *
     * @return list<array<string, mixed>>
     */
    protected function views(User $user): array
    {
        $own = collect((array) $user->preference('mobile_views', []));
        $defaults = array_map(fn ($d) => [...$d, 'name' => __($d['name']), ...($own->firstWhere('id', $d['id']) ?? []), 'fixed' => true, 'changed' => $own->contains('id', $d['id'])], self::DEFAULT_VIEWS);

        return [...$defaults, ...$own->reject(fn ($v) => in_array($v['id'] ?? null, array_column(self::DEFAULT_VIEWS, 'id'), true))->values()->all()];
    }

    /**
     * Mijn werk: openstaande meldingen volgens de gekozen weergave (groep, wie, vestiging, categorie, lijn), met
     * snelfilters en zoeken. De gekozen weergave wordt onthouden.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $lines = $this->readableLines($request);
        $mine = $user->operatorGroups()->pluck('operator_groups.id')->all();
        $views = $this->views($user);
        $viewId = (string) ($request->query('weergave') ?? $user->preference('mobile_view', 'mijn'));
        $view = collect($views)->firstWhere('id', $viewId) ?? $views[0];
        if ($request->filled('weergave') && $view['id'] !== $user->preference('mobile_view')) {
            $prefs = $user->preferences ?? [];
            $prefs['mobile_view'] = $view['id'];
            $user->forceFill(['preferences' => $prefs])->save();
        }
        $sort = array_key_exists($view['sort'] ?? '', self::SORTS) ? $view['sort'] : 'streefdatum';

        // Groep: de gekozen groep, anders mijn groepen (bij "Alles" zonder groep: alle groepen)
        // Eerdere weergaven hadden één groep ("groep"); nu meerdere ("groepen")
        $chosen = array_values(array_map('intval', (array) ($view['groepen'] ?? (isset($view['groep']) && $view['groep'] ? [$view['groep']] : []))));
        $view['groepen'] = $chosen;
        $groups = $chosen ?: ($view['wie'] === 'alle' && $user->isSaasAdmin() ? null : $mine);
        $query = Ticket::query()->whereNull('archived_at')->whereIn('line', $lines ?: [0])
            ->when($view['lijn'], fn ($w) => $w->where('line', (int) $view['lijn']))
            ->when($view['vestiging']['id'] ?? null, fn ($w, $id) => $w->where('caller_location_id', $id))
            ->when($view['categorie'], fn ($w) => $w->where('category_id', (int) $view['categorie']))
            ->where(fn ($w) => match ($view['wie']) {
                'mijn' => $w->where('operator_id', $user->id),
                'open' => $w->whereNull('operator_id')->whereIn('operator_group_id', $groups ?? $mine ?: [0]),
                'mijn_open' => $w->where('operator_id', $user->id)
                    ->orWhere(fn ($y) => $y->whereNull('operator_id')->whereIn('operator_group_id', $groups ?? $mine ?: [0])),
                default => $groups === null ? $w : $w->whereIn('operator_group_id', $groups ?: [0]),
            })
            // Bij "Mijn" met groepen: alleen in die groepen
            ->when($view['wie'] === 'mijn' && $chosen, fn ($w) => $w->whereIn('operator_group_id', $chosen));

        $today = CarbonImmutable::today();
        $query->whereNull('completed_at');
        $tasksOn = $this->tasksOn($user);
        $show = $tasksOn && array_key_exists($view['toon'] ?? '', self::SHOW) ? $view['toon'] : 'meldingen';
        $view['toon'] = $show;
        $counts = ['open' => $show === 'taken' ? 0 : (clone $query)->count()];
        match ($sort) {
            'nieuw' => $query->orderByDesc('created_at'),
            'oud' => $query->orderBy('created_at'),
            'gewijzigd' => $query->orderByDesc('updated_at'),
            'prioriteit' => $query->orderByRaw('(select position from lookup_values where lookup_values.id = tickets.priority_id) asc nulls last')->orderByRaw('deadline_at asc nulls last'),
            default => $query->orderByRaw('deadline_at asc nulls last'),
        };
        $items = $show === 'taken' ? collect() : $query
            ->with(['status:id,name', 'operator:id,name', 'operatorGroup:id,name', 'caller:id,first_name,name_prefix,last_name,location_id,organisation_id',
                'caller.location:id,name', 'caller.organisation:id,name', 'priority:id,name', 'asset:id,number'])
            ->orderByDesc('id')
            ->limit(100)->get()->map(fn (Ticket $t) => $this->row($t, $today) + ['kind' => 'ticket']);

        // Taken (operationele activiteiten): open en begindatum bereikt, zelfde wie/groepen/categorie als de weergave
        if ($show !== 'meldingen') {
            $tasks = Task::query()->due()
                ->when($view['categorie'], fn ($w) => $w->where('category_id', (int) $view['categorie']))
                ->where(fn ($w) => match ($view['wie']) {
                    'mijn' => $w->where('operator_id', $user->id),
                    'open' => $w->whereNull('operator_id')->whereIn('operator_group_id', $groups ?? $mine ?: [0]),
                    'mijn_open' => $w->where('operator_id', $user->id)
                        ->orWhere(fn ($y) => $y->whereNull('operator_id')->whereIn('operator_group_id', $groups ?? $mine ?: [0])),
                    default => $groups === null ? $w : $w->where(fn ($y) => $y->whereIn('operator_group_id', $groups ?: [0])->orWhere('operator_id', $user->id)),
                })
                ->when($view['wie'] === 'mijn' && $chosen, fn ($w) => $w->whereIn('operator_group_id', $chosen));
            $counts['open'] += (clone $tasks)->count();
            $taskRows = $tasks->with(['status:id,name', 'taskType:id,name', 'operator:id,name', 'operatorGroup:id,name'])
                ->orderByRaw('end_at asc nulls last')->orderBy('id')->limit(100)->get()->map(fn (Task $t) => $this->taskRow($t, $today));
            // Beide: samen op (streef)datum, anders taken na de meldingen
            $items = $show === 'beide' && $sort === 'streefdatum'
                ? $items->concat($taskRows)->sortBy(fn ($i) => $i['deadline'] ?? '9999')->values()->take(100)
                : $items->concat($taskRows)->values()->take(100);
        }

        return Inertia::render('mobiel/werk', [
            'view' => $view, 'views' => $views, 'items' => $items, 'counts' => $counts,
            'who' => array_map(fn ($l) => __($l), self::WHO), 'sorts' => array_map(fn ($l) => __($l), self::SORTS), 'shows' => $tasksOn ? array_map(fn ($l) => __($l), self::SHOW) : null,
            'groups' => OperatorGroup::query()->active()->where(fn ($w) => $w->whereJsonContains('tasks', 'first_line')->orWhereJsonContains('tasks', 'second_line'))
                ->orderBy('name')->get(['id', 'name'])->sortBy(fn ($g) => in_array($g->id, $mine, true) ? 0 : 1)->values()
                ->map(fn ($g) => ['value' => $g->id, 'label' => $g->name, 'mine' => in_array($g->id, $mine, true)]),
            'categories' => Category::query()->whereNull('parent_id')->active()->orderBy('position')->orderBy('name')->get(['id', 'name'])
                ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name]),
            'lines' => $lines,
        ]);
    }

    /** Weergave opslaan (nieuw of bijwerken). */
    public function saveFilter(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:60'],
            'wie' => ['required', 'in:'.implode(',', array_keys(self::WHO))],
            'groepen' => ['nullable', 'array', 'max:50'],
            'groepen.*' => ['integer', Rule::exists('operator_groups', 'id')],
            'vestiging' => ['nullable', 'array'],
            'vestiging.id' => ['required_with:vestiging', 'integer', Rule::exists('locations', 'id')],
            'vestiging.label' => ['nullable', 'string', 'max:150'],
            'categorie' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'lijn' => ['nullable', 'in:1,2'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(self::SORTS))],
            'toon' => ['nullable', 'in:'.implode(',', array_keys(self::SHOW))],
        ], ['name.required' => __('Give the view a name.')]);
        $user = $request->user();
        $views = collect((array) $user->preference('mobile_views', []));
        abort_if(! ($data['id'] ?? null) && $views->count() >= 30, 422, __('You already have 30 views.'));
        $fixed = in_array($data['id'] ?? null, array_column(self::DEFAULT_VIEWS, 'id'), true);
        $id = ($data['id'] ?? null) && ($fixed || $views->contains('id', $data['id'])) ? $data['id'] : strtolower(Str::random(10));
        $row = ['id' => $id, 'name' => trim($data['name']), 'wie' => $data['wie'], 'groepen' => array_values(array_unique(array_map('intval', $data['groepen'] ?? []))),
            'vestiging' => ($data['vestiging']['id'] ?? null) ? ['id' => (int) $data['vestiging']['id'], 'label' => (string) ($data['vestiging']['label'] ?? '')] : null,
            'categorie' => $data['categorie'] ?? null, 'lijn' => isset($data['lijn']) ? (int) $data['lijn'] : null, 'sort' => $data['sort'] ?? 'streefdatum',
            'toon' => $data['toon'] ?? 'meldingen'];
        $views = $views->contains('id', $id) ? $views->map(fn ($v) => $v['id'] === $id ? $row : $v) : $views->push($row);
        $prefs = $user->preferences ?? [];
        $prefs['mobile_views'] = $views->values()->all();
        $prefs['mobile_view'] = $id;
        $user->forceFill(['preferences' => $prefs])->save();

        return redirect('/m?weergave='.$id);
    }

    public function deleteFilter(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $prefs = $user->preferences ?? [];
        $prefs['mobile_views'] = collect((array) ($prefs['mobile_views'] ?? []))->reject(fn ($v) => $v['id'] === $id)->values()->all();
        if (($prefs['mobile_view'] ?? null) === $id && ! in_array($id, array_column(self::DEFAULT_VIEWS, 'id'), true)) {
            $prefs['mobile_view'] = 'mijn';
        }
        $user->forceFill(['preferences' => $prefs])->save();

        return redirect('/m?weergave='.($prefs['mobile_view'] ?? 'mijn'));
    }

    /** Zoeken (eigen scherm): meldingen en assets tegelijk. */
    public function search(): Response
    {
        return Inertia::render('mobiel/zoeken');
    }

    public function searchResults(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        if (mb_strlen($q) < 2) {
            return response()->json(['tickets' => [], 'assets' => [], 'persons' => []]);
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
        $norm = preg_replace('/\s+/', '', $q);
        $lines = $this->readableLines($request);
        $today = CarbonImmutable::today();
        $tickets = Ticket::query()->whereNull('archived_at')->whereIn('line', $lines ?: [0])
            ->where(fn ($x) => $x->whereRaw("replace(number, ' ', '') ilike ?", ['%'.$norm.'%'])->orWhere('subject', 'ilike', $like)
                ->orWhere('caller_name', 'ilike', $like)
                ->orWhereHas('caller', fn ($c) => $c->whereRaw("concat(coalesce(first_name, ''), ' ', coalesce(last_name, '')) ilike ?", [$like])))
            ->with(['status:id,name', 'operator:id,name', 'operatorGroup:id,name', 'caller:id,first_name,name_prefix,last_name,location_id,organisation_id',
                'caller.location:id,name', 'caller.organisation:id,name', 'priority:id,name', 'asset:id,number'])
            ->orderByRaw('completed_at is not null')->latest('id')->limit(30)->get()->map(fn (Ticket $t) => $this->row($t, $today));
        $types = $user->assetTypesFor('read');
        $assets = Modules::enabled('assets') && MobileSettings::on('assets_view') && $user->permitsAnyAsset('read')
            ? Asset::query()->whereNull('archived_at')->when($types !== null, fn ($w) => $w->whereIn('asset_type_id', $types ?: [0]))
                ->matching($q)->with('type:id,name')->orderBy('number')->limit(20)->get()
                ->map(fn (Asset $a) => ['id' => $a->id, 'number' => $a->number, 'type' => $a->type?->name, 'summary' => $a->summary, 'operational' => (bool) ($a->operational ?? true)])
            : [];

        // Personen (bv. "vos"): naam, e-mail of personeelsnummer
        $persons = $user->permits('relations.persons', 'read') || $lines
            ? Person::query()->whereNull('archived_at')
                ->where(fn ($x) => $x->whereRaw("concat_ws(' ', first_name, name_prefix, last_name) ilike ?", [$like])
                    ->orWhere('email', 'ilike', $like)->orWhere('number', 'ilike', $like))
                ->with(['organisation:id,name', 'location:id,name'])->orderBy('last_name')->limit(20)->get()
                ->map(fn (Person $p) => ['id' => $p->id, 'name' => $p->display_name, 'number' => $p->number,
                    'place' => $p->location?->name ?? $p->organisation?->name, 'email' => $p->email])
            : [];

        return response()->json(['tickets' => $tickets, 'assets' => $assets, 'persons' => $persons]);
    }

    /** Persoon (bv. de aanmelder): contactgegevens om te bellen of mailen, en zijn lopende meldingen. */
    public function person(Request $request, Person $person): Response
    {
        abort_unless($request->user()->permits('relations.persons', 'read') || $this->readableLines($request), 403);
        $person->loadMissing(['organisation:id,name', 'location:id,name']);
        $today = CarbonImmutable::today();
        $lines = $this->readableLines($request);

        return Inertia::render('mobiel/persoon', [
            'person' => [
                'id' => $person->id, 'name' => $person->display_name, 'number' => $person->number,
                'email' => $person->email, 'phone' => $person->phone, 'mobile' => $person->mobile,
                'job_title' => $person->job_title, 'department' => $person->department,
                'organisation' => $person->organisation?->name, 'location' => $person->location?->name,
            ],
            'tickets' => Ticket::query()->whereNull('archived_at')->where('caller_id', $person->id)->whereIn('line', $lines ?: [0])
                ->with(['status:id,name', 'operator:id,name', 'operatorGroup:id,name', 'priority:id,name', 'asset:id,number'])
                ->orderByRaw('completed_at is not null')->latest('id')->limit(30)->get()->map(fn (Ticket $t) => $this->row($t, $today)),
        ]);
    }

    /** Mail versturen vanuit de app (zoals op de werkplek): sjabloon kiezen, bewerken, versturen of weggooien. */
    public function mail(Request $request, Ticket $ticket): Response
    {
        $this->authorizeLine($request, $ticket->line, 'read');
        abort_unless($request->user()->permits('tickets.mail', 'write'), 403);

        return Inertia::render('mobiel/mail', [
            'ticket' => ['id' => $ticket->id, 'number' => $ticket->number, 'subject' => $ticket->subject],
            'actie' => $request->integer('actie') ?: null,
        ]);
    }

    protected function row(Ticket $t, CarbonImmutable $today): array
    {
        $days = $t->deadline_at ? (int) $today->diffInDays($t->deadline_at->copy()->startOfDay(), false) : null;

        return [
            'id' => $t->id, 'number' => $t->number, 'subject' => $t->subject, 'line' => $t->line,
            'status' => $t->status?->name, 'priority' => $t->priority?->name,
            'operator' => $t->operator?->name, 'group' => $t->operatorGroup?->name,
            'caller' => $t->callerDisplayName(),
            'place' => $t->caller?->location?->name ?? $t->caller?->organisation?->name,
            'asset' => $t->asset?->number,
            'deadline' => $t->deadline_at?->toIso8601String(),
            'days' => $days, 'overdue' => $t->isOverdue(), 'on_hold' => (bool) $t->on_hold,
            'completed' => (bool) $t->completed_at,
        ];
    }

    protected function taskRow(Task $t, CarbonImmutable $today): array
    {
        $end = $t->end_at;

        return [
            'kind' => 'task', 'id' => $t->id, 'number' => $t->number, 'subject' => $t->subject, 'line' => 0,
            'status' => $t->status?->name, 'priority' => null, 'type' => $t->taskType?->name,
            'operator' => $t->operator?->name, 'group' => $t->operatorGroup?->name,
            'caller' => null, 'place' => null, 'asset' => null,
            'deadline' => $end?->toIso8601String(),
            'days' => $end ? (int) $today->diffInDays($end->copy()->startOfDay(), false) : null,
            'overdue' => $t->isOverdue(), 'on_hold' => false, 'completed' => $t->isDone(),
        ];
    }

    /** Taak op de telefoon: gegevens, objecten, tijdlijn; actie toevoegen en afronden (Gereed / Overgeslagen / Afwijking). */
    public function task(Request $request, Task $task): Response
    {
        abort_unless($this->tasksOn($request->user()), 404);
        $task->load(['status:id,name', 'taskType:id,name', 'operator:id,name', 'operatorGroup:id,name', 'category:id,name', 'subcategory:id,name']);
        $s = TaskService::settings();

        return Inertia::render('mobiel/taak', [
            'task' => [
                'id' => $task->id, 'number' => $task->number, 'subject' => $task->subject,
                'type' => $task->taskType?->name, 'status' => $task->status?->name,
                'category' => trim(($task->category?->name ?? '').($task->subcategory ? ' - '.$task->subcategory->name : '')) ?: null,
                'start' => $task->start_at?->format('d-m-Y H:i'), 'end' => $task->end_at?->format('d-m-Y H:i'),
                'operator' => $task->operator?->name, 'group' => $task->operatorGroup?->name,
                'description' => $task->description, 'outcome' => $task->outcome, 'outcome_label' => $task->outcome ? __(Task::OUTCOMES[$task->outcome]) : null,
                'outcome_reason' => $task->outcome_reason, 'overdue' => $task->isOverdue(), 'archived' => (bool) $task->archived_at,
                'state' => $task->stateLabel(), 'time_total' => $task->timeSpent(),
                'objects' => Modules::enabled('assets') ? $task->linkedAssetRows() : [],
                'timeline' => $task->timeline(),
            ],
            'outcomes' => self::translated(Task::OUTCOMES),
            'reasons' => ['done' => $s['reason_done'], 'skipped' => $s['reason_skipped'], 'anomaly' => $s['reason_anomaly']],
            'time' => $s['time_registration'],
            'can' => ['write' => $request->user()->permits('tasks.tasks', 'write') && ! $task->archived_at],
        ]);
    }

    /** Actie (met bestede tijd), afronden of heropenen vanaf de telefoon. */
    public function saveTask(Request $request, Task $task, TaskService $service): RedirectResponse
    {
        abort_unless($this->tasksOn($request->user()), 404);
        abort_unless($request->user()->permits('tasks.tasks', 'write'), 403);
        $this->abortIfArchived($task);
        $data = $request->validate([
            'action' => ['nullable', 'string', 'max:50000'],
            'time_spent' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'outcome' => ['sometimes', 'nullable', Rule::in(array_keys(Task::OUTCOMES))],
            'outcome_reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $service->save($task, $data, $request->user());

        return back()->with('success', array_key_exists('outcome', $data)
            ? ($data['outcome'] ? "{$task->number}: ".mb_strtolower(__(Task::OUTCOMES[$data['outcome']])).'.' : __(':number has been reopened.', ['number' => $task->number]))
            : __('Saved.'));
    }

    /** Melding op de telefoon: kop, aanmelder, kenmerken die je op locatie wijzigt, gesprek en foto's. */
    public function show(Request $request, Ticket $ticket): Response
    {
        $this->authorizeLine($request, $ticket->line, 'read');
        $props = $this->cardProps($request, $ticket, $this->values($ticket));
        $ticket->loadMissing(['status:id,name', 'operator:id,name', 'operatorGroup:id,name', 'category:id,name', 'subcategory:id,name', 'priority:id,name']);
        $t = $props['ticket'];

        return Inertia::render('mobiel/melding', [
            'ticket' => [
                'id' => $ticket->id, 'number' => $ticket->number, 'line' => $ticket->line, 'subject' => $ticket->subject,
                'status' => $ticket->status?->name, 'priority' => $ticket->priority?->name,
                'deadline' => $ticket->deadline_at?->toIso8601String(), 'overdue' => $t['overdue'], 'on_hold' => $t['on_hold'],
                'completed_at' => $t['completed_at'], 'closed_at' => $t['closed_at'], 'archived' => $t['archived'],
                'created_at' => $t['created_at'],
                // Ook systeemregels (mail verzonden, geëscaleerd, …) als smalle regel tussen de berichten, zoals op de werkplek
                'timeline' => collect($t['timeline'])->whereIn('type', ['request', 'action', 'system'])->values(),
                'attachments' => $t['attachments'],
                'links' => $t['links'],
            ],
            'values' => $props['values'],
            'caller' => $props['caller'] ?? ($ticket->caller_name ? ['id' => null, 'name' => $ticket->caller_name, 'email' => $ticket->caller_email, 'phone' => $ticket->caller_phone,
                'organisation' => null, 'location' => null, 'number' => null, 'department' => null, 'job_title' => null] : null),
            'asset' => $props['asset'],
            'options' => array_intersect_key($props['options'], array_flip(['statuses', 'categories', 'groups', 'closure_codes', 'escalation_reasons', 'deescalation_reasons'])),
            // Reden verplicht bij (de-)escaleren (Meldingenbeheer → Algemeen)
            'reasons' => ['escalate' => (bool) $props['settings']['escalation_reason'], 'deescalate' => (bool) ($props['settings']['deescalation_reason'] ?? false)],
            'fieldConfig' => $props['fieldConfig'],
            'can' => $props['can'] + ['assets' => $props['canAssets'] && Modules::enabled('assets'), 'mail' => $request->user()->permits('tickets.mail', 'write')],
            'me' => $props['me'],
        ]);
    }

    /**
     * Snelle actie vanuit de lijst (vegen): oppakken (aan mij toewijzen) of gereedmelden. Gaat door dezelfde validatie
     * als de kaart; ontbreekt er iets verplichts (bv. afmeldcode), dan krijg je die melding en open je de melding.
     */
    public function quick(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeLine($request, $ticket->line, 'write');
        abort_unless(MobileSettings::on('tickets_swipe'), 403);
        $what = $request->validate(['what' => ['required', 'in:oppakken,gereed']])['what'];
        $user = $request->user();
        $change = $what === 'oppakken'
            ? ['operator_id' => $user->id, 'operator_group_id' => $ticket->operator_group_id && $user->operatorGroups()->whereKey($ticket->operator_group_id)->exists()
                ? $ticket->operator_group_id : ($user->operatorGroups()->value('operator_groups.id') ?? $ticket->operator_group_id)]
            : ['completed' => true];
        $request->merge(array_merge($this->values($ticket), $change));
        $data = $this->validated($request, $ticket);
        $this->tickets->save($ticket, array_intersect_key($data, $change), $user);

        return back()->with('success', $what === 'oppakken' ? __(':number is now assigned to you.', ['number' => $ticket->number]) : __(':number has been resolved.', ['number' => $ticket->number]));
    }

    /** Nieuwe melding op de telefoon (eventueel direct op een gescande asset). */
    public function create(Request $request): Response
    {
        $user = $request->user();
        $lines = array_values(array_filter([1, 2], fn ($l) => $user->permits($this->linePermission($l), 'create')));
        abort_if($lines === [] || ! MobileSettings::on('tickets_create'), 403, __('You cannot create tickets in the app.'));
        $values = $this->defaults($lines[0]);
        $props = $this->cardProps($request, null, $values);
        $asset = $request->integer('asset') ? Asset::with('type:id,name')->find($request->integer('asset')) : null;

        return Inertia::render('mobiel/nieuw', [
            'lines' => $lines,
            'values' => $values,
            'asset' => $asset ? ['id' => $asset->id, 'number' => $asset->number, 'type' => $asset->type?->name, 'summary' => $asset->summary] : null,
            'options' => array_intersect_key($props['options'], array_flip(['categories', 'groups'])),
            // Soort melding, impact en urgentie: zichtbaar zoals ingesteld (standaardwaarde al ingevuld), zodat verplichte velden kunnen
            'extra' => collect(['ticket_type_id' => 'ticket_types', 'impact_id' => 'impacts', 'urgency_id' => 'urgencies'])
                ->map(fn ($list, $key) => ['key' => $key, 'label' => TicketFields::catalog()[$key]['label'] ?? $key,
                    'options' => collect($props['options'][$list])->map(fn ($o) => ['value' => $o['value'], 'label' => $o['label']])->values()])
                ->values(),
            'fieldConfig' => $props['fieldConfig'],
            'me' => $props['me'],
            'canAssets' => $props['canAssets'] && Modules::enabled('assets'),
        ]);
    }

    /** Standaardwaarden zoals bij een nieuwe melding op de werkplek. */
    protected function defaults(int $line): array
    {
        return [
            'line' => $line, 'caller_id' => null, 'caller_name' => null, 'subject' => '', 'request' => '',
            'entry_type_id' => LookupValue::defaultId('entry_types') ?? LookupValue::query()->list('entry_types')->active()->value('id'),
            'status_id' => LookupValue::defaultId('statuses') ?? LookupValue::query()->list('statuses')->active()->value('id'),
            'ticket_type_id' => LookupValue::defaultId('ticket_types'),
            'impact_id' => LookupValue::defaultId('impacts'), 'urgency_id' => LookupValue::defaultId('urgencies'),
            'category_id' => null, 'subcategory_id' => null, 'operator_group_id' => null, 'operator_id' => null, 'asset_id' => null,
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $line = (int) $request->input('line', 1) === 2 ? 2 : 1;
        $this->authorizeLine($request, $line, 'create');
        abort_unless(MobileSettings::on('tickets_create'), 403, __('Creating tickets is not possible in the app.'));
        // Wat de mobiele app niet vraagt: standaardwaarden (soort binnenkomst, status, soort melding, impact, urgentie)
        $defaults = $this->defaults($line);
        foreach (['entry_type_id', 'status_id', 'ticket_type_id', 'impact_id', 'urgency_id'] as $k) {
            if (! $request->filled($k) && $defaults[$k]) {
                $request->merge([$k => $defaults[$k]]);
            }
        }
        $request->validate(['files' => ['nullable', 'array', 'max:10']]);
        $ticket = $this->tickets->save(new Ticket, $this->validated($request, null), $request->user());
        // Foto's van de camera direct als bijlage
        if ($request->hasFile('files')) {
            app(AttachmentController::class)->store($request, $ticket);
        }

        return redirect('/m/meldingen/'.$ticket->id)->with('success', __('Ticket :number created.', ['number' => $ticket->number]));
    }

    /** Assets zoeken (nummer, naam, serienummer); leeg = recent gewijzigd. */
    public function assets(Request $request): Response
    {
        $user = $request->user();
        abort_unless(Modules::enabled('assets') && MobileSettings::on('assets_view') && $user->permitsAnyAsset('read'), 403, __('You do not have permission for assets.'));
        $q = trim((string) $request->query('q', ''));
        $readable = $user->assetTypesFor('read');
        $items = Asset::query()->whereNull('archived_at')->when($readable !== null, fn ($w) => $w->whereIn('asset_type_id', $readable ?: [0]))
            ->with(['type:id,name,icon'])
            ->when($q !== '', fn ($w) => $w->matching($q)->orderBy('number'), fn ($w) => $w->latest('updated_at'))
            ->limit(50)->get()
            ->map(fn (Asset $a) => ['id' => $a->id, 'number' => $a->number, 'type' => $a->type?->name, 'icon' => $a->type?->icon,
                'summary' => $a->summary, 'operational' => (bool) ($a->operational ?? true)]);

        return Inertia::render('mobiel/assets', ['q' => $q, 'items' => $items,
            'status' => (bool) (SettingsSchema::values('assets-algemeen')['status_enabled'] ?? true)]);
    }

    public function asset(Request $request, Asset $asset): Response
    {
        $user = $request->user();
        abort_unless(Modules::enabled('assets') && MobileSettings::on('assets_view'), 404);
        $info = app(AssetController::class)->info($request, $asset)->getData(true);

        return Inertia::render('mobiel/asset', [
            'asset' => $info,
            'can' => [
                'write' => MobileSettings::on('assets_edit') && $user->permitsAssetType($asset->asset_type_id, 'write'),
                'ticket' => $user->permits('tickets.first_line', 'create') || $user->permits('tickets.second_line', 'create'),
                'persons' => $user->permits('relations.persons', 'read'),
                // Status van middelen bijhouden (Asset Management → Algemeen); uit = geen schakelaar
                'status' => (bool) (SettingsSchema::values('assets-algemeen')['status_enabled'] ?? true),
            ],
        ]);
    }

    /**
     * Gescande code → asset. Werkt met het QR-label van TicketFox (link naar de asset), het asset-ID (ook zonder
     * streepjes/spaties) en het serienummer. Meerdere treffers: de lijst, zodat je kiest.
     */
    public function scan(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(Modules::enabled('assets') && MobileSettings::on('assets_view') && $user->permitsAnyAsset('read'), 403);
        $code = trim(mb_substr((string) $request->query('code', ''), 0, 500));
        if ($code === '') {
            return response()->json(['id' => null, 'matches' => []]);
        }
        $types = $user->assetTypesFor('read');
        $readable = fn ($w) => $types === null ? $w : $w->whereIn('asset_type_id', $types ?: [0]);
        if (preg_match('#/(?:m/)?assets/(\d+)(?:[/?\#]|$)#', $code, $m)) {
            $a = $readable(Asset::query())->find((int) $m[1]);

            return response()->json(['id' => $a?->id, 'number' => $a?->number, 'summary' => $a?->summary, 'matches' => []]);
        }
        $norm = mb_strtolower(preg_replace('/[\s-]+/', '', $code));
        $exact = $readable(Asset::query())->where(fn ($w) => $w->whereRaw("lower(replace(replace(number, '-', ''), ' ', '')) = ?", [$norm])
            ->orWhereRaw("lower(data->>'serienummer') = ?", [mb_strtolower($code)]))->limit(5)->get(['id', 'number', 'summary']);
        if ($exact->count() === 1) {
            return response()->json(['id' => $exact->first()->id, 'number' => $exact->first()->number, 'summary' => $exact->first()->summary, 'matches' => []]);
        }
        $matches = $exact->isNotEmpty() ? $exact : $readable(Asset::query())->whereNull('archived_at')->matching($code)->orderBy('number')->limit(10)->get(['id', 'number', 'summary']);

        return response()->json(['id' => null, 'matches' => $matches->map(fn ($a) => ['id' => $a->id, 'number' => $a->number, 'summary' => $a->summary])]);
    }

    public function notifications(): Response
    {
        return Inertia::render('mobiel/notificaties');
    }

    public function more(Request $request): Response
    {
        return Inertia::render('mobiel/meer', ['company' => CompanyName::get()]);
    }

    /* ------------------------------------------------------------------ Planbord */

    /**
     * Planbord op de telefoon: één dag, per behandelaar van de gekozen groep(en) de dienst (rollen in kleur, afwezig
     * gestreept) en afspraken. Standaard mijn groepen en vandaag.
     */
    public function planning(Request $request): Response
    {
        $user = $request->user();
        abort_unless(Modules::enabled('planning') && $user->permits('planning.board', 'read'), 403, __('You do not have permission for the planner.'));
        $day = rescue(fn () => CarbonImmutable::parse((string) $request->query('datum', 'today'))->startOfDay(), CarbonImmutable::today(), false);
        $mine = $user->operatorGroups()->pluck('operator_groups.id')->all();
        $planGroups = OperatorGroup::query()->active()->whereJsonContains('tasks', 'planning')->orderBy('name')->get(['id', 'name']);
        $chosen = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('groepen', '')))));
        if ($chosen === []) {
            $chosen = (array) $user->preference('mobile_planning_groups', []) ?: array_values(array_intersect($mine, $planGroups->pluck('id')->all())) ?: $planGroups->pluck('id')->take(1)->all();
        } elseif ($chosen !== $user->preference('mobile_planning_groups')) {
            $prefs = $user->preferences ?? [];
            $prefs['mobile_planning_groups'] = $chosen;
            $user->forceFill(['preferences' => $prefs])->save();
        }
        $operators = User::query()->whereHas('operatorGroups', fn ($q) => $q->whereKey($chosen))->orderBy('name')->get(['id', 'name']);
        // Ik bovenaan
        $operators = $operators->sortBy(fn ($u) => $u->id === $user->id ? 0 : 1)->values();
        $appointments = Appointment::query()->active()->whereIn('user_id', $operators->pluck('id'))
            ->where('starts_at', '<', $day->addDay())->where('ends_at', '>', $day)
            ->with(['ticket:id,number,subject', 'location:id,name'])->orderBy('starts_at')->get()->groupBy('user_id');
        $settings = PlanningController::settings();

        return Inertia::render('mobiel/planbord', [
            'date' => $day->toDateString(),
            'today' => CarbonImmutable::today()->toDateString(),
            'from' => $settings['visible_from'], 'to' => $settings['visible_to'],
            'groups' => $planGroups->map(fn ($g) => ['value' => $g->id, 'label' => $g->name, 'mine' => in_array($g->id, $mine, true)]),
            'chosen' => $chosen,
            'roles' => DayScheduleResource::roleOptions(),
            'operators' => $operators->map(fn (User $u) => [
                'id' => $u->id, 'name' => $u->name, 'me' => $u->id === $user->id,
                'segments' => Duty::segmentsFor($u, $day),
                'appointments' => ($appointments[$u->id] ?? collect())->map(fn ($a) => [
                    'id' => $a->id, 'title' => $a->title, 'start' => $a->starts_at->toIso8601String(), 'end' => $a->ends_at->toIso8601String(),
                    'ticket' => $a->ticket ? ['id' => $a->ticket->id, 'number' => $a->ticket->number] : null,
                    'place' => $a->location?->name,
                ])->values(),
            ]),
        ]);
    }

    /* ------------------------------------------------------------------ Pushmeldingen */

    /** Stand van pushmeldingen voor deze behandelaar (de app weet zelf of dít apparaat geabonneerd is). */
    public function pushState(Request $request): JsonResponse
    {
        $user = $request->user();
        $prefs = (array) $user->preference('push', []);

        return response()->json([
            'allowed' => (bool) (SettingsSchema::values('takennotificaties')['push'] ?? true),
            'publicKey' => WebPushKeys::get()['publicKey'],
            'shift_only' => (bool) ($prefs['shift_only'] ?? true),
            'on_duty' => Duty::onDuty($user),
            'devices' => PushSubscription::query()->where('user_id', $user->id)->count(),
        ]);
    }

    public function pushSubscribe(Request $request): JsonResponse
    {
        abort_unless((bool) (SettingsSchema::values('takennotificaties')['push'] ?? true), 403, __('Push notifications are turned off.'));
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000', 'starts_with:https://'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
        ]);
        PushSubscription::query()->updateOrCreate(['endpoint_hash' => hash('sha256', $data['endpoint'])], [
            'user_id' => $request->user()->id, 'endpoint' => $data['endpoint'], 'p256dh' => $data['keys']['p256dh'], 'auth' => $data['keys']['auth'],
            'name' => SecurityController::deviceName((string) $request->userAgent()),
        ]);

        return response()->json(['ok' => true]);
    }

    public function pushUnsubscribe(Request $request): JsonResponse
    {
        $endpoint = (string) $request->input('endpoint', '');
        PushSubscription::query()->where('user_id', $request->user()->id)->where('endpoint_hash', hash('sha256', $endpoint))->delete();

        return response()->json(['ok' => true]);
    }

    public function pushSettings(Request $request): JsonResponse
    {
        $data = $request->validate(['shift_only' => ['required', 'boolean']]);
        $user = $request->user();
        $prefs = $user->preferences ?? [];
        $prefs['push'] = array_merge((array) ($prefs['push'] ?? []), ['shift_only' => (bool) $data['shift_only']]);
        $user->forceFill(['preferences' => $prefs])->save();

        return response()->json(['ok' => true]);
    }

    /** Testbericht naar je telefoons (ook buiten je dienst, zodat je kunt zien dat het werkt). */
    public function pushTest(Request $request): JsonResponse
    {
        $user = $request->user();
        $n = OperatorNotification::create(['user_id' => $user->id, 'type' => 'test', 'title' => __('TicketFox works'), 'body' => __('This is what push notifications look like on this device.'), 'url' => '/m/notificaties']);
        (new SendPushNotification($n->id, force: true))->handle();

        return response()->json(['ok' => true]);
    }

    /* ------------------------------------------------------------------ Apparaat en pincode */

    /** Na inloggen in de app: eigen of gedeeld apparaat (en bij eigen een pincode instellen). */
    public function device(Request $request): Response|RedirectResponse
    {
        if (MobileDevice::current($request)) {
            return redirect('/m');
        }

        return Inertia::render('mobiel/apparaat', ['pin' => (bool) (MobileSettings::get()['pin'] ?? true), 'name' => $request->user()->name]);
    }

    public function storeDevice(Request $request): RedirectResponse
    {
        $s = MobileSettings::get();
        $usePin = (bool) ($s['pin'] ?? true);
        $data = $request->validate([
            'kind' => ['required', 'in:private,shared'],
            'pin' => [$request->input('kind') === 'private' && $usePin ? 'required' : 'nullable', 'digits:6'],
        ], ['pin.required' => __('Choose a 6-digit PIN.'), 'pin.digits' => __('The PIN consists of 6 digits.')]);
        if (($data['pin'] ?? null) && preg_match('/^(\d)\1{5}$|^(012345|123456|234567|345678|456789|987654|876543|765432|654321|543210)$/', $data['pin'])) {
            throw ValidationException::withMessages(['pin' => __('This PIN is too easy to guess. Choose another one.')]);
        }
        $user = $request->user();
        MobileDevice::current($request)?->delete();
        $token = Str::random(48);
        MobileDevice::create([
            'user_id' => $user->id, 'token_hash' => hash('sha256', $token), 'kind' => $data['kind'],
            'pin_hash' => $data['kind'] === 'private' && ($data['pin'] ?? null) ? Hash::make($data['pin']) : null,
            'name' => Str::limit((string) $request->userAgent(), 115, ''), 'last_used_at' => now(),
        ]);
        // Eigen apparaat: ingelogd blijven (onthoud mij); gedeeld: alleen deze sessie
        if ($data['kind'] === 'private') {
            Auth::guard('web')->login($user, true);
        }
        $request->session()->put(MobileDeviceLock::UNLOCKED, true);
        $request->session()->put(MobileDeviceLock::LAST, time());

        return redirect('/m')->withCookie(Cookie::make(MobileDevice::COOKIE, $token, 60 * 24 * 365, httpOnly: true));
    }

    /** Ander apparaat kiezen of pincode vergeten: dit apparaat vergeten en uitloggen. */
    public function forgetDevice(Request $request): RedirectResponse
    {
        MobileDevice::current($request)?->delete();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->withCookie(Cookie::forget(MobileDevice::COOKIE));
    }

    public function unlock(Request $request): Response|RedirectResponse
    {
        $device = MobileDevice::current($request);
        if (! $device?->pin_hash) {
            return redirect('/m');
        }

        return Inertia::render('mobiel/ontgrendelen', ['name' => $request->user()->name, 'attempts_left' => max(0, 5 - $device->failed_attempts)]);
    }

    /** App opnieuw geopend (of lang op de achtergrond): vergrendelen, daarna de pincode vragen. */
    public function lock(Request $request): RedirectResponse
    {
        $device = MobileDevice::current($request);
        if (! $device?->isPrivate() || ! $device->pin_hash) {
            return back();
        }
        $request->session()->forget(MobileDeviceLock::UNLOCKED);
        $to = (string) $request->input('terug', '/m');
        $request->session()->put('mobile.intended', str_starts_with($to, '/') && ! str_starts_with($to, '//') ? $to : '/m');

        return redirect('/m/ontgrendelen');
    }

    /** Pincode controleren; na 5 keer fout wordt het apparaat vergeten en log je opnieuw in. */
    public function storeUnlock(Request $request): RedirectResponse
    {
        $device = MobileDevice::current($request);
        if (! $device?->pin_hash) {
            return redirect('/m');
        }
        $pin = (string) $request->validate(['pin' => ['required', 'string', 'max:6']])['pin'];
        if (! Hash::check($pin, $device->pin_hash)) {
            $device->increment('failed_attempts');
            if ($device->failed_attempts >= 5) {
                return $this->forgetDevice($request)->with('status', __('Wrong PIN too many times. Sign in again.'));
            }
            throw ValidationException::withMessages(['pin' => __('Incorrect PIN. :count attempts left.', ['count' => 5 - $device->failed_attempts])]);
        }
        $device->forceFill(['failed_attempts' => 0, 'last_used_at' => now()])->save();
        $request->session()->put(MobileDeviceLock::UNLOCKED, true);
        $request->session()->put(MobileDeviceLock::LAST, time());
        $to = (string) $request->session()->pull('mobile.intended', '/m');

        return redirect(str_starts_with(parse_url($to, PHP_URL_PATH) ?? '/', '/') ? $to : '/m');
    }

    /* ------------------------------------------------------------------ Asset aanmaken */

    /** Asset aanmaken in de app (Instellingen → Mobiele app): eerst de middelsoort, dan de velden van dat sjabloon. */
    public function createAsset(Request $request): Response
    {
        $user = $request->user();
        abort_unless(Modules::enabled('assets') && MobileSettings::on('assets_create') && $user->permitsAnyAsset('create'), 403, __('Creating assets is not possible in the app.'));
        $creatable = $user->assetTypesFor('create');
        $types = AssetType::query()->active()->when($creatable !== null, fn ($q) => $q->whereKey($creatable ?: [0]))->orderBy('name')->get(['id', 'name', 'icon']);
        $type = $types->firstWhere('id', $request->integer('soort'));
        if (! $type) {
            return Inertia::render('mobiel/asset-nieuw', ['types' => $types, 'type' => null]);
        }
        $props = (fn () => $this->cardProps($request, new Asset(['asset_type_id' => $type->id, 'data' => [], 'operational' => true]), $type))
            ->call(app(AssetController::class));

        return Inertia::render('mobiel/asset-nieuw', [
            'types' => $types,
            'type' => ['id' => $type->id, 'name' => $type->name, 'auto_number' => $props['type']['auto_number'], 'example' => $props['type']['example'],
                // Alleen veldblokken (tabelblokken vul je op de werkplek)
                'blocks' => collect($props['type']['layout'])->filter(fn ($b) => $b['kind'] !== 'dataset' && count($b['fields']))->values()],
        ]);
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Modules::enabled('assets') && MobileSettings::on('assets_create'), 403);
        $type = AssetType::query()->active()->findOrFail($request->integer('asset_type_id'));
        abort_unless($user->permitsAssetType($type->id, 'create'), 403, __('You may not create this type of asset.'));
        $input = $request->validate(['number' => ['nullable', 'string', 'max:60'], 'data' => ['array']]);
        $asset = app(AssetService::class)->save(new Asset, $type, $input + ['operational' => true], $user);

        return redirect("/m/assets/{$asset->id}")->with('success', __(':number created.', ['number' => $asset->number]));
    }

    /** Startpagina van de geïnstalleerde app: de gekozen weergave. */
    public function start(Request $request): RedirectResponse
    {
        return redirect(self::wantsMobile($request) ? '/m' : '/dashboard');
    }

    /** Weergave kiezen (mobiel of desktop); dit apparaat onthoudt het een jaar. */
    public function view(Request $request, string $view): RedirectResponse
    {
        return redirect($view === 'mobiel' ? '/m' : '/dashboard')
            ->withCookie(Cookie::make(self::VIEW_COOKIE, $view, 60 * 24 * 365));
    }

    /** Web-app-manifest: TicketFox Mobiel op het beginscherm, in de huisstijlkleur van de omgeving. */
    public function manifest(): JsonResponse
    {
        $color = (string) (tenant()?->primary_color ?: '#f26514');

        return response()->json([
            'name' => CompanyName::get().' – TicketFox', 'short_name' => 'TicketFox', 'id' => '/start', 'start_url' => '/start', 'scope' => '/',
            'display' => 'standalone', 'background_color' => '#f1f5f9', 'theme_color' => '#0b1f2e',
            // Logo in de huisstijlkleur van de omgeving (versie in de URL: nieuw icoon na een kleurwijziging)
            'icons' => [
                ['src' => '/m/icoon-192.png?v='.substr(md5($color), 0, 6), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/m/icoon-512.png?v='.substr(md5($color), 0, 6), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/m/icoon-maskable.png?v='.substr(md5($color), 0, 6), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }

    /** App-icoon in de huisstijlkleur (PNG, ook voor iPhone "Zet op beginscherm"). */
    public function icon(string $size): \Illuminate\Http\Response
    {
        $color = (string) (tenant()?->primary_color ?: '#f26514');
        $png = Cache::remember('brand-icon:'.$size.':'.$color, 86400, fn () => BrandIcon::png($size === 'maskable' ? 512 : (int) $size, $color, $size === 'maskable'));

        return response($png)->header('Content-Type', 'image/png')->header('Cache-Control', 'public, max-age=86400');
    }

    /** Service worker (nodig om te kunnen installeren); haalt alles live op, alleen bij geen verbinding een melding. */
    public function serviceWorker(): \Illuminate\Http\Response
    {
        $js = <<<'JS'
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));
self.addEventListener('push', (e) => {
    let d = {};
    try { d = e.data ? e.data.json() : {}; } catch (_) { d = { title: 'TicketFox', body: e.data ? e.data.text() : '' }; }
    e.waitUntil(self.registration.showNotification(d.title || 'TicketFox', {
        body: d.body || '', tag: d.tag, renotify: true, data: { url: d.url || '/m' },
        icon: '/m/icoon-192.png', badge: '/m/icoon-192.png',
    }));
});
self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const url = (e.notification.data && e.notification.data.url) || '/m';
    e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
        for (const c of list) { if ('focus' in c) { c.navigate(url); return c.focus(); } }
        return self.clients.openWindow(url);
    }));
});
self.addEventListener('fetch', (e) => {
    if (e.request.mode !== 'navigate') return;
    e.respondWith(fetch(e.request).catch(() => new Response(
        '<meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:system-ui;padding:32px;text-align:center;color:#334155">'
        + '<h2>__OFFLINE_TITLE__</h2><p>__OFFLINE_TEXT__</p>'
        + '<button onclick="location.reload()" style="padding:10px 18px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;font-size:16px">__OFFLINE_RETRY__</button></body>',
        { headers: { 'Content-Type': 'text/html; charset=utf-8' } })));
});
JS;
        // Offlinepagina in de taal van de gebruiker (HTML in een JS-string tussen enkele aanhalingstekens)
        $js = str_replace(['__OFFLINE_TITLE__', '__OFFLINE_TEXT__', '__OFFLINE_RETRY__'], array_map(fn ($t) => addslashes(e($t)),
            [__('No connection'), __('TicketFox needs internet. Try again as soon as you are connected again.'), __('Retry')]), $js);

        return response($js)->header('Content-Type', 'application/javascript')->header('Service-Worker-Allowed', '/')->header('Cache-Control', 'no-cache');
    }
}
