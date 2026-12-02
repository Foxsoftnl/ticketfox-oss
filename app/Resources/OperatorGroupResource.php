<?php

namespace App\Resources;

use App\Models\OperatorGroup;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Behandelaarsgroep = "bak". */
class OperatorGroupResource extends Resource
{
    public static function slug(): string
    {
        return 'behandelaarsgroepen';
    }

    public static function model(): string
    {
        return OperatorGroup::class;
    }

    public static function permission(): string
    {
        return 'admin.operator_groups';
    }

    public static function singular(): string
    {
        return __('Operator group');
    }

    public static function plural(): string
    {
        return __('Operator groups');
    }

    public static function icon(): string
    {
        return 'operator_group';
    }

    public function query(): Builder
    {
        return OperatorGroup::query()->with(['organisation', 'permissionGroups'])->withCount('operators');
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Group name')],
            ['key' => 'lines', 'label' => __('Tickets')],
            ['key' => 'operators_count', 'label' => __('Operators')],
            ['key' => 'rights', 'label' => __('Permission groups')],
            ['key' => 'email', 'label' => __('Email')],
        ];
    }

    public function sorts(): array
    {
        return [
            'name' => 'name', 'email' => 'email',
            'lines' => fn ($q, $d) => $q->orderByRaw("(tasks @> '[\"first_line\"]')::int + (tasks @> '[\"second_line\"]')::int * 2 ".$d),
            'operators_count' => fn ($q, $d) => $q->orderBy('operators_count', $d),
            'rights' => fn ($q, $d) => $q->orderBy(DB::table('operator_group_permission_group')->join('permission_groups', 'permission_groups.id', '=', 'operator_group_permission_group.permission_group_id')->selectRaw('min(permission_groups.name)')->whereColumn('operator_group_permission_group.operator_group_id', 'operator_groups.id'), $d),
        ];
    }

    public function row(Model $m): array
    {
        $lines = collect(['first_line' => __('1st line'), 'second_line' => __('2nd line')])->filter(fn ($l, $t) => $m->hasTask($t))->implode(' + ');

        return [
            'name' => $m->name,
            'lines' => $lines ?: '—',
            'operators_count' => (string) $m->operators_count,
            'rights' => $m->permissionGroups->pluck('name')->implode(', '),
            'email' => $m->email,
        ];
    }

    public function preview(Model $m): array
    {
        return [
            [__('Tasks'), collect($m->tasks ?? [])->map(fn ($t) => __(OperatorGroup::TASKS[$t] ?? $t))->implode(', ')],
            [__('Organisation'), $m->organisation?->name],
            [__('Phone'), $m->phone],
        ];
    }

    public function sections(): array
    {
        return [
            ['title' => __('General'), 'fields' => [
                self::text('name', __('Group name'), ['required' => true, 'autofocus' => true]),
                self::relation('organisation_id', __('Organisation'), 'organisaties'),
                self::relation('location_id', __('Site'), 'vestigingen', ['dependsOn' => 'organisation_id']),
            ]],
            ['title' => __('Contact details'), 'side' => 'right', 'fields' => [
                self::text('email', __('Email'), ['inputType' => 'email']),
                self::text('phone', __('Phone'), ['inputType' => 'tel']),
            ]],
            ['title' => __('Tasks'), 'side' => 'right', 'fields' => [
                ['name' => 'tasks', 'label' => __('Tasks'), 'type' => 'checkboxes', 'hideLabel' => true,
                    'options' => collect(OperatorGroup::TASKS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values()->all(),
                    'help' => __('Determines in which lists this group appears, e.g. as operator group on first-line tickets.')],
            ]],
            ['title' => __('Automatic assignment'), 'side' => 'right', 'fields' => [
                self::select('auto_assign', __('New tickets without an operator'), [
                    'off' => __('Do not assign automatically'), 'round_robin' => __('To each operator in turn'), 'least_busy' => __('To the operator with the fewest open tickets'),
                ], ['help' => __('When a ticket arrives in this operator group without an operator, TicketFox picks one of the members (only operators who can log in).')]),
            ]],
        ];
    }

    /** Koppelingen als tabbladen: behandelaars en rechtengroepen van deze bak. */
    public function tabs(Model $m): array
    {
        return [
            RelatedList::make('behandelaars', __('Operators'), $m->operators()->with(['operatorGroups', 'person.organisation'])->orderBy('name')->get(), OperatorResource::class, pivot: 'operators'),
            RelatedList::make('rechtengroepen', __('Permission groups'), $m->permissionGroups()->withCount('operatorGroups')->orderBy('name')->get(), PermissionGroupResource::class, pivot: 'permissionGroups'),
        ];
    }

    /** Leden/rechten via het formulier (API, aanmaken); op de kaart gaat dit via de tabbladen. */
    public function virtualFields(): array
    {
        return ['operators', 'permission_groups'];
    }

    public function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('operator_groups', 'name')->ignore($model?->getKey())],
            'organisation_id' => ['nullable', 'integer', Rule::exists('organisations', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'tasks' => ['array'],
            'auto_assign' => ['nullable', Rule::in(['off', 'round_robin', 'least_busy'])],
            'tasks.*' => [Rule::in(array_keys(OperatorGroup::TASKS))],
            'operators' => ['array'],
            'operators.*' => ['integer', Rule::exists('users', 'id')],
            'permission_groups' => ['array'],
            'permission_groups.*' => ['integer', Rule::exists('permission_groups', 'id')],
        ];
    }

    public function fill(Model $model, array $data): void
    {
        parent::fill($model, $data);
        if (array_key_exists('operators', $data)) {
            Audit::relation($model, 'operators', 'Operators', fn () => $model->operators()->sync($data['operators'] ?? []));
        }
        // Rechten koppelen mag alleen wie ook rechtengroepen mag beheren
        if (array_key_exists('permission_groups', $data) && request()->user()?->permits('admin.permission_groups', 'write')) {
            Audit::relation($model, 'permissionGroups', 'Permission groups', fn () => $model->permissionGroups()->sync($data['permission_groups'] ?? []));
        }
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        return collect(['first_line' => __('1st line'), 'second_line' => __('2nd line')])->filter(fn ($l, $t) => $m->hasTask($t))->implode(' + ') ?: null;
    }

    public function defaults(): array
    {
        return ['tasks' => ['first_line', 'second_line', 'planning'], 'auto_assign' => 'off'];
    }
}
