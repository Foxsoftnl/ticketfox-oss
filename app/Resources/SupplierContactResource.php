<?php

namespace App\Resources;

use App\Models\SupplierContact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Leverancierscontactpersoon, aan te maken vanaf de leverancier (tabblad Contactpersonen). */
class SupplierContactResource extends Resource
{
    public static function slug(): string
    {
        return 'leverancierscontactpersonen';
    }

    public static function model(): string
    {
        return SupplierContact::class;
    }

    public static function permission(): string
    {
        return 'relations.suppliers';
    }

    public static function singular(): string
    {
        return __('Supplier contact');
    }

    public static function plural(): string
    {
        return __('Supplier contacts');
    }

    public static function icon(): string
    {
        return 'supplier';
    }

    public function query(): Builder
    {
        return SupplierContact::query()->with('supplier');
    }

    public function search(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('last_name', 'ilike', "%{$term}%")
            ->orWhere('first_name', 'ilike', "%{$term}%")
            ->orWhere('email', 'ilike', "%{$term}%")
            ->orWhereHas('supplier', fn ($s) => $s->where('name', 'ilike', "%{$term}%")));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderBy('last_name');
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'supplier', 'label' => __('Supplier')],
            ['key' => 'job_title', 'label' => __('Job title')],
            ['key' => 'phone', 'label' => __('Phone')],
            ['key' => 'mobile', 'label' => __('Mobile number')],
            ['key' => 'email', 'label' => __('Email')],
        ];
    }

    public function sorts(): array
    {
        return ['name' => 'last_name', 'supplier' => self::sortByRelated('suppliers', 'supplier_id'), 'job_title' => 'job_title', 'phone' => 'phone', 'mobile' => 'mobile', 'email' => 'email'];
    }

    public function row(Model $m): array
    {
        return ['name' => $m->full_name, 'supplier' => $m->supplier?->name, 'job_title' => $m->job_title, 'phone' => $m->phone, 'mobile' => $m->mobile, 'email' => $m->email];
    }

    public function preview(Model $m): array
    {
        return [[__('Supplier'), $m->supplier?->name], [__('Job title'), $m->job_title], [__('Phone'), $m->phone], [__('Mobile'), $m->mobile], [__('Email'), $m->email]];
    }

    /** Indeling: Algemeen links, Contactgegevens rechts, Diversen eronder. */
    public function sections(): array
    {
        return [
            ['title' => __('General'), 'fields' => [
                self::relation('supplier_id', __('Supplier'), 'leveranciers', ['required' => true]),
                self::text('last_name', __('Last name'), ['required' => true, 'autofocus' => true]),
                self::text('first_name', __('First name')),
                self::text('initials', __('Initials')),
                self::text('name_prefix', __('Name prefix')),
                self::text('title', __('Title')),
                self::text('job_title', __('Job title')),
            ]],
            ['title' => __('Contact details'), 'side' => 'right', 'fields' => [
                self::text('phone', __('Phone'), ['inputType' => 'tel']),
                self::text('mobile', __('Mobile number'), ['inputType' => 'tel']),
                self::text('fax', __('Fax number'), ['inputType' => 'tel']),
                self::text('email', __('Email'), ['inputType' => 'email']),
            ]],
            ['title' => __('Miscellaneous'), 'fields' => [
                ['name' => 'details', 'label' => __('Miscellaneous'), 'type' => 'textarea', 'hideLabel' => true],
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
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => $text(100), 'initials' => $text(20), 'name_prefix' => $text(30), 'title' => $text(50), 'job_title' => $text(100),
            'phone' => $text(50), 'mobile' => $text(50), 'fax' => $text(50), 'email' => ['nullable', 'email', 'max:150'],
            'details' => $text(5000), 'notes' => $text(5000),
        ];
    }

    public function title(Model $m): string
    {
        return $m->full_name;
    }

    public function subtitle(Model $m): ?string
    {
        return $m->supplier?->name;
    }
}
