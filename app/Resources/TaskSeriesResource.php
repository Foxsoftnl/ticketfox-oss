<?php

namespace App\Resources;

use App\Models\Category;
use App\Models\LookupValue;
use App\Models\Task;
use App\Models\TaskSeries;
use App\Services\TaskSeriesService;
use App\Services\TaskService;
use App\Support\Html;
use App\Support\Modules;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Takenreeksen ("reeks"): sjabloon van de taak + herhalingspatroon. In voorbereiding → Activeren (knop op de
 * kaart, TaskSeriesController). Na activeren ligt het patroon vast; alleen de einddatum en het sjabloon zijn nog aan te
 * passen (het sjabloon geldt voor taken die nog aangemaakt worden).
 */
class TaskSeriesResource extends Resource
{
    private const MONTHLY = ['monthly', 'quarterly', 'yearly'];

    public static function slug(): string
    {
        return 'takenreeksen';
    }

    public static function model(): string
    {
        return TaskSeries::class;
    }

    public static function permission(): string
    {
        return 'tasks.series';
    }

    public static function singular(): string
    {
        return __('Task series (singular)');
    }

    public static function plural(): string
    {
        return trans_choice('Task series|Task series', 2);
    }

    public static function icon(): string
    {
        return 'task_series';
    }

    public function columns(): array
    {
        return [
            ['key' => 'subject', 'label' => __('Brief description')],
            ['key' => 'schedule', 'label' => __('Schedule')],
            ['key' => 'operator', 'label' => __('Operator')],
            ['key' => 'state', 'label' => __('Status')],
            ['key' => 'next', 'label' => __('Next task')],
        ];
    }

    public function sorts(): array
    {
        return ['subject' => 'subject', 'state' => 'activated_at'];
    }

    public function search(Builder $query, string $term): void
    {
        $query->where('subject', 'ilike', "%{$term}%");
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderBy('subject');
    }

    public function query(): Builder
    {
        return TaskSeries::query()->with(['operator:id,name', 'operatorGroup:id,name']);
    }

    public function row(Model $m): array
    {
        /** @var TaskSeries $m */
        $next = $m->activated_at ? $m->tasks()->open()->where('start_at', '>=', now())->orderBy('start_at')->value('start_at') : null;

        return [
            'subject' => $m->subject, 'schedule' => $m->describe(), 'operator' => $m->operator?->name ?? $m->operatorGroup?->name,
            'state' => $m->stateLabel(), 'next' => $next ? Carbon::parse($next)->format('d-m-Y H:i') : null,
        ];
    }

    public function title(Model $m): string
    {
        return (string) $m->subject;
    }

    public function subtitle(Model $m): ?string
    {
        /** @var TaskSeries $m */
        return $m->exists ? $m->stateLabel().' · '.$m->describe() : null;
    }

    protected static function lookup(string $list): array
    {
        return LookupValue::query()->list($list)->active()->get(['id', 'name'])->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all();
    }

    public function sections(): array
    {
        $cats = Category::query()->active()->orderBy('position')->orderBy('name')->get(['id', 'name', 'parent_id']);
        $monthly = self::MONTHLY;
        $categories = TaskService::settings()['categories'];

        return [
            ['title' => __('Task series (singular)'), 'fields' => [
                self::text('subject', __('Brief description'), ['required' => true, 'autofocus' => true,
                    'help' => __('{maand}, {jaar}, {datum} and {week} are filled in per task with the planned date')]),
            ]],
            ['title' => __('Task template'), 'fields' => [
                ['name' => 'task_type_id', 'label' => __('Task type'), 'type' => 'lookup', 'options' => self::lookup('task_types')],
                ...($categories ? [
                    ['name' => 'category_id', 'label' => __('Category'), 'type' => 'lookup', 'options' => $cats->whereNull('parent_id')->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all()],
                    ['name' => 'subcategory_id', 'label' => __('Subcategory'), 'type' => 'lookup', 'dependsOn' => 'category_id',
                        'options' => $cats->whereNotNull('parent_id')->map(fn ($c) => ['value' => $c->id, 'label' => $c->name, 'parent' => $c->parent_id])->values()->all()],
                ] : []),
                ['name' => 'operator_group_id', 'label' => __('Operator group'), 'type' => 'lookup',
                    'options' => Task::groupsQuery()->orderBy('name')->get(['id', 'name'])->map(fn ($g) => ['value' => $g->id, 'label' => $g->name])->all()],
                ['name' => 'operator_id', 'label' => __('Operator'), 'type' => 'lookup',
                    'options' => Task::operatorsQuery()->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => $u->id, 'label' => $u->name])->all()],
                ['name' => 'status_id', 'label' => __('Status'), 'type' => 'lookup', 'options' => self::lookup('task_statuses')],
                self::text('duration_minutes', __('Duration (minutes)'), ['inputType' => 'number', 'required' => true, 'help' => __('End date of each task = start + duration')]),
                ['name' => 'description', 'label' => __('Task description'), 'type' => 'richtext', 'minHeight' => 110],
            ]],
            ...(Modules::enabled('assets') ? [['title' => __('Objects'), 'existingOnly' => true, 'fields' => [
                ['name' => '_objects', 'label' => __('Objects'), 'type' => 'objects', 'hideLabel' => true, 'base' => '/takenreeksen',
                    'help' => __('Linked to every new task in the series')],
            ]]] : []),
            ['title' => __('Recurrence pattern'), 'side' => 'right', 'fields' => [
                self::select('frequency', __('Repeat'), array_map(fn ($l) => __($l), TaskSeries::FREQUENCIES)),
                self::text('time', __('Time of day'), ['inputType' => 'time', 'required' => true]),
                self::text('start_date', __('Series start date'), ['inputType' => 'date', 'required' => true,
                    'help' => __('For quarterly and yearly, the month of the start date determines the months. If you change the pattern of an active series, future tasks that have not started yet are rescheduled.')]),
                self::text('end_date', __('End date'), ['inputType' => 'date', 'help' => __('Bringing it forward removes future tasks after that date')]),
            ]],
            ['title' => __('Days'), 'side' => 'right', 'showWhen' => ['frequency' => 'weekly'], 'fields' => [
                ['name' => 'weekdays', 'label' => __('On'), 'type' => 'checkboxes',
                    'options' => collect(TaskSeries::WEEKDAYS)->map(fn ($l, $k) => ['value' => (string) $k, 'label' => ucfirst(__($l))])->values()->all()],
            ]],
            ['title' => __('Day in the month'), 'side' => 'right', 'showWhen' => ['frequency' => $monthly], 'fields' => [
                self::select('month_mode', __('On'), ['day' => __('A fixed day of the month'), 'weekday' => __('A weekday in the month')]),
            ]],
            ['title' => __('Fixed day'), 'side' => 'right', 'showWhen' => ['frequency' => $monthly, 'month_mode' => 'day'], 'fields' => [
                self::text('month_day', __('Day of the month'), ['inputType' => 'number', 'help' => __('1 to 31; in a shorter month it becomes the last day')]),
            ]],
            ['title' => __('Weekday in the month'), 'side' => 'right', 'showWhen' => ['frequency' => $monthly, 'month_mode' => 'weekday'], 'fields' => [
                self::select('month_week', __('Which'), array_map(fn ($l) => ucfirst(__($l)), TaskSeries::WEEKS)),
                self::select('month_weekday', __('Weekday'), array_map(fn ($l) => ucfirst(__($l)), TaskSeries::WEEKDAYS)),
            ]],
        ];
    }

    public function virtualFields(): array
    {
        return ['_objects'];
    }

    public function values(Model $m): array
    {
        /** @var TaskSeries $m */
        $v = parent::values($m);
        $v['_record_id'] = $m->getKey();
        $v['weekdays'] = array_map('strval', (array) ($m->weekdays ?? []));
        $v['month_week'] = (string) ($m->month_week ?? 1);
        $v['month_weekday'] = (string) ($m->month_weekday ?? 1);
        $v['start_date'] = $m->start_date?->format('Y-m-d');
        $v['end_date'] = $m->end_date?->format('Y-m-d');
        $v['_objects'] = $m->exists ? $m->linkedAssetRows() : [];

        return $v;
    }

    /** Nieuw, of vanaf een taak: Aanmaken → Terugkerend maken (?taak=ID). */
    public function defaults(): array
    {
        $v = ['frequency' => 'monthly', 'time' => '08:00', 'start_date' => now()->format('Y-m-d'), 'weekdays' => ['1'], 'month_mode' => 'day',
            'month_day' => 1, 'month_week' => '1', 'month_weekday' => '1', 'description' => '', 'status_id' => TaskService::defaultStatus(),
            'duration_minutes' => TaskService::settings()['default_duration'], '_objects' => [], '_from_task' => null];
        // Vanaf een nieuwe (nog niet opgeslagen) taak: Herhalen… geeft de begindatum mee
        if (($start = request()->query('start_date')) && is_string($start) && strtotime($start)) {
            $d = CarbonImmutable::parse($start);
            $v['month_day'] = $d->day;
            $v['weekdays'] = [(string) $d->isoWeekday()];
        }
        $task = ($id = request()->integer('taak')) ? Task::query()->find($id) : null;
        if ($task && request()->user()?->permits('tasks.tasks', 'read')) {
            $start = $task->start_at ?? now();
            $v = array_merge($v, [
                'subject' => $task->subject, 'description' => (string) $task->description, 'task_type_id' => $task->task_type_id,
                'category_id' => $task->category_id, 'subcategory_id' => $task->subcategory_id,
                'operator_group_id' => $task->operator_group_id, 'operator_id' => $task->operator_id, 'status_id' => $task->status_id ?? $v['status_id'],
                'duration_minutes' => $task->start_at && $task->end_at ? max(5, (int) $task->start_at->diffInMinutes($task->end_at)) : $v['duration_minutes'],
                'time' => $start->format('H:i'), 'start_date' => $start->format('Y-m-d'), 'month_day' => $start->day,
                'weekdays' => [(string) $start->isoWeekday()], '_from_task' => $task->id,
            ]);
        }

        return $v;
    }

    public function rules(?Model $model): array
    {
        $lookup = fn (string $list) => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', $list)];

        return [
            'subject' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:200000'],
            'task_type_id' => $lookup('task_types'), 'status_id' => $lookup('task_statuses'),
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')], 'subcategory_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'operator_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'operator_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:100000'],
            'frequency' => ['required', Rule::in(array_keys(TaskSeries::FREQUENCIES))],
            'weekdays' => ['nullable', 'array', 'required_if:frequency,weekly'], 'weekdays.*' => [Rule::in(array_map('strval', array_keys(TaskSeries::WEEKDAYS)))],
            'month_mode' => ['nullable', Rule::in(['day', 'weekday'])],
            'month_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'month_week' => ['nullable', Rule::in(array_map('strval', array_keys(TaskSeries::WEEKS)))],
            'month_weekday' => ['nullable', Rule::in(array_map('strval', array_keys(TaskSeries::WEEKDAYS)))],
            'time' => ['required', 'date_format:H:i'],
            'start_date' => ['required', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            '_from_task' => ['nullable', 'integer', Rule::exists('tasks', 'id')],
        ];
    }

    /** Formulierwaarden zoals ze in de database komen. */
    public function normalize(array $data): array
    {
        $data['weekdays'] = array_values(array_map('intval', (array) ($data['weekdays'] ?? []))) ?: [1];
        $data['month_mode'] = $data['month_mode'] ?? 'day';
        $data['month_day'] = (int) ($data['month_day'] ?? 1) ?: 1;
        $data['month_week'] = (int) ($data['month_week'] ?? 1) ?: 1;
        $data['month_weekday'] = (int) ($data['month_weekday'] ?? 1) ?: 1;
        $data['description'] = Html::isEmpty($data['description'] ?? null) ? null : Html::clean((string) $data['description']);

        return $data;
    }

    /** Velden die met deze formulierwaarden anders worden dan nu. @return list<string> */
    public function changedFields(TaskSeries $model, array $data): array
    {
        $norm = fn ($v) => match (true) {
            $v instanceof \DateTimeInterface => $v->format('Y-m-d'),
            is_array($v) => json_encode(array_values(array_map('intval', $v))),
            $v === null || $v === '' => '',
            default => (string) $v,
        };
        $changed = [];
        foreach ($this->fillable() as $f) {
            if (array_key_exists($f, $data) && $norm($data[$f]) !== $norm($model->getAttribute($f))) {
                $changed[] = $f;
            }
        }

        return $changed;
    }

    public function fill(Model $model, array $data): void
    {
        /** @var TaskSeries $model */
        $data = $this->normalize($data);
        $new = ! $model->exists;
        $changed = $new ? [] : $this->changedFields($model, $data);
        $model->fill(collect($data)->only($this->fillable())->all());
        $model->save();

        // Terugkerend maken vanaf een taak: die taak hoort bij de reeks (zelfde moment wordt dan niet nog eens aangemaakt)
        if ($new && ($taskId = $data['_from_task'] ?? null) && ($task = Task::query()->whereNull('task_series_id')->find($taskId)) && $task->start_at) {
            $task->forceFill(['task_series_id' => $model->id, 'occurrence_at' => $task->start_at->copy()->setTimeFromTimeString($model->time ?: '08:00')])->save();
            $task->logSystem(__('Made recurring: task series :subject', ['subject' => $model->subject]));
            if ($assets = $task->linkedAssets()->pluck('assets.id')->all()) {
                $model->linkedAssets()->syncWithoutDetaching(collect($assets)->mapWithKeys(fn ($a) => [$a => ['created_at' => now()]])->all());
            }
        }

        // Actieve reeks: toekomstige taken opnieuw inplannen of bijwerken (afgeronde en begonnen taken blijven staan)
        if ($model->activated_at) {
            app(TaskSeriesService::class)->applyChanges($model, $changed, request()->user());
        }
    }

    /** Vóór opslaan van een actieve reeks: venster met hoeveel toekomstige taken er veranderen. */
    public function saveCheckUrl(Model $model): ?string
    {
        return $model->activated_at ? '/takenreeksen/'.$model->getKey().'/voorbeeld' : null;
    }

    public function actions(Model $model): array
    {
        /** @var TaskSeries $model */
        return ! $model->activated_at && ! $model->archived_at && request()->user()?->permits(static::permission(), 'write') ? [
            ['label' => __('Activate'), 'icon' => 'task_series', 'url' => "/takenreeksen/{$model->getKey()}/activeren", 'button' => true, 'method' => 'post'],
        ] : [];
    }

    public function createActions(Model $model): array
    {
        return [];
    }

    public function tabs(Model $model): array
    {
        /** @var TaskSeries $model */
        return [RelatedList::make('taken', __('Tasks'), $model->tasks()->with(['operator:id,name', 'operatorGroup:id,name', 'status:id,name', 'taskType:id,name'])
            ->orderBy('start_at')->limit(500)->get(), TaskResource::class, linkable: false)];
    }
}
