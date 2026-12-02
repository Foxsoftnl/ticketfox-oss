<?php

namespace App\Resources;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Location;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class LocationResource extends Resource
{
    public static function slug(): string
    {
        return 'vestigingen';
    }

    public static function model(): string
    {
        return Location::class;
    }

    public static function permission(): string
    {
        return 'relations.locations';
    }

    public static function singular(): string
    {
        return __('Site');
    }

    public static function plural(): string
    {
        return __('Sites');
    }

    public static function icon(): string
    {
        return 'location';
    }

    public function query(): Builder
    {
        return Location::query()->with('organisation')->withCount('persons');
    }

    public function search(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('name', 'ilike', "%{$term}%")->orWhere('city', 'ilike', "%{$term}%")
            ->orWhereHas('organisation', fn ($o) => $o->where('name', 'ilike', "%{$term}%")));
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'organisation', 'label' => __('Organisation')],
            ['key' => 'city', 'label' => __('City')],
            ['key' => 'phone', 'label' => __('Phone')],
        ];
    }

    public function sorts(): array
    {
        return ['name' => 'name', 'organisation' => self::sortByRelated('organisations', 'organisation_id'), 'city' => 'city', 'phone' => 'phone'];
    }

    public function row(Model $m): array
    {
        return ['name' => $m->name, 'organisation' => $m->organisation?->name, 'city' => $m->city, 'phone' => $m->phone];
    }

    public function preview(Model $m): array
    {
        return [
            [__('Address'), trim("{$m->street}, {$m->postcode} {$m->city}", ', ')],
            [__('Organisation'), $m->organisation?->name],
            [__('Persons'), (string) $m->persons_count],
            [__('Notes (annotations)'), $m->notes],
        ];
    }

    public function sections(): array
    {
        return [
            ['title' => __('General'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                self::relation('organisation_id', __('Organisation'), 'organisaties'),
                self::text('phone', __('Phone'), ['inputType' => 'tel']),
            ]],
            ['title' => __('Address'), 'side' => 'right', 'fields' => [
                self::text('street', __('Street and house number')),
                self::text('postcode', __('Postcode')),
                self::text('city', __('City')),
            ]],
            ['title' => __('Notes (annotations)'), 'fields' => [
                ['name' => 'notes', 'label' => __('Notes (annotations)'), 'type' => 'textarea', 'hideLabel' => true],
            ]],
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'organisation_id' => ['nullable', 'integer', Rule::exists('organisations', 'id')],
            'phone' => ['nullable', 'string', 'max:50'],
            'street' => ['nullable', 'string', 'max:150'],
            'postcode' => ['nullable', 'string', 'max:16'],
            'city' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        return collect([$m->organisation?->name, $m->city])->filter()->implode(' · ') ?: null;
    }

    /** Koppelingen: Meldingen · Locaties · Personen · Middelen. */
    public function ownedChildren(Model $m): array
    {
        return [['label' => 'locations', 'singular' => 'location', 'models' => Room::query()->where('location_id', $m->getKey())->orderBy('name')->get()]];
    }

    public function tabs(Model $m): array
    {
        $user = request()->user();
        $tabs = [];
        if ($user?->permits('tickets.first_line', 'read') || $user?->permits('tickets.second_line', 'read')) {
            $tickets = (new TicketResource)->query()->where(fn ($q) => $q->where('caller_location_id', $m->id)->orWhere('location_id', $m->id))
                ->whereNull('tickets.archived_at')->latest()->limit(200)->get();
            $tabs[] = RelatedList::make('meldingen', __('Tickets'), $tickets, TicketResource::class, group: __('Links'));
        }
        // Een locatie hoort altijd bij precies één vestiging: alleen nieuw aanmaken en openen, niet los (ont)koppelen
        $tabs[] = RelatedList::make('locaties', __('Locations'), Room::query()->where('location_id', $m->id)->active()->orderBy('name')->get(), RoomResource::class, 'location_id', group: __('Links'), linkable: false);
        $tabs[] = RelatedList::make('personen', __('Persons'), $m->persons()->active()->orderBy('last_name')->get(), PersonResource::class, 'location_id', group: __('Links'));
        if ($user?->permitsAnyAsset('read')) {
            $assets = Asset::query()->whereNull('archived_at')->with('type')
                ->whereIn('id', AssetAssignment::where('assignable_type', Location::class)->where('assignable_id', $m->id)->pluck('asset_id'))
                ->orderBy('number')->get();
            $tabs[] = RelatedList::make('middelen', __('Assets'), $assets, AssetListResource::class, group: __('Links'));
        }

        return $tabs;
    }
}
