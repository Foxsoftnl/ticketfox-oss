<?php

namespace App\Resources;

use App\Models\Contract;
use App\Models\Supplier;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Leveranciers (Ondersteunende bestanden). */
class SupplierResource extends Resource
{
    public static function slug(): string
    {
        return 'leveranciers';
    }

    public static function model(): string
    {
        return Supplier::class;
    }

    public static function permission(): string
    {
        return 'relations.suppliers';
    }

    public static function singular(): string
    {
        return __('Supplier');
    }

    public static function plural(): string
    {
        return __('Suppliers');
    }

    public static function icon(): string
    {
        return 'supplier';
    }

    public function query(): Builder
    {
        return Supplier::query()->with('mainContact');
    }

    public function search(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('name', 'ilike', "%{$term}%")
            ->orWhere('specification', 'ilike', "%{$term}%")
            ->orWhere('debtor_number', 'ilike', "%{$term}%")
            ->orWhere('city', 'ilike', "%{$term}%"));
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'specification', 'label' => __('Specification')],
            ['key' => 'phone', 'label' => __('Phone')],
            ['key' => 'email', 'label' => __('Email')],
            ['key' => 'contact', 'label' => __('Main contact')],
            ['key' => 'city', 'label' => __('City')],
        ];
    }

    public function sorts(): array
    {
        return ['name' => 'name', 'specification' => 'specification', 'phone' => 'phone', 'email' => 'email', 'city' => 'city'];
    }

    public function row(Model $m): array
    {
        return [
            'name' => $m->name,
            'specification' => $m->specification,
            'phone' => $m->phone,
            'email' => $m->email,
            'contact' => $m->mainContact?->full_name,
            'city' => $m->city,
        ];
    }

    public function preview(Model $m): array
    {
        $c = $m->mainContact;

        return [
            [__('Phone'), $m->phone],
            [__('Email'), $m->email],
            [__('Website'), $m->website],
            [__('Main contact'), $c ? trim(implode(' · ', array_filter([$c->full_name, $c->phone ?: $c->mobile, $c->email]))) : null],
            [__('Debtor number'), $m->debtor_number],
            [__('Address'), trim(trim("{$m->street} {$m->house_number}").", {$m->postcode} {$m->city}", ', ')],
        ];
    }

    /** Indeling van de leverancierskaart. */
    public function sections(): array
    {
        return [
            ['title' => __('General'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                self::text('specification', __('Specification')),
                self::text('debtor_number', __('Debtor number')),
                self::text('phone', __('Phone'), ['inputType' => 'tel']),
                self::text('fax', __('Fax'), ['inputType' => 'tel']),
                self::text('country', __('Country')),
                self::text('street', __('Street')),
                self::text('house_number', __('House number')),
                self::text('postcode', __('Postcode')),
                self::text('city', __('City')),
            ]],
            ['title' => __('Main contact'), 'fields' => [
                self::relation('main_contact_id', __('Main contact'), 'leverancierscontactpersonen', ['whereRecord' => 'supplier_id',
                    'help' => __("Choose from this supplier's contacts (Contacts tab). For a new supplier: save first and then add a contact.")]),
            ]],
            ['title' => __('Postal address'), 'side' => 'right', 'fields' => [
                self::text('postal_country', __('Country')),
                self::text('postal_street', __('Street')),
                self::text('postal_house_number', __('House number')),
                self::text('postal_postcode', __('Postcode')),
                self::text('postal_city', __('City')),
            ]],
            ['title' => __('Internet'), 'side' => 'right', 'fields' => [
                self::text('email', __('Email'), ['inputType' => 'email']),
                self::text('website', __('Website')),
            ]],
            ['title' => __('Tasks'), 'side' => 'right', 'fields' => [
                ['name' => 'for_first_line', 'label' => __('Supplier for first-line tickets'), 'type' => 'checkbox'],
                ['name' => 'for_second_line', 'label' => __('Supplier for second-line tickets'), 'type' => 'checkbox'],
                ['name' => 'for_service', 'label' => __('Service supplier'), 'type' => 'checkbox'],
                ['name' => 'for_changes', 'label' => __('Supplier for changes'), 'type' => 'checkbox'],
            ]],
            ['title' => __('Notes (annotations)'), 'tab' => __('Notes (annotations)'), 'fields' => [
                ['name' => 'notes', 'label' => __('Notes (annotations)'), 'type' => 'textarea', 'hideLabel' => true],
            ]],
        ];
    }

    public function rules(?Model $model): array
    {
        $text = fn (int $max) => ['nullable', 'string', 'max:'.$max];

        return [
            'name' => ['required', 'string', 'max:150'],
            'specification' => $text(255), 'debtor_number' => $text(100), 'phone' => $text(50), 'fax' => $text(50),
            'country' => $text(100), 'street' => $text(150), 'house_number' => $text(20), 'postcode' => $text(16), 'city' => $text(100),
            'postal_country' => $text(100), 'postal_street' => $text(150), 'postal_house_number' => $text(20), 'postal_postcode' => $text(16), 'postal_city' => $text(100),
            'email' => ['nullable', 'email', 'max:150'], 'website' => $text(200),
            'main_contact_id' => ['nullable', 'integer', Rule::exists('supplier_contacts', 'id')->where('supplier_id', $model?->getKey() ?? 0)],
            'for_first_line' => ['boolean'], 'for_second_line' => ['boolean'], 'for_service' => ['boolean'], 'for_changes' => ['boolean'],
            'notes' => $text(5000),
        ];
    }

    public function defaults(): array
    {
        return ['for_first_line' => true, 'for_second_line' => true, 'for_service' => false, 'for_changes' => true, 'country' => 'Nederland', 'postal_country' => 'Nederland'];
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        return $m->specification ?: $m->city;
    }

    /** Tabbladen: Contactpersonen, Koppelingen (meldingen, problemen, wijzigingen). */
    /** Filter op het blok Taken van de leverancierskaart (bv. alleen dienstleveranciers). */
    public const TASKS = ['for_first_line' => 'Supplier for first-line tickets', 'for_second_line' => 'Supplier for second-line tickets',
        'for_service' => 'Service supplier', 'for_changes' => 'Supplier for changes'];

    public function filters(): array
    {
        return [['key' => 'taak', 'label' => __('Task'), 'default' => 'alle', 'options' => ['alle' => __('All suppliers')] + array_map(fn ($l) => __($l), self::TASKS)]];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        if (array_key_exists($values['taak'] ?? '', self::TASKS)) {
            $query->where($values['taak'], true);
        }
    }

    /** Contactpersonen gaan mee bij verwijderen; dat de leverancier zelf naar zijn hoofdcontactpersoon wijst, telt niet als gebruik. */
    public function ownedChildren(Model $m): array
    {
        return [['label' => 'contacts', 'singular' => 'contact', 'models' => $m->contacts()->orderBy('last_name')->get(), 'ignore' => ['suppliers']]];
    }

    public function tabs(Model $m): array
    {
        return [
            // Een contactpersoon hoort bij precies één leverancier: alleen nieuw aanmaken en openen, niet los (ont)koppelen
            RelatedList::make('contactpersonen', __('Contacts'), $m->contacts()->active()->orderBy('last_name')->get(), SupplierContactResource::class, 'supplier_id', linkable: false),
            RelatedList::make('meldingen', __('Tickets'), $m->tickets()->latest('id')->limit(200)->get(), TicketResource::class, 'supplier_id', null, __('Links')),
            RelatedList::make('problemen', __('Problems'), $m->problems()->latest('id')->limit(200)->get(), ProblemResource::class, 'supplier_id', null, __('Links')),
            RelatedList::make('wijzigingen', __('Changes'), $m->changes()->latest('id')->limit(200)->get(), ChangeResource::class, 'supplier_id', null, __('Links')),
            ...(Modules::enabled('contracts') && request()->user()?->permits('contracts.contracts', 'read')
                ? [RelatedList::make('contracten', __('Contracts'), Contract::query()->where('supplier_id', $m->getKey())->active()->orderBy('end_date')->get(), ContractResource::class, 'supplier_id')] : []),
        ];
    }
}
