<?php

namespace App\Support;

use App\Models\Location;
use App\Models\Organisation;
use App\Models\PersonGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * "Beschikbaar voor" (portaaldienst, -formulier, kennisitem/nieuws): validatie, opslaan, formulierwaarden en label.
 * Het model gebruikt App\Models\Concerns\HasPortalAudience.
 */
class PortalAudience
{
    public const FIELDS = ['organisation_ids', 'location_ids', 'person_group_ids'];

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'organisation_ids' => ['nullable', 'array'], 'organisation_ids.*' => ['integer', Rule::exists('organisations', 'id')],
            'location_ids' => ['nullable', 'array'], 'location_ids.*' => ['integer', Rule::exists('locations', 'id')],
            'person_group_ids' => ['nullable', 'array'], 'person_group_ids.*' => ['integer', Rule::exists('person_groups', 'id')],
        ];
    }

    /** Lege lijst = null (iedereen). */
    public static function normalize(array $data): array
    {
        foreach (self::FIELDS as $k) {
            if (array_key_exists($k, $data)) {
                $data[$k] = array_values(array_unique(array_map('intval', $data[$k] ?? []))) ?: null;
            }
        }

        return $data;
    }

    /** Voor het formulier: gekozen organisaties, vestigingen en persoonsgroepen als opties. */
    public static function form(?Model $m): array
    {
        $opts = fn (string $model, ?array $ids) => $ids ? $model::query()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name'])
            ->map(fn ($o) => ['id' => $o->id, 'label' => $o->name])->all() : [];
        $orgs = $opts(Organisation::class, $m?->organisation_ids);
        $locations = $opts(Location::class, $m?->location_ids);
        $groups = $opts(PersonGroup::class, $m?->person_group_ids);

        return ['specific' => $orgs !== [] || $locations !== [] || $groups !== [], 'organisations' => $orgs, 'locations' => $locations, 'person_groups' => $groups];
    }

    /** "Iedereen" of de namen, bv. "Gemeente Duinwijk, Kan servers aanvragen". */
    public static function label(Model $m): string
    {
        $names = Organisation::query()->whereIn('id', $m->organisation_ids ?? [])->orderBy('name')->pluck('name')
            ->merge(Location::query()->whereIn('id', $m->location_ids ?? [])->orderBy('name')->pluck('name'))
            ->merge(PersonGroup::query()->whereIn('id', $m->person_group_ids ?? [])->orderBy('name')->pluck('name'));

        return $names->isEmpty() ? __('Everyone') : $names->implode(', ');
    }
}
