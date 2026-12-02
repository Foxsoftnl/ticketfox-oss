<?php

namespace App\Resources;

use App\Models\PersonGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Persoonsgroep (Relaties → Persoonsgroepen): naam, omschrijving en leden. */
class PersonGroupResource extends Resource
{
    public static function slug(): string
    {
        return 'persoonsgroepen';
    }

    public static function model(): string
    {
        return PersonGroup::class;
    }

    public static function permission(): string
    {
        return 'relations.persons';
    }

    public static function singular(): string
    {
        return __('Person group');
    }

    public static function plural(): string
    {
        return __('Person groups');
    }

    public static function icon(): string
    {
        return 'person_group';
    }

    public function query(): Builder
    {
        return PersonGroup::query()->withCount(['persons' => fn ($q) => $q->whereNull('persons.archived_at')]);
    }

    public function search(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('name', 'ilike', "%{$term}%")->orWhere('description', 'ilike', "%{$term}%"));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderBy('name');
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'description', 'label' => __('Description')],
            ['key' => 'persons', 'label' => __('Persons')],
        ];
    }

    public function sorts(): array
    {
        return [
            'name' => 'name',
            'description' => 'description',
            'persons' => fn ($q, $d) => $q->orderBy('persons_count', $d),
        ];
    }

    public function row(Model $m): array
    {
        return [
            'name' => $m->name,
            'description' => $m->description,
            'persons' => (string) ($m->persons_count ?? $m->persons()->count()),
        ];
    }

    public function sections(): array
    {
        return [
            ['title' => __('General'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                ['name' => 'description', 'label' => __('Description'), 'type' => 'textarea', 'rows' => 4],
            ]],
        ];
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        return $m->description ? str($m->description)->limit(80)->toString() : null;
    }

    public function tabs(Model $m): array
    {
        return [
            RelatedList::make('personen', __('Persons'), $m->persons()->active()->with('organisation')->orderBy('last_name')->orderBy('first_name')->get(), PersonResource::class, pivot: 'persons'),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('person_groups', 'name')->ignore($model?->getKey())],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
