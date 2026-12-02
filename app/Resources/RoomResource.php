<?php

namespace App\Resources;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Locaties (ruimtes) binnen een vestiging. */
class RoomResource extends Resource
{
    public static function slug(): string
    {
        return 'locaties';
    }

    public static function model(): string
    {
        return Room::class;
    }

    public static function permission(): string
    {
        return 'relations.locations';
    }

    public static function singular(): string
    {
        return __('Location');
    }

    public static function plural(): string
    {
        return __('Locations');
    }

    public static function icon(): string
    {
        return 'location';
    }

    public function query(): Builder
    {
        return Room::query()->with('location');
    }

    public function search(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('name', 'ilike', "%{$term}%")->orWhere('description', 'ilike', "%{$term}%")
            ->orWhereHas('location', fn ($l) => $l->where('name', 'ilike', "%{$term}%")));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderBy('name');
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'location', 'label' => __('Site')],
            ['key' => 'building', 'label' => __('Building')],
            ['key' => 'floor', 'label' => __('Floor')],
            ['key' => 'room_type', 'label' => __('Room type')],
            ['key' => 'description', 'label' => __('Description')],
        ];
    }

    public function sorts(): array
    {
        return ['name' => 'name', 'location' => self::sortByRelated('locations', 'location_id'), 'building' => 'building', 'floor' => 'floor', 'room_type' => 'room_type', 'description' => 'description'];
    }

    public function row(Model $m): array
    {
        return ['name' => $m->name, 'location' => $m->location?->name, 'building' => $m->building, 'floor' => $m->floor, 'room_type' => $m->room_type, 'description' => $m->description];
    }

    public function sections(): array
    {
        return [
            ['title' => __('General'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                self::relation('location_id', __('Site'), 'vestigingen', ['required' => true]),
                self::text('description', __('Description')),
            ]],
            ['title' => __('More details'), 'side' => 'right', 'fields' => [
                self::text('building', __('Building')),
                self::text('floor', __('Floor')),
                self::text('room_type', __('Room type'), []),
                self::text('capacity', __('Capacity (persons)'), ['inputType' => 'number']),
            ]],
            ['title' => __('Notes (annotations)'), 'fields' => [
                ['name' => 'notes', 'label' => __('Notes (annotations)'), 'type' => 'textarea', 'hideLabel' => true],
            ]],
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('rooms', 'name')->where('location_id', request('location_id'))->ignore($model?->getKey())],
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')],
            'description' => ['nullable', 'string', 'max:255'],
            'building' => ['nullable', 'string', 'max:100'],
            'floor' => ['nullable', 'string', 'max:50'],
            'room_type' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        return collect([$m->location?->name, $m->floor ? __('floor :floor', ['floor' => $m->floor]) : null])->filter()->implode(' · ') ?: null;
    }

    public function tabs(Model $m): array
    {
        $assets = Asset::query()->whereNull('archived_at')->whereIn('id', AssetAssignment::where('room_id', $m->id)->pluck('asset_id'))->with('type')->orderBy('number')->get();

        return [RelatedList::make('middelen', __('Assets'), $assets, AssetListResource::class, group: __('Links'))];
    }
}
