<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\Task;
use App\Models\TaskSeries;
use App\Models\User;
use App\Resources\TaskSeriesResource;
use App\Services\TaskSeriesService;
use App\Services\TaskService;
use App\Support\AuditLogQuery;
use App\Support\Mentions;
use App\Support\Modules;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Kaart Taak (operationele activiteit): aanmaken, bekijken, opslaan (met actie en bestede tijd), afronden met
 * Gereed / Overgeslagen / Afwijking, koppelingen (meldingen, locaties; objecten via AssetLinkController), bijlagen.
 * Overzicht en archiveren gaan via de generieke routes (TaskResource).
 */
class TaskController extends Controller
{
    public function __construct(protected TaskService $service) {}

    protected function can(Request $request, string $action, string $item = 'tasks.tasks'): void
    {
        abort_unless($request->user()->permits($item, $action), 403, __('You do not have permission for tasks.'));
    }

    public function create(Request $request): Response
    {
        $this->can($request, 'create');
        $s = TaskService::settings();
        $start = $request->filled('start') ? CarbonImmutable::parse((string) $request->query('start')) : now()->addHour()->startOfHour();
        $user = $request->user();
        $values = array_merge($this->blank(), [
            'start_at' => $start->format('Y-m-d\TH:i'), 'end_at' => $start->addMinutes($s['default_duration'])->format('Y-m-d\TH:i'),
            'status_id' => TaskService::defaultStatus(),
            // Takenbehandelaar: zelf vooraf invullen met je eerste takengroep
            'operator_group_id' => $user->operatorGroups()->whereJsonContains('tasks', 'tasks')->orderBy('name')->value('operator_groups.id'),
            'operator_id' => in_array('tasks', $user->tasks ?? [], true) ? $user->id : null,
            '_asset' => $request->integer('object') ?: null,
        ]);

        return $this->card($request, null, $values);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->can($request, 'create');
        $data = $this->validated($request, null);
        $task = $this->service->save(new Task, $data, $request->user());
        if (($asset = $request->integer('_asset')) && Asset::query()->whereKey($asset)->exists()) {
            $task->linkedAssets()->syncWithoutDetaching([$asset => ['created_at' => now()]]);
            $task->logSystem(__('Object linked: :numbers', ['numbers' => Asset::query()->whereKey($asset)->value('number')]), $request->user()->id);
        }

        return redirect('/taken/'.$task->id)->with('replaced_tab', '/taken/nieuw');
    }

    public function show(Request $request, Task $task): Response
    {
        $this->can($request, 'read');
        $v = $this->blank();
        foreach (TaskService::FIELDS as $f) {
            $v[$f] = $task->{$f};
        }
        $v['start_at'] = $task->start_at?->format('Y-m-d\TH:i');
        $v['end_at'] = $task->end_at?->format('Y-m-d\TH:i');
        $v['outcome'] = $task->outcome;
        $v['outcome_reason'] = (string) $task->outcome_reason;
        $v['description'] = (string) $task->description;

        return $this->card($request, $task, $v);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->can($request, 'write');
        $this->abortIfArchived($task);
        $data = $this->validated($request, $task);
        $s = TaskService::settings();
        // Bestede tijd verplicht bij afronden of statuswijziging (Instellingen → Taken → Bestede tijd)
        $completing = ! empty($data['outcome']) && ! $task->outcome;
        $status = array_key_exists('status_id', $data) && (int) ($data['status_id'] ?? 0) !== (int) ($task->status_id ?? 0);
        if ($s['time_registration'] && $s['time_required'] && empty($data['time_spent'])
            && (($s['time_ask_complete'] && $completing) || ($s['time_ask_status'] && $status))) {
            throw ValidationException::withMessages(['time_spent' => __('Enter the time spent.')]);
        }
        $this->service->save($task, $data, $request->user());

        return back();
    }

    /** Koppelen met meldingen of locaties. */
    public function link(Request $request, Task $task, string $type): RedirectResponse
    {
        $this->can($request, 'write');
        [, $table] = TaskService::LINK_TYPES[$type] ?? abort(404);
        $ids = $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer', "exists:{$table},id"]])['ids'];
        $this->service->link($task, $type, $ids, $request->user());

        return back();
    }

    public function unlink(Request $request, Task $task, string $type, int $id): RedirectResponse
    {
        $this->can($request, 'write');
        abort_unless(isset(TaskService::LINK_TYPES[$type]), 404);
        $this->service->unlink($task, $type, $id, $request->user());

        return back();
    }

    /* ------------------------------------------------------------------ Bijlagen */

    public function storeAttachments(Request $request, Task $task): RedirectResponse
    {
        $this->can($request, 'write');
        $this->abortIfArchived($task);
        $request->validate(['files' => ['required', 'array', 'max:20'], 'files.*' => ['file', 'max:'.AttachmentController::MAX_KB]],
            ['files.*.max' => __('A file may be at most 25 MB.')]);
        foreach ($request->file('files') as $file) {
            $ext = Str::lower($file->getClientOriginalExtension());
            if (in_array($ext, AttachmentController::BLOCKED, true)) {
                throw ValidationException::withMessages(['files' => __('Files of type .:ext are not allowed.', ['ext' => $ext])]);
            }
            $name = Str::limit(trim(preg_replace('/[\x00-\x1F\/\\\\]/', '', $file->getClientOriginalName())) ?: __('attachment'), 200, '');
            $path = $file->storeAs("attachments/tasks/{$task->id}", Str::uuid().($ext ? ".{$ext}" : ''), 'local');
            $task->attachments()->create(['name' => $name, 'path' => $path, 'mime' => $file->getMimeType(), 'size' => $file->getSize(),
                'visible_to_caller' => false, 'uploaded_by' => $request->user()->id]);
            $task->logSystem(__('Attachment added: :name', ['name' => $name]), $request->user()->id);
        }
        $task->touch();

        return back();
    }

    public function showAttachment(Request $request, Attachment $attachment): HttpResponse
    {
        $this->taskOf($attachment);
        $this->can($request, 'read');

        return KnowledgeAttachmentController::send($request, $attachment);
    }

    public function destroyAttachment(Request $request, Attachment $attachment): RedirectResponse
    {
        $task = $this->taskOf($attachment);
        $this->can($request, 'write');
        $this->abortIfArchived($task);
        Storage::disk('local')->delete((string) $attachment->path);
        $attachment->delete();
        $task->logSystem(__('Attachment deleted: :name', ['name' => $attachment->name]), $request->user()->id);

        return back();
    }

    protected function taskOf(Attachment $attachment): Task
    {
        $owner = $attachment->attachable;
        abort_unless($owner instanceof Task, 404);

        return $owner;
    }

    /* ------------------------------------------------------------------ Reeksen */

    /** Reeks activeren: vanaf nu taken vooruit aanmaken. */
    public function activateSeries(Request $request, TaskSeries $series, TaskSeriesService $service): RedirectResponse
    {
        $this->can($request, 'write', 'tasks.series');
        abort_if((bool) $series->archived_at, 422, __('This task series is archived.'));
        $n = $service->activate($series, $request->user());

        return back()->with('notice', ['title' => __('Task series activated'), 'message' => trans_choice('1 task has been created.|:count tasks have been created.', $n)]);
    }

    /** Vóór opslaan van een actieve reeks: vraag met het aantal toekomstige taken dat verandert (of geen vraag). */
    public function previewSeries(Request $request, TaskSeries $series, TaskSeriesService $service): JsonResponse
    {
        $this->can($request, 'write', 'tasks.series');
        $r = new TaskSeriesResource;
        $data = $r->normalize($request->only($r->fillable()));
        $p = $service->preview($series, $r->changedFields($series, $data), $data['end_date'] ?? null);
        $n = $p['count'];
        $message = ! $n ? null : match ($p['action']) {
            'reschedule' => trans_choice('The recurrence pattern has changed. 1 future task that has not started yet will be rescheduled according to the new pattern. Completed and started tasks stay.|The recurrence pattern has changed. :count future tasks that have not started yet will be rescheduled according to the new pattern. Completed and started tasks stay.', $n),
            'trim' => trans_choice('1 future task after the new end date will lapse.|:count future tasks after the new end date will lapse.', $n),
            'update' => trans_choice('1 future task that has not started yet will be updated according to the changed template. Completed and started tasks stay as they are.|:count future tasks that have not started yet will be updated according to the changed template. Completed and started tasks stay as they are.', $n),
            default => null,
        };

        return response()->json(['message' => $message, 'count' => $n]);
    }

    /* ------------------------------------------------------------------ Hulpfuncties */

    protected function blank(): array
    {
        return ['subject' => '', 'task_type_id' => null, 'category_id' => null, 'subcategory_id' => null, 'start_at' => null, 'end_at' => null,
            'operator_group_id' => null, 'operator_id' => null, 'status_id' => null, 'description' => '',
            'outcome' => null, 'outcome_reason' => '', 'action' => '', 'time_spent' => 0, 'time_reason' => '', 'time_reason_id' => null];
    }

    protected function validated(Request $request, ?Task $task): array
    {
        $lookup = fn (string $list) => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', $list)];
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:200000'],
            'task_type_id' => $lookup('task_types'), 'status_id' => $lookup('task_statuses'),
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')], 'subcategory_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'start_at' => ['nullable', 'date'], 'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'operator_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'operator_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'outcome' => ['nullable', Rule::in(array_keys(Task::OUTCOMES))], 'outcome_reason' => ['nullable', 'string', 'max:2000'],
            'action' => ['nullable', 'string', 'max:200000'],
            'time_spent' => ['nullable', 'integer', 'min:0', 'max:100000'], 'time_reason' => ['nullable', 'string', 'max:255'],
            'time_reason_id' => $lookup('time_reasons'),
        ], ['subject.required' => __('Enter a brief description.'), 'end_at.after_or_equal' => __('The end date is before the start date.')]);

        // Alleen takenbehandelaars en -groepen kiesbaar (de huidige waarde mag blijven staan)
        if (($g = $data['operator_group_id'] ?? null) && $g !== $task?->operator_group_id && ! Task::groupsQuery()->whereKey($g)->exists()) {
            throw ValidationException::withMessages(['operator_group_id' => __('This operator group does not have the Task operator role.')]);
        }
        if (($u = $data['operator_id'] ?? null) && $u !== $task?->operator_id && ! Task::operatorsQuery()->whereKey($u)->exists()) {
            throw ValidationException::withMessages(['operator_id' => __('This operator does not have the Task operator role.')]);
        }

        return $data;
    }

    protected function options(?Task $task): array
    {
        $opt = fn (string $list) => LookupValue::query()->list($list)->active()->get(['id', 'name'])->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all();
        $operators = Task::operatorsQuery()->orWhereKey($task?->operator_id ?? 0)->with('person:id,number')->orderBy('name')->get(['users.id', 'users.name', 'users.person_id']);
        $operatorIds = $operators->pluck('id')->all();

        return [
            'types' => $opt('task_types'), 'statuses' => $opt('task_statuses'), 'time_reasons' => $opt('time_reasons'),
            'categories' => Category::query()->whereNull('parent_id')->active()->orderBy('position')->orderBy('name')->with(['children' => fn ($q) => $q->active()])->get()
                ->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'children' => $c->children->map(fn ($x) => ['value' => $x->id, 'label' => $x->name])]),
            'groups' => Task::groupsQuery()->orWhereKey($task?->operator_group_id ?? 0)->orderBy('name')
                ->with(['operators' => fn ($q) => $q->active()->orderBy('name')])->get()
                ->map(fn ($g) => ['value' => $g->id, 'label' => $g->name,
                    'operators' => $g->operators->filter(fn (User $u) => in_array($u->id, $operatorIds, true))->map(fn ($u) => ['value' => $u->id, 'label' => $u->name])->values()]),
            'operators' => $operators->map(fn ($u) => ['value' => $u->id, 'label' => $u->name, 'code' => $u->person?->number])->values(),
        ];
    }

    protected function card(Request $request, ?Task $t, array $values): Response
    {
        $user = $request->user();
        $t?->load(['series:id,subject,activated_at', 'completedBy:id,name', 'creator:id,name']);
        $s = TaskService::settings();

        return Inertia::render('taken/card', [
            'task' => $t ? [
                'id' => $t->id, 'number' => $t->number, 'done' => $t->isDone(), 'archived' => $t->archived_at?->format('d-m-Y H:i'),
                'archive_reason' => $t->archiveReasonName(), 'state' => $t->stateLabel(), 'overdue' => $t->isOverdue(),
                'timeline' => $tl = $this->timeline($t), 'links' => (object) Mentions::autoLinks(collect($tl)->pluck('body')),
                'objects' => Modules::enabled('assets') ? $t->linkedAssetRows() : [],
                'link_cards' => TaskService::linkRows($t),
                'attachments' => $t->attachments->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'size' => $a->size, 'url' => "/taken/bijlagen/{$a->id}",
                    'viewable' => (bool) preg_match('#^(image/(png|jpe?g|gif|webp)|application/pdf)$#', (string) $a->mime)])->values()->all(),
                'time_total' => $t->timeSpent(),
                'series' => $t->series ? ['id' => $t->series->id, 'subject' => $t->series->subject] : null,
                'completed' => $t->completed_at ? ($t->completedBy ? __(':date by :name', ['date' => $t->completed_at->format('d-m-Y H:i'), 'name' => $t->completedBy->name]) : $t->completed_at->format('d-m-Y H:i')) : null,
                'created' => $t->creator ? __(':date by :name', ['date' => $t->created_at->format('d-m-Y H:i'), 'name' => $t->creator->name]) : $t->created_at->format('d-m-Y H:i'), 'updated' => $t->updated_at->format('d-m-Y H:i'),
            ] : null,
            'values' => $values,
            'options' => $this->options($t),
            'settings' => $s,
            // Geschiedenis (auditlog), pas bij openen van het tabblad
            'history' => Inertia::optional(fn () => $t ? AuditLogQuery::query(AuditLogQuery::filters(['kaart' => 'Task:'.$t->id]))
                ->latest('id')->limit(300)->get()->map(fn ($l) => AuditLogQuery::row($l))->all() : []),
            'can' => [
                'write' => $user->permits('tasks.tasks', $t ? 'write' : 'create') && ! $t?->archived_at,
                'archive' => $user->permits('tasks.tasks', 'archive'),
                'create' => $user->permits('tasks.tasks', 'create'),
                'series' => $user->permits('tasks.series', 'create'),
                'series_read' => $user->permits('tasks.series', 'read'),
                'ticket1' => $user->permits('tickets.first_line', 'create'),
                'ticket2' => $user->permits('tickets.second_line', 'create'),
                'assets' => Modules::enabled('assets'),
            ],
        ]);
    }

    /** Tijdlijn met de bestede tijd per actie. */
    protected function timeline(Task $t): array
    {
        $times = $t->cardActions()->whereNotNull('time_spent_minutes')->with('timeReason:id,name')->get(['id', 'time_spent_minutes', 'time_reason', 'time_reason_id'])->keyBy('id');

        return collect($t->timeline())->map(function ($e) use ($times) {
            if ($x = $times->get($e['id'])) {
                $e['time'] = (int) $x->time_spent_minutes;
                $e['time_reason'] = trim(($x->timeReason?->name ?? '').($x->time_reason ? ($x->timeReason ? ': ' : '').$x->time_reason : '')) ?: null;
            }

            return $e;
        })->all();
    }
}
