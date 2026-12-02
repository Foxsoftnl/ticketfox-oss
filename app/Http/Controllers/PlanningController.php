<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DaySchedule;
use App\Models\OperatorGroup;
use App\Models\RosterDay;
use App\Models\RosterPattern;
use App\Models\Setting;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Resources\DayScheduleResource;
use App\Services\TaskService;
use App\Services\TicketService;
use App\Support\BusinessTime;
use App\Support\Modules;
use App\Support\SettingsSchema;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Planbord: per behandelaarsgroep de behandelaars, per dag hun dagindeling (rooster),
 * afspraken en taken (open meldingen op streefdatum). Links het dispatch-panel met niet-toegewezen meldingen.
 */
class PlanningController extends Controller
{
    public const DEFAULTS = [
        'default_segments' => [],
        'default_weekdays' => [1, 2, 3, 4, 5],
        // Leeg = de werktijden uit Instellingen → Land en taal (openingstijden)
        'visible_from' => null,
        'visible_to' => null,
        'show_completed' => false,
        'show_service_windows' => true,
    ];

    /** Servicewindows die op een dag gelden (Instellingen → Servicewindow-beheer, alleen "Standaard"). @return list<array{name: string, from: string, to: string}> */
    public static function serviceWindowsFor(CarbonImmutable $day, array $windows): array
    {
        return collect($windows)
            ->filter(fn ($w) => ! empty($w['default']) && in_array((string) $day->dayOfWeekIso, array_map('strval', (array) ($w['days'] ?? [])), true)
                && filled($w['from'] ?? null) && filled($w['to'] ?? null))
            ->map(fn ($w) => ['name' => (string) ($w['name'] ?? __('Service window')), 'from' => $w['from'], 'to' => $w['to']])
            ->values()->all();
    }

    public static function settings(): array
    {
        $s = array_replace(self::DEFAULTS, (array) Setting::get('planning.general', []));
        // Zichtbare tijd volgt standaard het servicewindow (openingstijden), zodat een dienst van begin tot eind de
        // hele cel vult. Geen standaard-servicewindow: de werktijden uit Land en taal.
        [$from, $to] = self::openingHours();
        $s['visible_from'] = $s['visible_from'] ?: $from;
        $s['visible_to'] = $s['visible_to'] ?: $to;

        return $s;
    }

    /** Openingstijden voor het planbord: vroegste begin en laatste eind van de standaard-servicewindows. @return array{0: string, 1: string} */
    public static function openingHours(): array
    {
        $windows = collect((array) (SettingsSchema::values('servicewindows')['windows'] ?? []))
            ->filter(fn ($w) => ! empty($w['default']) && filled($w['from'] ?? null) && filled($w['to'] ?? null));
        if ($windows->isNotEmpty()) {
            return [substr((string) $windows->min('from'), 0, 5), substr((string) $windows->max('to'), 0, 5)];
        }
        $work = BusinessTime::config();

        return [$work['start'], $work['end']];
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->permits('planning.board', 'read'), 403, __('You do not have permission for the planner.'));

        $settings = self::settings();
        $windows = (array) (SettingsSchema::values('servicewindows')['windows'] ?? []);
        $prefs = array_replace([
            'days' => 7,
            'from' => $settings['visible_from'],
            'to' => $settings['visible_to'],
            'show' => ['tasks' => true, 'appointments' => true, 'availability' => true],
            'collapsed' => [],
            'dispatch' => false,
            'groups' => [],
        ], (array) $user->preference('planning', []));

        $days = (int) $request->integer('dagen', (int) $prefs['days']);
        $days = in_array($days, [1, 5, 7], true) ? $days : 7;
        $date = CarbonImmutable::parse($request->query('datum') ?: today())->startOfDay();
        $start = $days === 1 ? $date : $date->startOfWeek();
        $end = $start->addDays($days - 1)->endOfDay();
        $dates = collect(range(0, $days - 1))->map(fn ($i) => $start->addDays($i));

        // Groepen met de taak "Zichtbaar op planbord" (optioneel gefilterd op voorkeur)
        $groups = OperatorGroup::query()->active()->whereJsonContains('tasks', 'planning')
            ->when($prefs['groups'], fn ($q) => $q->whereIn('id', $prefs['groups']))
            ->orderBy('name')
            ->with(['operators' => fn ($q) => $q->whereNull('users.archived_at')->orderBy('name')])
            ->get();

        $operatorIds = $groups->flatMap(fn ($g) => $g->operators->pluck('id'))->unique()->values();
        $groupIds = $groups->pluck('id');

        $roster = RosterDay::query()->whereIn('user_id', $operatorIds)->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()->groupBy('user_id')->map(fn ($r) => $r->keyBy(fn ($d) => $d->date->toDateString()));

        $appointments = Appointment::query()->active()->whereIn('user_id', $operatorIds)
            ->where('starts_at', '<=', $end)->where('ends_at', '>=', $start)
            ->with(['ticket:id,number,subject', 'person', 'location:id,name', 'room:id,name'])->orderBy('starts_at')->get()->groupBy('user_id');

        // Taken: open meldingen van deze behandelaars of (zonder behandelaar) van deze groepen
        $taskQuery = Ticket::query()->whereNull('archived_at')
            ->where(fn ($q) => $q->whereIn('operator_id', $operatorIds)->orWhere(fn ($q) => $q->whereNull('operator_id')->whereIn('operator_group_id', $groupIds)))
            ->when(! $settings['show_completed'], fn ($q) => $q->whereNull('completed_at'));
        $taskData = fn (Ticket $t) => [
            'id' => $t->id,
            'number' => $t->number,
            'subject' => $t->subject,
            'line' => $t->line,
            'deadline' => $t->deadline_at?->toIso8601String(),
            'completed' => (bool) $t->completed_at,
            'caller' => $t->caller?->display_name ?? $t->caller_name,
            'organisation' => $t->callerOrganisation?->name,
        ];
        // Elk item: het moment waarop het op het bord staat (melding: streefdatum, taak: begindatum) en de gegevens
        $tasks = (clone $taskQuery)->with(['caller:id,first_name,name_prefix,last_name', 'callerOrganisation:id,name'])
            ->get(['id', 'number', 'subject', 'line', 'deadline_at', 'operator_id', 'operator_group_id', 'completed_at', 'caller_id', 'caller_name', 'caller_organisation_id'])
            ->map(fn (Ticket $t) => ['at' => $t->deadline_at, 'operator_id' => $t->operator_id, 'operator_group_id' => $t->operator_group_id, 'data' => $taskData($t)]);

        // Taken (functie Taken): open taken van deze behandelaars of (zonder behandelaar) van deze groepen, op hun begindatum
        if (Modules::enabled('tasks') && $user->permits('tasks.tasks', 'read')) {
            $tasks = $tasks->concat(Task::query()->whereNull('archived_at')
                ->where(fn ($q) => $q->whereIn('operator_id', $operatorIds)->orWhere(fn ($q) => $q->whereNull('operator_id')->whereIn('operator_group_id', $groupIds)))
                ->when(! $settings['show_completed'], fn ($q) => $q->whereNull('outcome'))
                ->with(['taskType:id,name'])->get()
                ->map(fn (Task $t) => ['at' => $t->start_at, 'operator_id' => $t->operator_id, 'operator_group_id' => $t->operator_group_id, 'data' => self::taskItem($t)]));
        }

        /** Taken in drie bakjes buiten het venster + per dag binnen het venster. */
        $bucket = function (Collection $list) use ($start, $end) {
            $weekBefore = $start->subDays(7);
            $data = fn (Collection $l) => $l->sortBy(fn ($t) => $t['at']?->getTimestamp() ?? 0)->map(fn ($t) => $t['data'])->values();
            $overdueOld = $list->filter(fn ($t) => $t['at'] && $t['at']->lt($weekBefore));
            $overdueRecent = $list->filter(fn ($t) => $t['at'] && $t['at']->gte($weekBefore) && $t['at']->lt($start));
            $none = $list->filter(fn ($t) => ! $t['at']);
            $later = $list->filter(fn ($t) => $t['at'] && $t['at']->gt($end));
            $inRange = $list->filter(fn ($t) => $t['at'] && $t['at']->between($start, $end))
                ->groupBy(fn ($t) => $t['at']->toDateString())
                ->map(fn ($l) => $data($l));

            return [
                'counters' => [
                    'overdue_old' => $data($overdueOld),
                    'overdue_recent' => $data($overdueRecent),
                    'none' => $data($none),
                    'later' => $data($later),
                ],
                'tasks' => $inRange,
            ];
        };

        $defaultSegments = $settings['default_segments'];
        // Volgorde: uitzondering op die dag → blokrooster van de behandelaar → standaardweek
        $patterns = RosterPattern::query()->whereIn('user_id', $operatorIds)->get()->keyBy('user_id');
        $scheduleSegments = DaySchedule::query()->get(['id', 'segments'])->keyBy('id');
        $segmentsFor = function (int $userId, CarbonImmutable $d) use ($roster, $defaultSegments, $settings, $patterns, $scheduleSegments) {
            $r = $roster[$userId][$d->toDateString()] ?? null;
            if ($r) {
                return ['segments' => $r->segments ?? [], 'schedule_id' => $r->day_schedule_id, 'default' => false, 'exception' => isset($patterns[$userId])];
            }
            if ($p = $patterns[$userId] ?? null) {
                $id = $p->scheduleFor($d);

                return ['segments' => $id ? ($scheduleSegments[$id]->segments ?? []) : [], 'schedule_id' => $id, 'default' => true, 'week' => $p->weekOf($d)];
            }
            $default = in_array($d->dayOfWeekIso, array_map('intval', $settings['default_weekdays']), true);

            return ['segments' => $default ? $defaultSegments : [], 'schedule_id' => null, 'default' => true];
        };

        $byOperator = $tasks->filter(fn ($t) => $t['operator_id'])->groupBy('operator_id');
        $byGroup = $tasks->filter(fn ($t) => ! $t['operator_id'])->groupBy('operator_group_id');

        $groupData = $groups->map(function (OperatorGroup $g) use ($dates, $byOperator, $byGroup, $bucket, $segmentsFor, $appointments) {
            $unassigned = $bucket($byGroup[$g->id] ?? collect());

            return [
                'id' => $g->id,
                'name' => $g->name,
                'unassigned' => $unassigned,
                'operators' => $g->operators->map(function (User $u) use ($dates, $byOperator, $bucket, $segmentsFor, $appointments) {
                    $b = $bucket($byOperator[$u->id] ?? collect());

                    return [
                        'id' => $u->id,
                        'name' => $u->name,
                        'is_admin' => $u->isSaasAdmin(),
                        'counters' => $b['counters'],
                        'days' => $dates->mapWithKeys(fn ($d) => [$d->toDateString() => $segmentsFor($u->id, $d) + [
                            'tasks' => $b['tasks'][$d->toDateString()] ?? [],
                        ]])->all(),
                        'appointments' => ($appointments[$u->id] ?? collect())->map(fn (Appointment $a) => [
                            'id' => $a->id,
                            'number' => $a->number,
                            'title' => $a->title,
                            'description' => $a->description,
                            'start' => $a->starts_at->toIso8601String(),
                            'end' => $a->ends_at->toIso8601String(),
                            'ticket' => $a->ticket ? ['id' => $a->ticket->id, 'number' => $a->ticket->number, 'subject' => $a->ticket->subject] : null,
                            'person' => $a->person ? ['id' => $a->person->id, 'name' => $a->person->display_name] : null,
                            'place' => trim(($a->room?->name ? $a->room->name.' · ' : '').($a->location?->name ?? '')) ?: null,
                        ])->values(),
                    ];
                })->values(),
            ];
        })->values();

        // Dispatch-panel: open meldingen zonder behandelaar
        $dispatchFilter = $request->query('dispatch', 'unassigned');
        $dispatch = Ticket::query()->whereNull('archived_at')->whereNull('completed_at')
            ->when($dispatchFilter === 'unassigned', fn ($q) => $q->whereNull('operator_id'))
            ->when($dispatchFilter === 'no_deadline', fn ($q) => $q->whereNull('deadline_at'))
            ->when($request->integer('dispatch_groep'), fn ($q, $gid) => $q->where('operator_group_id', $gid))
            ->with(['caller:id,first_name,name_prefix,last_name', 'callerOrganisation:id,name', 'operatorGroup:id,name'])
            ->orderByRaw('deadline_at asc nulls last')->limit(100)
            ->get(['id', 'number', 'subject', 'line', 'deadline_at', 'operator_id', 'operator_group_id', 'completed_at', 'caller_id', 'caller_name', 'caller_organisation_id'])
            ->map(fn (Ticket $t) => $taskData($t) + ['group' => $t->operatorGroup?->name]);
        // Taken zonder behandelaar waarvan de begindatum bereikt is
        if (Modules::enabled('tasks') && $user->permits('tasks.tasks', 'read') && $dispatchFilter !== 'no_deadline') {
            $dispatch = $dispatch->concat(Task::query()->due()->whereNull('operator_id')
                ->when($request->integer('dispatch_groep'), fn ($q, $gid) => $q->where('operator_group_id', $gid))
                ->with(['operatorGroup:id,name', 'taskType:id,name'])->orderByRaw('end_at asc nulls last')->limit(100)->get()
                ->map(fn (Task $t) => self::taskItem($t) + ['group' => $t->operatorGroup?->name]))
                ->sortBy(fn ($i) => $i['deadline'] ?? '9999')->values();
        }

        $schedules = DaySchedule::query()->active()->orderBy('name')->with('operatorGroups:id')->get()
            ->map(fn (DaySchedule $s) => ['id' => $s->id, 'name' => $s->name, 'segments' => $s->segments, 'groups' => $s->all_groups ? null : $s->operatorGroups->pluck('id')]);

        return Inertia::render('planbord/index', [
            'range' => [
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'days' => $days,
                'week' => $start->isoWeek(),
                'today' => today()->toDateString(),
                'dates' => $dates->map(fn ($d) => ['date' => $d->toDateString(), 'weekend' => $d->isWeekend(),
                    'windows' => $settings['show_service_windows'] ? self::serviceWindowsFor($d, $windows) : []])->values(),
            ],
            'prefs' => $prefs,
            'groups' => $groupData,
            'allGroups' => OperatorGroup::query()->active()->whereJsonContains('tasks', 'planning')->orderBy('name')->get(['id', 'name']),
            'dispatch' => ['filter' => $dispatchFilter, 'group' => $request->integer('dispatch_groep') ?: null, 'items' => $dispatch],
            'roles' => DayScheduleResource::roleOptions(),
            'schedules' => $schedules,
            'can' => [
                'plan' => $user->permits('planning.board', 'write'),
                'roster' => $user->permits('planning.roster', 'write'),
                'appointments' => $user->permits('planning.appointments', 'create'),
                'settings' => $user->permits('planning.settings', 'read'),
            ],
        ]);
    }

    /** Dienst van één behandelaar op één dag (afspraakkaart: "dienst van die persoon", zoals op het planbord). */
    public function shift(Request $request): JsonResponse
    {
        abort_unless($request->user()->permits('planning.board', 'read') || $request->user()->permits('planning.appointments', 'read'), 403);
        $data = $request->validate(['user' => ['required', 'integer', Rule::exists('users', 'id')], 'datum' => ['required', 'date']]);
        $date = CarbonImmutable::parse($data['datum'])->startOfDay();
        $settings = self::settings();

        $roster = RosterDay::where('user_id', $data['user'])->whereDate('date', $date)->first();
        $pattern = RosterPattern::firstWhere('user_id', $data['user']);
        $source = 'standaard';
        if ($roster) {
            $segments = $roster->segments ?? [];
            $scheduleId = $roster->day_schedule_id;
            $source = 'uitzondering';
        } elseif ($pattern) {
            $scheduleId = $pattern->scheduleFor($date);
            $segments = $scheduleId ? (DaySchedule::find($scheduleId)?->segments ?? []) : [];
            $source = 'blokrooster week '.$pattern->weekOf($date);
        } else {
            $scheduleId = null;
            $segments = in_array($date->dayOfWeekIso, array_map('intval', $settings['default_weekdays']), true) ? $settings['default_segments'] : [];
        }

        return response()->json([
            'date' => $date->toDateString(),
            'segments' => array_values($segments),
            'schedule' => $scheduleId ? DaySchedule::find($scheduleId)?->name : null,
            'source' => $source,
            'roles' => DayScheduleResource::roleOptions(),
        ]);
    }

    /** Blokrooster van een behandelaar ophalen (voor het venster). */
    public function pattern(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()->permits('planning.roster', 'read'), 403);
        $p = RosterPattern::firstWhere('user_id', $user->id);

        return response()->json([
            'user' => ['id' => $user->id, 'name' => $user->name],
            'weeks' => $p?->weeks ?? 4,
            'start_date' => ($p?->start_date ?? now()->startOfWeek())->toDateString(),
            'days' => (object) ($p?->days ?? []),
            'exists' => (bool) $p,
            'current_week' => $p?->weekOf(now()),
            'exceptions' => RosterDay::where('user_id', $user->id)->where('date', '>=', now()->toDateString())->count(),
        ]);
    }

    /** Blokrooster opslaan (of verwijderen). Optioneel: toekomstige uitzonderingen wissen. */
    public function savePattern(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->permits('planning.roster', 'write'), 403);
        if ($request->boolean('remove')) {
            RosterPattern::where('user_id', $user->id)->delete();

            return back();
        }
        $data = $request->validate([
            'weeks' => ['required', 'integer', 'min:1', 'max:8'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'days' => ['array'],
            'days.*' => ['nullable', 'integer', Rule::exists('day_schedules', 'id')],
            'clear_exceptions' => ['boolean'],
        ]);
        $days = collect($data['days'] ?? [])->filter(fn ($v, $k) => $v && preg_match('/^[1-8]-[1-7]$/', (string) $k) && (int) explode('-', $k)[0] <= $data['weeks'])->map(fn ($v) => (int) $v)->all();
        RosterPattern::updateOrCreate(['user_id' => $user->id], [
            'weeks' => $data['weeks'], 'start_date' => CarbonImmutable::parse($data['start_date'])->startOfWeek()->toDateString(), 'days' => $days,
        ]);
        if ($request->boolean('clear_exceptions')) {
            RosterDay::where('user_id', $user->id)->where('date', '>=', now()->toDateString())->delete();
        }

        return back();
    }

    /** Dagindeling toepassen op één of meer behandelaars/dagen (ook "verfkwast"-modus). */
    public function roster(Request $request): RedirectResponse
    {
        abort_unless($request->user()->permits('planning.roster', 'write'), 403);
        $data = $request->validate([
            'cells' => ['required', 'array', 'min:1', 'max:500'],
            'cells.*.user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'cells.*.date' => ['required', 'date_format:Y-m-d'],
            'mode' => ['required', Rule::in(['schedule', 'custom', 'clear', 'default'])],
            'day_schedule_id' => ['required_if:mode,schedule', 'nullable', 'integer', Rule::exists('day_schedules', 'id')],
            'segments' => ['required_if:mode,custom', 'array'],
        ]);

        $segments = match ($data['mode']) {
            'schedule' => DaySchedule::findOrFail($data['day_schedule_id'])->segments,
            'custom' => DayScheduleResource::normalizeSegments($request->validate(DayScheduleResource::segmentRules('segments'))['segments']),
            default => [],
        };

        DB::transaction(function () use ($data, $segments) {
            foreach ($data['cells'] as $cell) {
                if ($data['mode'] === 'default') {
                    RosterDay::where('user_id', $cell['user_id'])->whereDate('date', $cell['date'])->delete();

                    continue;
                }
                RosterDay::updateOrCreate(
                    ['user_id' => $cell['user_id'], 'date' => $cell['date']],
                    ['day_schedule_id' => $data['mode'] === 'schedule' ? $data['day_schedule_id'] : null, 'segments' => $segments],
                );
            }
        });

        return back();
    }

    public function storeAppointment(Request $request): RedirectResponse
    {
        abort_unless($request->user()->permits('planning.appointments', 'create'), 403);
        Appointment::create($this->appointmentData($request) + ['created_by' => $request->user()->id]);

        return back();
    }

    public function updateAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($request->user()->permits('planning.appointments', 'write'), 403);
        $appointment->update($this->appointmentData($request));

        return back();
    }

    /** Afspraak slepen naar een andere behandelaar/dag (duur blijft gelijk; in dagweergave ook de begintijd). */
    public function moveAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($request->user()->permits('planning.appointments', 'write'), 403);
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['nullable', 'date_format:H:i'],
        ]);

        $duration = $appointment->starts_at->diffInMinutes($appointment->ends_at);
        $start = CarbonImmutable::parse($data['date'].' '.($data['start'] ?? $appointment->starts_at->format('H:i')));
        $appointment->update(['user_id' => $data['user_id'], 'starts_at' => $start, 'ends_at' => $start->addMinutes($duration)]);

        return back();
    }

    public function destroyAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($request->user()->permits('planning.appointments', 'delete'), 403);
        $appointment->delete();

        return back();
    }

    protected function appointmentData(Request $request): array
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'ticket_id' => ['nullable', 'integer', Rule::exists('tickets', 'id')],
        ]);

        return $data;
    }

    /**
     * Melding plannen door te slepen: toewijzen aan behandelaar (en/of groep) en streefdatum naar die dag zetten
     * (tijd blijft gelijk; zonder tijd wordt het einde van de werkdag). Loopt via de TicketService (historie, notificaties).
     */
    /** Taak zoals het planbord hem toont (zelfde vorm als een melding, met kind = task). */
    protected static function taskItem(Task $t): array
    {
        return [
            'id' => $t->id,
            'kind' => 'task',
            'number' => $t->number,
            'subject' => $t->subject,
            'line' => 0,
            'deadline' => $t->end_at?->toIso8601String(),
            'start' => $t->start_at?->toIso8601String(),
            'completed' => (bool) $t->outcome,
            'caller' => $t->taskType?->name,
            'organisation' => null,
        ];
    }

    public function plan(Request $request, TicketService $tickets, TaskService $taskService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->permits('planning.board', 'write'), 403);
        if ($request->filled('task_id')) {
            return $this->planTask($request, $taskService);
        }
        $data = $request->validate([
            'ticket_id' => ['required', 'integer', Rule::exists('tickets', 'id')],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $ticket = Ticket::findOrFail($data['ticket_id']);
        $right = $ticket->line === 2 ? 'tickets.second_line' : 'tickets.first_line';
        abort_unless($user->permits($right, 'write'), 403, __('You do not have permission to change this ticket.'));

        $update = [];
        if ($data['group_id'] ?? null) {
            $update['operator_group_id'] = $data['group_id'];
        }
        if (array_key_exists('user_id', $data)) {
            $update['operator_id'] = $data['user_id'];
            if ($data['user_id'] && ! ($data['group_id'] ?? null)) {
                // Behandelaar moet in de groep van de melding zitten; anders de groep overnemen waarin hij gepland is
                $groups = User::find($data['user_id'])->operatorGroups()->pluck('operator_groups.id');
                if (! $groups->contains($ticket->operator_group_id)) {
                    throw ValidationException::withMessages(['user_id' => __('This operator is not in the operator group of the ticket.')]);
                }
            }
        }
        if ($data['date'] ?? null) {
            $time = $ticket->deadline_at?->format('H:i:s') ?? '17:00:00';
            $update['deadline_at'] = $data['date'].' '.$time;
            $update['deadline_manual'] = true;
        }

        $tickets->save($ticket, $update, $user);

        return back();
    }

    /** Taak verslepen: behandelaar(sgroep) en/of dag (begin en einde schuiven mee, tijd en duur blijven). */
    protected function planTask(Request $request, TaskService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Modules::enabled('tasks') && $user->permits('tasks.tasks', 'write'), 403, __('You do not have permission to change this task.'));
        $data = $request->validate([
            'task_id' => ['required', 'integer', Rule::exists('tasks', 'id')],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $task = Task::findOrFail($data['task_id']);
        abort_if((bool) $task->archived_at, 422, __('This task is archived.'));

        $update = [];
        $group = $data['group_id'] ?? null;
        if ($group && $group !== $task->operator_group_id) {
            if (! Task::groupsQuery()->whereKey($group)->exists()) {
                throw ValidationException::withMessages(['group_id' => __('This operator group does not have the Task operator role.')]);
            }
            $update['operator_group_id'] = $group;
        }
        if (array_key_exists('user_id', $data)) {
            if ($data['user_id'] && $data['user_id'] !== $task->operator_id && ! Task::operatorsQuery()->whereKey($data['user_id'])->exists()) {
                throw ValidationException::withMessages(['user_id' => __('This operator does not have the Task operator role.')]);
            }
            if ($data['user_id'] && ! User::find($data['user_id'])->operatorGroups()->whereKey($group ?? $task->operator_group_id)->exists()) {
                throw ValidationException::withMessages(['user_id' => __('This operator is not in the operator group of the task.')]);
            }
            $update['operator_id'] = $data['user_id'];
        }
        if ($date = $data['date'] ?? null) {
            $from = $task->start_at ?? $task->end_at;
            if ($from) {
                $shift = CarbonImmutable::parse($date.' '.$from->format('H:i:s'))->getTimestamp() - $from->getTimestamp();
                $update['start_at'] = $task->start_at?->copy()->addSeconds($shift);
                $update['end_at'] = $task->end_at?->copy()->addSeconds($shift);
            } else {
                $update['start_at'] = CarbonImmutable::parse($date.' 08:00:00');
                $update['end_at'] = CarbonImmutable::parse($date.' 08:00:00')->addMinutes(TaskService::settings()['default_duration']);
            }
        }
        $service->save($task, $update, $user);

        return back();
    }

    /** Weergave-voorkeuren van het planbord (dagen, zichtbare tijd, tonen, ingeklapte groepen, dispatch-panel). */
    public function preferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['sometimes', Rule::in([1, 5, 7])],
            // null = terug naar de standaard (openingstijden / servicewindow)
            'from' => ['sometimes', 'nullable', 'date_format:H:i'],
            'to' => ['sometimes', 'nullable', 'date_format:H:i'],
            'show' => ['sometimes', 'array'],
            'show.*' => ['boolean'],
            'collapsed' => ['sometimes', 'array'],
            'collapsed.*' => ['integer'],
            'dispatch' => ['sometimes', 'boolean'],
            'groups' => ['sometimes', 'array'],
            'groups.*' => ['integer'],
        ]);
        $user = $request->user();
        $prefs = $user->preferences ?? [];
        $prefs['planning'] = array_filter(array_replace((array) ($prefs['planning'] ?? []), $data), fn ($v) => $v !== null);
        $user->forceFill(['preferences' => $prefs])->save();

        return back();
    }
}
