<?php

namespace App\Resources;

use App\Models\PlanningRole;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Rol op het planbord (Dienst, Vrij, …). */
class PlanningRoleResource extends Resource
{
    public static function slug(): string
    {
        return 'rollen';
    }

    public static function model(): string
    {
        return PlanningRole::class;
    }

    public static function permission(): string
    {
        return 'planning.settings';
    }

    public static function singular(): string
    {
        return __('Role');
    }

    public static function plural(): string
    {
        return __('Roles');
    }

    public static function icon(): string
    {
        return 'planning';
    }

    public function query(): Builder
    {
        return PlanningRole::query()->with('operatorGroups');
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'description', 'label' => __('Brief description')],
            ['key' => 'presence', 'label' => __('Availability')],
            ['key' => 'groups', 'label' => __('Available for')],
        ];
    }

    public function sorts(): array
    {
        return ['name' => 'name', 'description' => 'description', 'presence' => 'presence', 'groups' => 'all_groups'];
    }

    public function row(Model $m): array
    {
        return [
            'name' => $m->name,
            'description' => $m->description,
            'presence' => __(PlanningRole::PRESENCE[$m->presence] ?? $m->presence),
            'groups' => $m->all_groups ? __('All') : ($m->operatorGroups->pluck('name')->implode(', ') ?: __('Selection')),
        ];
    }

    public function sections(): array
    {
        return [
            ['title' => __('Role'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                self::text('description', __('Brief description')),
                ['name' => 'color', 'label' => __('Colour'), 'type' => 'color'],
                ['name' => 'striped', 'label' => __('Show hatched'), 'type' => 'checkbox'],
                ['name' => 'presence', 'label' => __('Availability'), 'type' => 'select',
                    'options' => collect(PlanningRole::PRESENCE)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values()->all()],
            ]],
            ['title' => __('Available for'), 'side' => 'right', 'fields' => [
                ['name' => 'all_groups', 'label' => __('All operator groups'), 'type' => 'checkbox', 'hideLabel' => true],
                ['name' => 'operator_groups', 'label' => __('Operator groups'), 'type' => 'relations', 'resource' => 'behandelaarsgroepen', 'hiddenWhen' => 'all_groups'],
            ]],
        ];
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
            'name' => ['required', 'string', 'max:100', Rule::unique('planning_roles', 'name')->ignore($model?->getKey())],
            'description' => ['nullable', 'string', 'max:255'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'striped' => ['boolean'],
            'presence' => ['required', Rule::in(array_keys(PlanningRole::PRESENCE))],
            'all_groups' => ['boolean'],
            'operator_groups' => ['array'],
            'operator_groups.*' => ['integer', Rule::exists('operator_groups', 'id')],
        ];
    }

    public function fill(Model $model, array $data): void
    {
        parent::fill($model, $data);
        if (array_key_exists('operator_groups', $data)) {
            Audit::relation($model, 'operatorGroups', 'Operator groups', fn () => $model->operatorGroups()->sync($data['operator_groups'] ?? []));
        }
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        return isset(PlanningRole::PRESENCE[$m->presence]) ? __(PlanningRole::PRESENCE[$m->presence]) : null;
    }

    public function defaults(): array
    {
        return ['color' => '#5b9bc4', 'striped' => false, 'presence' => 'present', 'all_groups' => true, 'operator_groups' => []];
    }
}
