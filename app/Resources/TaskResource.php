<?php

namespace App\Resources;

use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Overzicht taken (operationele activiteiten). De kaart zelf is een eigen pagina (TaskController), net als bij
 * problemen. Filters: van mij / mijn groepen / niet toegewezen, en te doen / verlopen / vandaag / deze week.
 */
class TaskResource extends Resource
{
    public static function slug(): string
    {
        return 'taken';
    }

    public static function model(): string
    {
        return Task::class;
    }

    public static function permission(): string
    {
        return 'tasks.tasks';
    }

    public static function singular(): string
    {
        return __('Task');
    }

    public static function newLabel(): string
    {
        return __('New task');
    }

    public static function plural(): string
    {
        return __('Tasks');
    }

    public static function icon(): string
    {
        return 'task';
    }

    public function query(): Builder
    {
        return Task::query()->with(['operator:id,name', 'operatorGroup:id,name', 'status:id,name', 'taskType:id,name', 'series:id,subject']);
    }

    public function search(Builder $query, string $term): void
    {
        $n = preg_replace('/\s+/', '', $term);
        $query->where(fn ($q) => $q->where('subject', 'ilike', "%{$term}%")->orWhereRaw("replace(number, ' ', '') ilike ?", ["%{$n}%"]));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderByRaw('start_at asc nulls first')->orderBy('id');
    }

    public function filters(): array
    {
        $groups = Task::groupsQuery()->orderBy('name')->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => $n])->all();

        return [
            ['key' => 'bak', 'label' => __('Operator group'), 'default' => 'alle', 'options' => ['alle' => __('All operator groups')] + $groups],
            ['key' => 'van', 'label' => __('Operator'), 'default' => 'mijn-groepen', 'options' => [
                'mij' => __('Assigned to me'),
                'mijn-groepen' => __('Me and my operator groups'),
                'niet-toegewezen' => __('Unassigned (in my groups or the selected group)'),
                'alle' => __('All tasks'),
            ]],
            ['key' => 'status', 'label' => __('Status'), 'default' => 'te-doen', 'options' => [
                'te-doen' => __('To do (begin date reached)'),
                'open' => __('Not completed'),
                'verlopen' => __('Overdue (end date passed)'),
                'vandaag' => __('Today'),
                'deze-week' => __('This week'),
                'afgerond' => __('Completed'),
                'alle' => __('All'),
            ]],
        ];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        $user = request()->user() ?? auth()->user();
        $groupIds = $user->operatorGroups()->pluck('operator_groups.id')->all() ?: [0];
        if (ctype_digit((string) ($values['bak'] ?? ''))) {
            $query->where('operator_group_id', (int) $values['bak']);
        }
        match ($values['van'] ?? 'mijn-groepen') {
            'mij' => $query->where('operator_id', $user->id),
            'mijn-groepen' => $query->where(fn ($q) => $q->where('operator_id', $user->id)->orWhereIn('operator_group_id', $groupIds)),
            'niet-toegewezen' => $query->whereNull('operator_id')->when(! ctype_digit((string) ($values['bak'] ?? '')), fn ($q) => $q->whereIn('operator_group_id', $groupIds)),
            default => null,
        };
        $now = now();
        match ($values['status'] ?? 'te-doen') {
            'te-doen' => $query->due(),
            'open' => $query->open(),
            'verlopen' => $query->open()->where('end_at', '<', $now),
            'vandaag' => $query->open()->where('start_at', '<=', $now->copy()->endOfDay())->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', $now->copy()->startOfDay())),
            'deze-week' => $query->open()->where('start_at', '<=', $now->copy()->endOfWeek())->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', $now->copy()->startOfWeek())),
            'afgerond' => $query->whereNotNull('outcome'),
            default => null,
        };
    }

    public function columns(): array
    {
        return [
            ['key' => 'number', 'label' => __('Task number')],
            ['key' => 'subject', 'label' => __('Brief description')],
            ['key' => 'type', 'label' => __('Task type')],
            ['key' => 'status', 'label' => __('Status')],
            ['key' => 'operator', 'label' => __('Operator')],
            ['key' => 'start', 'label' => __('Begin date')],
            ['key' => 'end', 'label' => __('End date')],
            ['key' => 'state', 'label' => __('Completed')],
            ['key' => 'series', 'label' => __('Series')],
        ];
    }

    public function sorts(): array
    {
        return ['number' => 'id', 'subject' => 'subject', 'start' => 'start_at', 'end' => 'end_at', 'state' => 'outcome',
            'type' => self::sortByRelated('lookup_values', 'task_type_id'), 'status' => self::sortByRelated('lookup_values', 'status_id'),
            'operator' => self::sortByRelated('users', 'operator_id')];
    }

    public function row(Model $m): array
    {
        /** @var Task $m */
        return [
            'number' => $m->number, 'subject' => $m->subject, 'type' => $m->taskType?->name, 'status' => $m->status?->name,
            'operator' => $m->operator?->name ?? $m->operatorGroup?->name,
            'start' => $m->start_at?->format('d-m-Y H:i'), 'end' => $m->end_at?->format('d-m-Y H:i'),
            'state' => $m->outcome ? __(Task::OUTCOMES[$m->outcome]) : ($m->start_at?->isFuture() ? __('Planned') : __('No')),
            'series' => $m->series?->subject,
        ];
    }

    public function rowFlags(Model $m): array
    {
        /** @var Task $m */
        return ['danger' => $m->isOverdue()];
    }

    public function preview(Model $m): array
    {
        /** @var Task $m */
        return [[__('Task description'), trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], "\n", (string) $m->description))))]];
    }

    public function sections(): array
    {
        return [];
    }

    public function rules(?Model $model): array
    {
        return [];
    }

    public function title(Model $m): string
    {
        return trim($m->number.' '.$m->subject);
    }

    public function subtitle(Model $m): ?string
    {
        /** @var Task $m */
        return $m->start_at ? $m->start_at->format('d-m-Y H:i').' · '.$m->stateLabel() : $m->stateLabel();
    }
}
