<?php

namespace App\Resources;

use App\Models\PermissionGroup;
use App\Support\Audit;
use App\Support\Modules;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PermissionGroupResource extends Resource
{
    public static function slug(): string
    {
        return 'rechtengroepen';
    }

    public static function model(): string
    {
        return PermissionGroup::class;
    }

    public static function permission(): string
    {
        return 'admin.permission_groups';
    }

    public static function singular(): string
    {
        return __('Permission group');
    }

    public static function plural(): string
    {
        return __('Permission groups');
    }

    public static function icon(): string
    {
        return 'permission';
    }

    public function query(): Builder
    {
        return PermissionGroup::query()->withCount('operatorGroups');
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'groups', 'label' => __('Operator groups')],
            ['key' => 'rights', 'label' => __('Number of permissions')],
        ];
    }

    public function sorts(): array
    {
        return [
            'name' => 'name',
            'groups' => fn ($q, $d) => $q->orderBy('operator_groups_count', $d),
            'rights' => fn ($q, $d) => $q->orderByRaw("(select count(*) from jsonb_each(coalesce(permissions, '{}'::jsonb)) e, jsonb_array_elements(e.value)) ".$d),
        ];
    }

    public function row(Model $m): array
    {
        return [
            'name' => $m->name,
            'groups' => (string) $m->operator_groups_count,
            'rights' => (string) collect($m->permissions ?? [])->flatten()->count(),
        ];
    }

    public function preview(Model $m): array
    {
        $catalog = collect(Permissions::catalog())->flatMap(fn ($mod) => $mod['items']);

        return collect($m->permissions ?? [])->map(fn ($actions, $item) => [
            $catalog[$item]['label'] ?? $item,
            collect($actions)->map(fn ($a) => Permissions::actions()[$a])->implode(', '),
        ])->values()->all();
    }

    public function sections(): array
    {
        return [
            ['title' => __('General'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
            ]],
            ['title' => __('Permissions'), 'wide' => true, 'fields' => [
                ['name' => 'permissions', 'label' => __('Permissions'), 'type' => 'permissions', 'hideLabel' => true,
                    'catalog' => Permissions::visibleCatalog(), 'actions' => Permissions::actions()],
            ]],
        ];
    }

    public function virtualFields(): array
    {
        return ['operator_groups'];
    }

    public function values(Model $m): array
    {
        $saas = $m->exists && $m->name === PermissionGroup::SAAS_ADMIN;

        return array_replace(parent::values($m), [
            // SaaS Admin heeft altijd alle rechten: tonen als vast, niet instelbaar
            'permissions' => (object) ($saas ? Permissions::all() : ($m->permissions ?? [])),
            '_locked' => $saas,
        ]);
    }

    public function tabs(Model $m): array
    {
        return [
            RelatedList::make('behandelaarsgroepen', __('Operator groups'), $m->operatorGroups()->with('permissionGroups')->withCount('operators')->orderBy('name')->get(), OperatorGroupResource::class, pivot: 'operatorGroups'),
            RelatedList::make('behandelaars', __('Operators (directly)'), $m->operators()->with(['operatorGroups', 'person.organisation'])->orderBy('name')->get(), OperatorResource::class, pivot: 'operators'),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('permission_groups', 'name')->ignore($model?->getKey()),
                // De beheerrol hangt aan deze naam: SaaS Admin niet hernoemen
                function ($attr, $v, $fail) use ($model) {
                    if ($model?->name === PermissionGroup::SAAS_ADMIN && $v !== PermissionGroup::SAAS_ADMIN) {
                        $fail(__('The SaaS Admin permission group cannot be renamed.'));
                    }
                }],
            'permissions' => ['array'],
            'operator_groups' => ['array'],
            'operator_groups.*' => ['integer', Rule::exists('operator_groups', 'id')],
        ];
    }

    public function fill(Model $model, array $data): void
    {
        // SaaS Admin: rechten zijn vast (altijd alles)
        if ($model->exists && $model->name === PermissionGroup::SAAS_ADMIN) {
            $data['permissions'] = Permissions::all();
        }
        // Rechten van uitgeschakelde functies staan niet in het formulier: bewaren, zodat ze terugkomen als de functie weer aan gaat
        if (array_key_exists('permissions', $data) && $model->exists) {
            $hidden = array_filter((array) ($model->permissions ?? []), fn ($item) => Modules::blocksPermission($item), ARRAY_FILTER_USE_KEY);
            $data['permissions'] = array_replace($hidden, (array) ($data['permissions'] ?? []));
        }
        parent::fill($model, $data);
        if (array_key_exists('operator_groups', $data)) {
            Audit::relation($model, 'operatorGroups', 'Operator groups', fn () => $model->operatorGroups()->sync($data['operator_groups'] ?? []));
        }
    }

    public function cannotArchive(Model $m): ?string
    {
        return $m->name === PermissionGroup::SAAS_ADMIN ? __('The SaaS Admin permission group is the administrator role and cannot be archived.') : null;
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function defaults(): array
    {
        return ['permissions' => (object) []];
    }
}
