<?php

namespace App\Resources;

use App\Models\DaySchedule;
use App\Models\PlanningRole;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Dagindeling: tijdsegmenten met een rol. */
class DayScheduleResource extends Resource
{
    public static function slug(): string
    {
        return 'dagindelingen';
    }

    public static function model(): string
    {
        return DaySchedule::class;
    }

    public static function permission(): string
    {
        return 'planning.settings';
    }

    public static function singular(): string
    {
        return __('Day schedule');
    }

    public static function plural(): string
    {
        return __('Day schedules');
    }

    public static function icon(): string
    {
        return 'planning';
    }

    public function query(): Builder
    {
        return DaySchedule::query()->with('operatorGroups');
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'description', 'label' => __('Brief description')],
            ['key' => 'start', 'label' => __('Starts at')],
            ['key' => 'end', 'label' => __('End')],
            ['key' => 'groups', 'label' => __('Available for')],
        ];
    }

    public function sorts(): array
    {
        return [
            'name' => 'name', 'description' => 'description', 'groups' => 'all_groups',
            'start' => fn ($q, $d) => $q->orderByRaw("segments->0->>'start' ".$d),
            'end' => fn ($q, $d) => $q->orderByRaw("segments->-1->>'end' ".$d),
        ];
    }

    public function row(Model $m): array
    {
        $segments = collect($m->segments ?? []);

        return [
            'name' => $m->name,
            'description' => $m->description,
            'start' => $segments->min('start'),
            'end' => $segments->max('end'),
            'groups' => $m->all_groups ? __('All') : ($m->operatorGroups->pluck('name')->implode(', ') ?: __('Selection')),
        ];
    }

    public function sections(): array
    {
        return [
            ['title' => __('General'), 'wide' => true, 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                self::text('description', __('Brief description')),
                ['name' => 'segments', 'label' => __('Segments'), 'type' => 'segments', 'roles' => self::roleOptions()],
            ]],
            ['title' => __('Available for'), 'wide' => true, 'fields' => [
                ['name' => 'all_groups', 'label' => __('All operator groups'), 'type' => 'checkbox', 'hideLabel' => true],
                ['name' => 'operator_groups', 'label' => __('Operator groups'), 'type' => 'relations', 'resource' => 'behandelaarsgroepen', 'hiddenWhen' => 'all_groups'],
            ]],
        ];
    }

    /** @return list<array{value: int, label: string, color: string, striped: bool, presence: string}> */
    public static function roleOptions(): array
    {
        return PlanningRole::query()->active()->orderBy('name')->get()
            ->map(fn ($r) => ['value' => $r->id, 'label' => $r->name, 'color' => $r->color, 'striped' => $r->striped, 'presence' => $r->presence])->all();
    }

    public function virtualFields(): array
    {
        return ['operator_groups'];
    }

    public function values(Model $m): array
    {
        return array_replace(parent::values($m), [
            'operator_groups' => $m->operatorGroups->map(fn ($g) => (new OperatorGroupResource)->option($g))->values()->all(),
        ]);
    }

    public function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('day_schedules', 'name')->ignore($model?->getKey())],
            'description' => ['nullable', 'string', 'max:255'],
            ...self::segmentRules('segments'),
            'all_groups' => ['boolean'],
            'operator_groups' => ['array'],
            'operator_groups.*' => ['integer', Rule::exists('operator_groups', 'id')],
        ];
    }

    /** Validatie voor een lijst segmenten (ook gebruikt voor de standaarddagindeling en het rooster). */
    public static function segmentRules(string $key): array
    {
        return [
            $key => ['required', 'array', 'min:1', 'max:12'],
            "{$key}.*.start" => ['required', 'date_format:H:i'],
            "{$key}.*.end" => ['required', 'date_format:H:i'],
            "{$key}.*.role_id" => ['required', 'integer', Rule::exists('planning_roles', 'id')],
        ];
    }

    /** Sorteert segmenten en controleert dat ze niet overlappen en einde > begin. */
    public static function normalizeSegments(array $segments, string $key = 'segments'): array
    {
        $list = collect($segments)->map(fn ($s) => ['start' => $s['start'], 'end' => $s['end'], 'role_id' => (int) $s['role_id']])->sortBy('start')->values();
        foreach ($list as $i => $s) {
            if ($s['end'] <= $s['start']) {
                throw ValidationException::withMessages([$key => __('Segment :start–:end: the end time must be after the start time.', ['start' => $s['start'], 'end' => $s['end']])]);
            }
            if ($i > 0 && $s['start'] < $list[$i - 1]['end']) {
                throw ValidationException::withMessages([$key => __('Segments must not overlap.')]);
            }
        }

        return $list->all();
    }

    public function fill(Model $model, array $data): void
    {
        $data['segments'] = self::normalizeSegments($data['segments'] ?? []);
        parent::fill($model, $data);
        if (array_key_exists('operator_groups', $data)) {
            Audit::relation($model, 'operatorGroups', 'Operator groups', fn () => $model->operatorGroups()->sync($data['operator_groups'] ?? []));
        }
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function defaults(): array
    {
        $first = PlanningRole::query()->active()->where('presence', 'present')->value('id');

        return ['segments' => [['start' => '09:00', 'end' => '17:00', 'role_id' => $first]], 'all_groups' => true, 'operator_groups' => []];
    }
}
