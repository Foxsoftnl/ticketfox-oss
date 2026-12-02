<?php

namespace App\Resources;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Contract;
use App\Models\Location;
use App\Models\Organisation;
use App\Support\Attention;
use App\Support\Modules;
use App\Support\Terminology;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class OrganisationResource extends Resource
{
    public static function slug(): string
    {
        return 'organisaties';
    }

    public static function model(): string
    {
        return Organisation::class;
    }

    public static function permission(): string
    {
        return 'relations.organisations';
    }

    public static function singular(): string
    {
        return __('Organisation');
    }

    public static function plural(): string
    {
        return __('Organisations');
    }

    public static function icon(): string
    {
        return 'organisation';
    }

    public function query(): Builder
    {
        return Organisation::query()->with(['parent', 'attention'])->withCount(['persons', 'locations']);
    }

    public function filters(): array
    {
        return [['key' => 'attentie', 'label' => __('Attention'), 'default' => 'alle', 'options' => Attention::filterOptions()]];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        Attention::applyFilter($query, (string) ($values['attentie'] ?? 'alle'));
    }

    public function values(Model $m): array
    {
        // Keuzelijst vergelijkt tekst
        return ['attention_id' => $m->attention_id ? (string) $m->attention_id : ''] + parent::values($m);
    }

    public function search(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('name', 'ilike', "%{$term}%")
            ->orWhere('number', 'ilike', "%{$term}%")
            ->orWhere('city', 'ilike', "%{$term}%"));
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'number', 'label' => Terminology::organisationNumber()],
            ['key' => 'city', 'label' => __('City')],
            ['key' => 'phone', 'label' => __('Phone')],
            ['key' => 'persons_count', 'label' => __('Persons')],
        ];
    }

    public function sorts(): array
    {
        return ['name' => 'name', 'number' => 'number', 'city' => 'city', 'phone' => 'phone', 'persons_count' => fn ($q, $d) => $q->orderBy('persons_count', $d)];
    }

    public function row(Model $m): array
    {
        return [
            'name' => $m->name.($m->is_own ? ' ★' : ''),
            'number' => $m->number,
            'city' => $m->city,
            'phone' => $m->phone,
            'persons_count' => (string) $m->persons_count,
        ];
    }

    public function preview(Model $m): array
    {
        return [
            [__('Address'), trim("{$m->street}, {$m->postcode} {$m->city}", ', ')],
            [__('Email'), $m->email],
            [__('Website'), $m->website],
            [__('Parent organisation'), $m->parent?->name],
            [__('Attention'), $m->attention?->name],
            [__('Sites'), (string) $m->locations_count],
            [__('Notes (annotations)'), $m->notes],
        ];
    }

    public function sections(): array
    {
        return [
            ['title' => __('General'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                self::text('number', Terminology::organisationNumber()),
                self::relation('parent_id', __('Parent organisation'), 'organisaties'),
                ['name' => 'is_own', 'label' => __('Own organisation'), 'type' => 'checkbox'],
                // Opzoeklijst Attentie: geldt voor alle aanmelders van deze organisatie
                self::select('attention_id', __('Attention'), Attention::options(), ['help' => __('Shown prominently with every requester from this organisation on tickets and changes.')]),
            ]],
            ['title' => __('Contact details'), 'side' => 'right', 'fields' => [
                self::text('phone', __('Phone'), ['inputType' => 'tel']),
                self::text('email', __('Email'), ['inputType' => 'email']),
                self::text('website', __('Website')),
            ]],
            ['title' => __('Address'), 'fields' => [
                self::text('street', __('Street and house number')),
                self::text('postcode', __('Postcode')),
                self::text('city', __('City')),
                self::text('country', __('Country')),
            ]],
            ['title' => __('Notes (annotations)'), 'side' => 'right', 'fields' => [
                ['name' => 'notes', 'label' => __('Notes (annotations)'), 'type' => 'textarea', 'hideLabel' => true],
            ]],
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'number' => ['nullable', 'string', 'max:50'],
            'parent_id' => ['nullable', 'integer', Rule::exists('organisations', 'id'), Rule::notIn([$model?->getKey()])],
            'is_own' => ['boolean'],
            'attention_id' => Attention::rule(),
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'string', 'max:200'],
            'street' => ['nullable', 'string', 'max:150'],
            'postcode' => ['nullable', 'string', 'max:16'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        return collect([$m->number, $m->city])->filter()->implode(' · ') ?: null;
    }

    public function defaults(): array
    {
        return ['is_own' => false, 'country' => 'Nederland'];
    }

    public function createActions(Model $m): array
    {
        $user = request()->user();
        $items = [];
        if ($user?->permits('relations.persons', 'create')) {
            $items[] = ['label' => __('Person at this organisation'), 'icon' => 'users', 'url' => '/personen/nieuw?organisation_id='.$m->id];
        }
        if ($user?->permits('relations.locations', 'create')) {
            $items[] = ['label' => __('Site at this organisation'), 'icon' => 'location', 'url' => '/vestigingen/nieuw?organisation_id='.$m->id];
        }

        return [...$items, ...parent::createActions($m)];
    }

    /** Koppelingen zoals bij de vestiging: Meldingen · Personen · Vestigingen · Middelen. */
    public function tabs(Model $m): array
    {
        $user = request()->user();
        $tabs = [];
        if ($user?->permits('tickets.first_line', 'read') || $user?->permits('tickets.second_line', 'read')) {
            $tickets = (new TicketResource)->query()->where('caller_organisation_id', $m->id)
                ->whereNull('tickets.archived_at')->latest()->limit(200)->get();
            $tabs[] = RelatedList::make('meldingen', __('Tickets'), $tickets, TicketResource::class, group: __('Links'));
        }
        $tabs[] = RelatedList::make('personen', __('Persons'), $m->persons()->active()->orderBy('last_name')->get(), PersonResource::class, 'organisation_id', group: __('Links'));
        $tabs[] = RelatedList::make('vestigingen', __('Sites'), $m->locations()->active()->orderBy('name')->get(), LocationResource::class, 'organisation_id', group: __('Links'));
        if ($user?->permitsAnyAsset('read')) {
            // Toegewezen aan de organisatie zelf of aan een van haar vestigingen
            $assets = Asset::query()->whereNull('archived_at')->with('type')
                ->whereIn('id', AssetAssignment::query()
                    ->where(fn ($q) => $q->where('assignable_type', Organisation::class)->where('assignable_id', $m->id))
                    ->orWhere(fn ($q) => $q->where('assignable_type', Location::class)->whereIn('assignable_id', $m->locations()->select('id')))
                    ->pluck('asset_id'))
                ->orderBy('number')->get();
            $tabs[] = RelatedList::make('middelen', __('Assets'), $assets, AssetListResource::class, group: __('Links'));
        }

        if (Modules::enabled('contracts') && $user?->permits('contracts.contracts', 'read')) {
            $tabs[] = RelatedList::make('contracten', __('Contracts'), Contract::query()->active()->where('organisation_id', $m->id)->orderBy('end_date')->get(),
                ContractResource::class, 'organisation_id', group: __('Links'));
        }

        return $tabs;
    }
}
