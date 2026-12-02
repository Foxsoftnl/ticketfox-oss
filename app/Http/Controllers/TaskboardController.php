<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\OperatorGroup;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Modules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Takenbord: filterpaneel (opgeslagen filters, soort, streefdatum, toegewezen aan,
 * locatie, overig), tabel- of lijstweergave en een voorbeeldpaneel met Algemeen / Gesprek. Toont meldingen en (als de
 * functie Taken aan staat) taken waarvan de begindatum bereikt is; bij taken telt de einddatum als streefdatum.
 */
class TaskboardController extends Controller
{
    /** Labels zijn Engelse brontekst; vertaald bij het tonen. */
    public const DUE = [
        'overdue' => 'Beyond target date',
        'today' => 'Today',
        'tomorrow' => 'Tomorrow',
        'this_week' => 'This week',
        'next_week' => 'Next week',
        'later' => 'After next week',
        'none' => 'No target date',
    ];

    public const COLUMNS = [
        'number' => 'Task number',
        'type' => 'Kind of task',
        'subject' => 'Brief description',
        'location' => 'Relevant location',
        'caller' => 'Requester',
        'status' => 'Status',
        'assigned' => 'Assigned to',
        'deadline' => 'Target date',
    ];

    /** Soorten kaarten op het takenbord. */
    public const KINDS = ['tickets' => 'Tickets', 'tasks' => 'Tasks'];

    /** Standaardfilters ("Voor mij en mijn groepen" en "Bladwijzers"). */
    public static function standardFilters(): array
    {
        $base = ['kinds' => array_keys(self::KINDS), 'due' => array_keys(self::DUE), 'assigned' => ['me', 'groups'], 'location' => null, 'bookmarks' => false, 'open' => true, 'hide_on_hold' => false];

        return [
            'mine' => ['name' => __('For me and my groups'), 'filters' => $base],
            'bookmarks' => ['name' => __('Bookmarks'), 'filters' => ['assigned' => []] + ['bookmarks' => true] + $base],
        ];
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $lines = $this->readableLines($user);
        $tasksOn = $this->tasksReadable($user);
        abort_if($lines === [] && ! $tasksOn, 403, __('You do not have permission for tickets or tasks.'));

        $prefs = array_replace(['view' => 'table', 'columns' => array_keys(self::COLUMNS), 'saved' => [], 'filter' => 'mine', 'filters' => null], (array) $user->preference('taskboard', []));
        $standard = self::standardFilters();

        // Filters uit de URL > laatst gebruikte filters > standaardfilter
        $filters = $request->has('f') ? $this->parseFilters((array) $request->query('f')) : ($prefs['filters'] ?? $standard['mine']['filters']);
        $selected = $request->query('opgeslagen', $request->has('f') ? null : $prefs['filter']);
        if ($selected && ! $request->has('f')) {
            $filters = $standard[$selected]['filters'] ?? (collect($prefs['saved'])->firstWhere('id', $selected)['filters'] ?? $filters);
        }
        // Filters van vóór de soortkeuze: meldingen en taken
        $filters['kinds'] ??= array_keys(self::KINDS);

        $sort = in_array($request->query('sort'), array_keys(self::COLUMNS), true) ? $request->query('sort') : 'deadline';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $rows = collect();
        if ($lines && in_array('tickets', $filters['kinds'], true)) {
            $query = $this->query($user, $filters, $lines);
            $this->applySort($query, $sort, $dir);
            $bookmarked = Ticket::query()->whereHas('bookmarkedBy', fn ($q) => $q->whereKey($user->id))->pluck('id')->flip();
            $rows = $query->limit(500)->get()->map(fn (Ticket $t) => $this->row($t, $bookmarked->has($t->id)));
        }
        // Taken hebben geen bladwijzers: met "alleen bladwijzers" vallen ze weg
        if ($tasksOn && in_array('tasks', $filters['kinds'], true) && ! $filters['bookmarks']) {
            $tasks = $this->taskQuery($user, $filters)->orderByRaw('end_at asc nulls last')->limit(500)->get()->map(fn (Task $t) => $this->taskRow($t));
            $rows = $this->sortRows($rows->concat($tasks), $sort, $dir)->take(500);
        }

        // Laatste filterkeuze onthouden
        if ($request->has('f') || $request->has('opgeslagen')) {
            $all = $user->preferences ?? [];
            $all['taskboard'] = array_replace($prefs, ['filters' => $filters, 'filter' => $selected]);
            $user->forceFill(['preferences' => $all])->save();
        }

        return Inertia::render('takenbord/index', [
            'rows' => $rows->values(),
            'filters' => $filters,
            'selected' => $selected,
            'sort' => ['key' => $sort, 'dir' => $dir],
            'prefs' => ['view' => $prefs['view'], 'columns' => array_values(array_intersect($prefs['columns'], array_keys(self::COLUMNS)))],
            'saved' => collect($prefs['saved'])->map(fn ($s) => ['id' => $s['id'], 'name' => $s['name']])->values(),
            'standard' => collect($standard)->map(fn ($s, $k) => ['id' => $k, 'name' => $s['name']])->values(),
            'options' => [
                'due' => collect(self::DUE)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
                // Soortkeuze alleen als er meer dan één soort te zien is
                'kinds' => $lines && $tasksOn ? collect(self::KINDS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values() : [],
                'columns' => collect(self::COLUMNS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
                'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
                'assigned' => $this->assignedLabels($filters['assigned']),
            ],
        ]);
    }

    /** Voorbeeldpaneel: Algemeen + Gesprek. */
    public function preview(Request $request, Ticket $ticket): JsonResponse
    {
        abort_unless(in_array($ticket->line, $this->readableLines($request->user()), true), 403);
        $ticket->load(['caller', 'callerLocation', 'callerOrganisation', 'category', 'subcategory', 'status', 'operator', 'operatorGroup', 'actions.author', 'actions.authorPerson']);

        return response()->json([
            'id' => $ticket->id,
            'number' => $ticket->number,
            'subject' => $ticket->subject,
            'caller' => $ticket->caller ? ['id' => $ticket->caller->id, 'name' => $ticket->caller->display_name] : ['id' => null, 'name' => $ticket->caller_name],
            'location' => $ticket->callerLocation?->name ?? $ticket->callerOrganisation?->name,
            'category' => $ticket->category?->name,
            'subcategory' => $ticket->subcategory?->name,
            'deadline' => $ticket->deadline_at?->toIso8601String(),
            'status' => $ticket->status?->name,
            'operator' => trim(($ticket->operator?->name ?? '').($ticket->operatorGroup ? " ({$ticket->operatorGroup->name})" : '')),
            'messages' => $ticket->actions->where('type', '!=', 'system')->sortBy('created_at')->map(fn ($a) => [
                'id' => $a->id,
                'author' => $a->author?->name ?? $a->authorPerson?->display_name ?? __('System'),
                'is_operator' => (bool) $a->author_id,
                'body' => $a->body,
                'internal' => ! $a->visible_to_caller,
                'at' => $a->created_at->toIso8601String(),
            ])->values(),
        ]);
    }

    public function saveFilter(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60'], 'f' => ['required', 'array']]);
        $user = $request->user();
        $prefs = $user->preferences ?? [];
        $id = Str::lower(Str::random(8));
        $prefs['taskboard']['saved'][] = ['id' => $id, 'name' => $data['name'], 'filters' => $this->parseFilters($data['f'])];
        $prefs['taskboard']['filter'] = $id;
        $user->forceFill(['preferences' => $prefs])->save();

        return redirect('/takenbord?opgeslagen='.$id);
    }

    public function deleteFilter(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        $prefs = $user->preferences ?? [];
        $prefs['taskboard']['saved'] = collect($prefs['taskboard']['saved'] ?? [])->reject(fn ($s) => $s['id'] === $id)->values()->all();
        $prefs['taskboard']['filter'] = 'mine';
        $user->forceFill(['preferences' => $prefs])->save();

        return redirect('/takenbord?opgeslagen=mine');
    }

    public function preferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'view' => ['sometimes', Rule::in(['table', 'list'])],
            'columns' => ['sometimes', 'array', 'min:1'],
            'columns.*' => [Rule::in(array_keys(self::COLUMNS))],
        ]);
        $user = $request->user();
        $prefs = $user->preferences ?? [];
        $prefs['taskboard'] = array_replace((array) ($prefs['taskboard'] ?? []), $data);
        $user->forceFill(['preferences' => $prefs])->save();

        return back();
    }

    /* ------------------------------------------------------------------ */

    /** @return list<int> */
    protected function readableLines(User $user): array
    {
        return array_values(array_filter([
            $user->permits('tickets.first_line', 'read') ? 1 : null,
            $user->permits('tickets.second_line', 'read') ? 2 : null,
        ]));
    }

    /** Taken op het takenbord: functie aan en leesrecht. */
    protected function tasksReadable(User $user): bool
    {
        return Modules::enabled('tasks') && $user->permits('tasks.tasks', 'read');
    }

    protected function parseFilters(array $f): array
    {
        $assigned = array_values(array_filter((array) ($f['assigned'] ?? []), fn ($a) => is_string($a) && preg_match('/^(me|groups|u:\d+|g:\d+)$/', $a)));
        $due = array_values(array_intersect((array) ($f['due'] ?? []), array_keys(self::DUE)));

        // Zonder soortkeuze (oude links) beide soorten; geen enkele aangevinkt = niets
        $kinds = array_key_exists('kinds', $f) ? array_values(array_intersect((array) $f['kinds'], array_keys(self::KINDS))) : array_keys(self::KINDS);

        return [
            'kinds' => $kinds,
            'due' => $due,
            'assigned' => $assigned,
            'location' => filled($f['location'] ?? null) ? (int) $f['location'] : null,
            'bookmarks' => filter_var($f['bookmarks'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'open' => filter_var($f['open'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'hide_on_hold' => filter_var($f['hide_on_hold'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    protected function query(User $user, array $f, array $lines): Builder
    {
        $groupIds = $user->operatorGroups()->pluck('operator_groups.id')->all();

        $q = Ticket::query()->whereNull('archived_at')->whereIn('line', $lines)
            ->with(['status:id,name', 'operator:id,name', 'operatorGroup:id,name', 'callerLocation:id,name', 'callerOrganisation:id,name', 'caller:id,first_name,name_prefix,last_name']);

        if ($f['open']) {
            $q->whereNull('completed_at');
        }
        if ($f['hide_on_hold']) {
            $q->where('on_hold', false);
        }
        if ($f['bookmarks']) {
            $q->whereHas('bookmarkedBy', fn ($b) => $b->whereKey($user->id));
        }
        if ($f['location']) {
            $q->where(fn ($l) => $l->where('caller_location_id', $f['location'])->orWhere('location_id', $f['location']));
        }

        $this->applyAssigned($q, $f['assigned'], $user, $groupIds);
        $this->applyDue($q, $f['due'], 'deadline_at');

        return $q;
    }

    /** Taken waarvan de begindatum (uiterlijk vandaag) bereikt is, met dezelfde filters als meldingen. */
    protected function taskQuery(User $user, array $f): Builder
    {
        $groupIds = $user->operatorGroups()->pluck('operator_groups.id')->all();
        $q = Task::query()->whereNull('archived_at')
            ->where(fn ($w) => $w->whereNull('start_at')->orWhere('start_at', '<=', CarbonImmutable::now()->endOfDay()))
            ->with(['status:id,name', 'operator:id,name', 'operatorGroup:id,name', 'taskType:id,name', 'category:id,name', 'subcategory:id,name', 'series:id,subject']);
        if ($f['open']) {
            $q->whereNull('outcome');
        }
        if ($f['location']) {
            $q->whereIn('id', DB::table('task_links')->whereNotNull('task_id')
                ->where('linkable_type', (new Location)->getMorphClass())->where('linkable_id', $f['location'])->select('task_id'));
        }
        $this->applyAssigned($q, $f['assigned'], $user, $groupIds);
        $this->applyDue($q, $f['due'], 'end_at');

        return $q;
    }

    /** Toegewezen aan: mij / mijn groepen / specifieke behandelaars of groepen (OF-verband). */
    protected function applyAssigned(Builder $q, array $assigned, User $user, array $groupIds): void
    {
        if (! $assigned) {
            return;
        }
        $q->where(function ($w) use ($assigned, $user, $groupIds) {
            foreach ($assigned as $a) {
                match (true) {
                    $a === 'me' => $w->orWhere('operator_id', $user->id),
                    $a === 'groups' => $w->orWhere(fn ($g) => $g->whereNull('operator_id')->whereIn('operator_group_id', $groupIds ?: [0])),
                    str_starts_with($a, 'u:') => $w->orWhere('operator_id', (int) substr($a, 2)),
                    str_starts_with($a, 'g:') => $w->orWhere('operator_group_id', (int) substr($a, 2)),
                    default => null,
                };
            }
        });
    }

    /** Streefdatum (bij taken de einddatum): alle categorieën aangevinkt = geen beperking. */
    protected function applyDue(Builder $q, array $due, string $col): void
    {
        $now = CarbonImmutable::now();
        if ($due && count($due) < count(self::DUE)) {
            $ranges = [
                'overdue' => [null, $now],
                'today' => [$now, $now->endOfDay()],
                'tomorrow' => [$now->addDay()->startOfDay(), $now->addDay()->endOfDay()],
                'this_week' => [$now->addDays(2)->startOfDay(), $now->endOfWeek()],
                'next_week' => [$now->addWeek()->startOfWeek(), $now->addWeek()->endOfWeek()],
                'later' => [$now->addWeeks(2)->startOfWeek(), null],
            ];
            $q->where(function ($w) use ($due, $ranges, $col) {
                foreach ($due as $d) {
                    if ($d === 'none') {
                        $w->orWhereNull($col);

                        continue;
                    }
                    [$from, $to] = $ranges[$d];
                    $w->orWhere(fn ($r) => $r->when($from, fn ($x) => $x->where($col, '>=', $from))->when($to, fn ($x) => $x->where($col, '<', $d === 'overdue' ? $to : $to->addSecond()))->whereNotNull($col));
                }
            });
        } elseif (! $due) {
            $q->whereRaw('false');
        }
    }

    /** Meldingen en taken samen sorteren op de gekozen kolom (leeg onderaan). */
    protected function sortRows(Collection $rows, string $sort, string $dir): Collection
    {
        $key = in_array($sort, array_keys(self::COLUMNS), true) ? $sort : 'deadline';

        return $rows->sort(function ($a, $b) use ($key, $dir) {
            $x = $a[$key] ?? null;
            $y = $b[$key] ?? null;
            if ($x === null || $x === '' || $y === null || $y === '') {
                return ($x === null || $x === '') <=> ($y === null || $y === '');
            }
            $c = $key === 'deadline' ? strcmp((string) $x, (string) $y) : strnatcasecmp((string) $x, (string) $y);

            return $dir === 'desc' ? -$c : $c;
        })->values();
    }

    protected function applySort(Builder $q, string $sort, string $dir): void
    {
        match ($sort) {
            'number' => $q->orderBy('number', $dir),
            'type' => $q->orderBy('line', $dir),
            'subject' => $q->orderBy('subject', $dir),
            'status' => $q->orderBy(\DB::table('lookup_values')->select('name')->whereColumn('lookup_values.id', 'tickets.status_id'), $dir),
            'assigned' => $q->orderBy(\DB::table('users')->select('name')->whereColumn('users.id', 'tickets.operator_id'), $dir),
            'deadline' => $q->orderByRaw('deadline_at '.$dir.' nulls last'),
            default => $q->orderBy('id', $dir),
        };
    }

    protected function row(Ticket $t, bool $bookmarked): array
    {
        return [
            'key' => 't'.$t->id,
            'kind' => 'ticket',
            'id' => $t->id,
            'number' => $t->number,
            'line' => $t->line,
            'type' => $t->line === 2 ? __('Second-line ticket') : __('First-line ticket'),
            'subject' => $t->subject,
            'location' => $t->callerLocation?->name ?? $t->callerOrganisation?->name,
            'caller' => $t->caller?->display_name ?? $t->caller_name,
            'status' => $t->status?->name,
            'assigned' => $t->operator?->name ?? $t->operatorGroup?->name,
            'assigned_initials' => collect(preg_split('/\s+/', trim($t->operator?->name ?? $t->operatorGroup?->name ?? '')))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode(''),
            'deadline' => $t->deadline_at?->toIso8601String(),
            'on_hold' => (bool) $t->on_hold,
            'completed' => (bool) $t->completed_at,
            'bookmarked' => $bookmarked,
        ];
    }

    /** Taak als rij, met de gegevens voor het voorbeeldpaneel (geen extra verzoek nodig). */
    protected function taskRow(Task $t): array
    {
        $assigned = $t->operator?->name ?? $t->operatorGroup?->name ?? '';

        return [
            'key' => 'k'.$t->id,
            'kind' => 'task',
            'id' => $t->id,
            'number' => $t->number,
            'line' => 0,
            'type' => __('Task'),
            'subject' => $t->subject,
            'location' => null,
            'caller' => null,
            'status' => $t->status?->name,
            'assigned' => $assigned ?: null,
            'assigned_initials' => collect(preg_split('/\s+/', trim($assigned)))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode(''),
            'deadline' => $t->end_at?->toIso8601String(),
            'on_hold' => false,
            'completed' => (bool) $t->outcome,
            'bookmarked' => false,
            'task' => [
                'type' => $t->taskType?->name,
                'category' => $t->category?->name,
                'subcategory' => $t->subcategory?->name,
                'start' => $t->start_at?->toIso8601String(),
                'operator' => trim(($t->operator?->name ?? '').($t->operatorGroup ? " ({$t->operatorGroup->name})" : '')),
                'outcome' => $t->outcome && isset(Task::OUTCOMES[$t->outcome]) ? __(Task::OUTCOMES[$t->outcome]) : null,
                'series' => $t->series?->subject,
                'description' => $t->description,
            ],
        ];
    }

    /** Labels voor de gekozen "toegewezen aan"-waarden. */
    protected function assignedLabels(array $assigned): array
    {
        $users = User::whereIn('id', collect($assigned)->filter(fn ($a) => str_starts_with($a, 'u:'))->map(fn ($a) => (int) substr($a, 2)))->pluck('name', 'id');
        $groups = OperatorGroup::whereIn('id', collect($assigned)->filter(fn ($a) => str_starts_with($a, 'g:'))->map(fn ($a) => (int) substr($a, 2)))->pluck('name', 'id');

        return collect($assigned)->map(fn ($a) => ['value' => $a, 'label' => match (true) {
            $a === 'me' => __('Me'),
            $a === 'groups' => __('My groups'),
            str_starts_with($a, 'u:') => $users[(int) substr($a, 2)] ?? $a,
            default => $groups[(int) substr($a, 2)] ?? $a,
        }])->values()->all();
    }
}
