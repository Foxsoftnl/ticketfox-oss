<?php

namespace App\Resources;

use App\Models\Contract;
use App\Models\LookupValue;
use App\Support\Html;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Contracten (contractbeheer): looptijd, opzegtermijn, kosten, bijlagen en objecten. Vóór de opzegdatum (of einddatum)
 * een herinneringsmelding (ContractService); "Verlengen" zet de einddatum één looptijd verder.
 */
class ContractResource extends Resource
{
    public static function slug(): string
    {
        return 'contracten';
    }

    public static function model(): string
    {
        return Contract::class;
    }

    public static function permission(): string
    {
        return 'contracts.contracts';
    }

    public static function singular(): string
    {
        return __('Contract');
    }

    public static function newLabel(): string
    {
        return __('New contract');
    }

    public static function plural(): string
    {
        return __('Contracts');
    }

    public static function icon(): string
    {
        return 'contract';
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'reference', 'label' => __('Number')],
            ['key' => 'type', 'label' => __('Type')],
            ['key' => 'supplier', 'label' => __('Supplier')],
            ['key' => 'organisation', 'label' => __('Organisation')],
            ['key' => 'end_date', 'label' => __('End date')],
            ['key' => 'notice_date', 'label' => __('Cancel before')],
            ['key' => 'costs', 'label' => __('Costs')],
            ['key' => 'state', 'label' => __('Status')],
        ];
    }

    public function sorts(): array
    {
        return ['name' => 'name', 'reference' => 'reference', 'type' => self::sortByRelated('lookup_values', 'contract_type_id'), 'end_date' => 'end_date',
            'supplier' => self::sortByRelated('suppliers', 'supplier_id'), 'organisation' => self::sortByRelated('organisations', 'organisation_id')];
    }

    public function filters(): array
    {
        return [['key' => 'soort', 'label' => __('Type'), 'default' => 'alle', 'options' => ['alle' => __('All types')] + LookupValue::query()->list('contract_types')->active()->orderBy('position')->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => ['s'.$id => $n])->all()],
            ['key' => 'status', 'label' => __('Status'), 'default' => 'alle', 'options' => [
                'alle' => __('All contracts'), 'binnenkort' => __('Expiring soon (:count days)', ['count' => Contract::settings()['soon_days']]), 'verlopen' => __('Expired'), 'actief' => __('Active (not expired)'),
            ]]];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        $today = now()->toDateString();
        if (preg_match('/^s(\d+)$/', (string) ($values['soort'] ?? ''), $m)) {
            $query->where('contract_type_id', (int) $m[1]);
        }
        match ($values['status'] ?? 'alle') {
            'binnenkort' => $query->whereBetween('end_date', [$today, now()->addDays(Contract::settings()['soon_days'])->toDateString()]),
            'verlopen' => $query->where('end_date', '<', $today),
            'actief' => $query->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $today)),
            default => null,
        };
    }

    public function search(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('name', 'ilike', "%{$term}%")->orWhere('reference', 'ilike', "%{$term}%"));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderByRaw('end_date is null')->orderBy('end_date')->orderBy('name');
    }

    public function query(): Builder
    {
        return Contract::query()->with(['supplier:id,name', 'organisation:id,name', 'contactPerson', 'attachments', 'linkedAssets', 'contractType']);
    }

    public function row(Model $m): array
    {
        /** @var Contract $m */
        return [
            'name' => $m->name, 'reference' => $m->reference, 'type' => $m->contractType?->name, 'supplier' => $m->isSale() ? null : $m->supplier?->name, 'organisation' => $m->organisation?->name,
            'end_date' => $m->end_date?->format('d-m-Y'), 'notice_date' => $m->noticeDate()?->format('d-m-Y'), 'costs' => $m->costsText(),
            'state' => self::stateLabel($m),
        ];
    }

    public function rowFlags(Model $m): array
    {
        /** @var Contract $m */
        return ['danger' => $m->state() === 'expired' && ! $m->archived_at];
    }

    public static function stateLabel(Contract $m): string
    {
        return match ($m->state()) {
            'expired' => __('Expired'), 'soon' => __('Expiring soon'), 'none' => __('No end date'),
            default => __('Active'),
        }.($m->auto_renew ? ' · '.__('renews automatically') : '');
    }

    public function title(Model $m): string
    {
        return (string) $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        /** @var Contract $m */
        if (! $m->exists) {
            return null;
        }

        return implode(' · ', array_filter([
            self::stateLabel($m),
            $m->end_date ? __('End date :date', ['date' => $m->end_date->format('d-m-Y')]) : null,
            $m->noticeDate() ? __('Cancel before :date', ['date' => $m->noticeDate()->format('d-m-Y')]) : null,
            $m->reminderDate() ? __('Reminder :date', ['date' => $m->reminderDate()->format('d-m-Y')]) : null,
        ]));
    }

    public function code(Model $m): ?string
    {
        return $m->reference;
    }

    public function sections(): array
    {
        $default = Contract::settings()['remind_days'];
        // Soort contract (opzoeklijst): bij een verkoopsoort de klant, anders de leverancier
        $all = LookupValue::query()->list('contract_types')->active()->orderBy('position')->get(['id', 'name', 'meta']);
        $types = $all->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->values()->all();
        $sale = $all->filter(fn ($v) => (bool) ($v->meta['sale'] ?? false))->map(fn ($v) => (string) $v->id)->values()->all();
        $purchase = ['', ...$all->reject(fn ($v) => (bool) ($v->meta['sale'] ?? false))->map(fn ($v) => (string) $v->id)->values()->all()];

        return [
            ['title' => __('Contract'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                self::text('reference', __('Number / reference')),
                ['name' => 'contract_type_id', 'label' => __('Type'), 'type' => 'lookup', 'options' => $types],
            ]],
            ['title' => __('Supplier'), 'showWhen' => ['contract_type_id' => $purchase], 'fields' => [
                self::relation('supplier_id', __('Supplier'), 'leveranciers'),
                self::relation('organisation_id', __('Organisation'), 'organisaties', ['help' => __('The organisation that uses the contract (usually your own organisation)')]),
                self::relation('contact_person_id', __('Contact person'), 'personen', ['help' => __('Your contact person at the supplier')]),
            ]],
            ['title' => __('Customer'), 'showWhen' => ['contract_type_id' => $sale], 'fields' => [
                ['name' => 'organisation_id', 'label' => __('Customer (organisation)'), 'type' => 'relation', 'resource' => 'organisaties', '_dup' => true],
                ['name' => 'contact_person_id', 'label' => __('Customer contact person'), 'type' => 'relation', 'resource' => 'personen', '_dup' => true],
            ]],
            ['title' => __('Explanatory note'), 'fields' => [
                ['name' => 'notes', 'label' => __('Explanatory note'), 'type' => 'richtext', 'hideLabel' => true, 'minHeight' => 110],
            ]],
            ['title' => __('Attachments'), 'existingOnly' => true, 'fields' => [
                ['name' => '_attachments', 'label' => __('Attachments'), 'type' => 'attachments', 'hideLabel' => true, 'base' => '/contracten',
                    'options' => LookupValue::query()->list('contract_attachment_types')->active()->orderBy('position')->get(['id', 'name'])->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->values()->all()],
            ]],
            ['title' => __('Term'), 'side' => 'right', 'fields' => [
                self::text('start_date', __('Effective date'), ['inputType' => 'date']),
                self::text('end_date', __('End date'), ['inputType' => 'date']),
                self::text('renewal_months', __('Renew by (months)'), ['inputType' => 'number', 'help' => __('Suggested when renewing')]),
                ['name' => 'auto_renew', 'label' => __('Renew automatically'), 'type' => 'checkbox', 'help' => __('Renew automatically on the end date; a reminder is then only sent before the notice date')],
                self::text('notice_amount', __('Notice period'), ['inputType' => 'number', 'placeholder' => __('0 = none')]),
                self::select('notice_unit', __('Unit'), ['months' => __('Months'), 'days' => __('Days')]),
            ]],
            ['title' => __('Costs'), 'side' => 'right', 'fields' => [
                self::text('costs', __('Amount (€)'), ['inputType' => 'number']),
                self::select('costs_period', __('Period'), array_map(fn ($l) => __($l), Contract::PERIODS)),
            ]],
            ['title' => __('Reminder'), 'side' => 'right', 'fields' => [
                self::text('remind_days', __('Days in advance'), ['inputType' => 'number', 'placeholder' => __('Empty = default (:value)', ['value' => $default]),
                    'help' => __('Before the notice date, or before the end date if there is no notice period')]),
                self::relation('operator_group_id', __('Operator group'), 'behandelaarsgroepen', ['help' => __('Empty = the default from Settings → Contract management')]),
                self::relation('operator_id', __('Operator'), 'behandelaars'),
            ]],
        ];
    }

    public function virtualFields(): array
    {
        return ['_attachments', '_objects'];
    }

    public function values(Model $m): array
    {
        /** @var Contract $m */
        $v = parent::values($m);
        $v['start_date'] = $m->start_date?->format('Y-m-d');
        $v['end_date'] = $m->end_date?->format('Y-m-d');
        $v['costs'] = $m->costs === null ? null : (string) (float) $m->costs;
        $v['_contract_id'] = $v['_record_id'] = $m->getKey();
        $v['_attachments'] = $m->exists ? $m->attachments->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'size' => $a->size,
            'url' => "/contracten/bijlagen/{$a->id}", 'viewable' => (bool) preg_match('#^(image/(png|jpe?g|gif|webp)|application/pdf)$#', (string) $a->mime),
            'category' => $a->category_id ? (string) $a->category_id : ''])->values()->all() : [];
        $v['_objects'] = $m->exists && Modules::enabled('assets') ? $m->linkedAssetRows() : [];

        return $v;
    }

    public function defaults(): array
    {
        return ['contract_type_id' => LookupValue::query()->list('contract_types')->active()->orderBy('position')->value('id'), 'renewal_months' => 12, 'notice_amount' => 0, 'notice_unit' => 'months', 'auto_renew' => false, 'costs_period' => 'year', 'notes' => '',
            '_attachments' => [], '_objects' => []];
    }

    public function rules(?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:200'], 'reference' => ['nullable', 'string', 'max:100'], 'contract_type_id' => ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', 'contract_types')],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')],
            'organisation_id' => ['nullable', 'integer', Rule::exists('organisations', 'id')],
            'contact_person_id' => ['nullable', 'integer', Rule::exists('persons', 'id')],
            'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'renewal_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'notice_amount' => ['nullable', 'integer', 'min:0', 'max:730'], 'notice_unit' => ['nullable', Rule::in(['days', 'months'])],
            'auto_renew' => ['boolean'],
            'costs' => ['nullable', 'numeric', 'min:0', 'max:9999999999'], 'costs_period' => ['nullable', Rule::in(array_keys(Contract::PERIODS))],
            'notes' => ['nullable', 'string', 'max:100000'],
            'remind_days' => ['nullable', 'integer', 'min:0', 'max:730'],
            'operator_group_id' => ['nullable', 'integer', Rule::exists('operator_groups', 'id')],
            'operator_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ];
    }

    public function fill(Model $model, array $data): void
    {
        $data['notes'] = Html::isEmpty($data['notes'] ?? null) ? null : Html::clean((string) $data['notes']);
        $data['renewal_months'] = (int) ($data['renewal_months'] ?? 12) ?: 12;
        $data['notice_amount'] = (int) ($data['notice_amount'] ?? 0);
        $data['notice_unit'] = $data['notice_unit'] ?? 'months';
        $data['costs_period'] = $data['costs_period'] ?? 'year';
        // Verkoopsoort: geen leverancier
        if (! empty($data['contract_type_id']) && in_array((int) $data['contract_type_id'], Contract::saleTypeIds(), true)) {
            $data['supplier_id'] = null;
        }
        foreach (['remind_days', 'costs'] as $k) {
            if (array_key_exists($k, $data) && ($data[$k] === '' || $data[$k] === null)) {
                $data[$k] = null;
            }
        }
        $model->fill(collect($data)->only($this->fillable())->all());
        $model->save();
    }

    public function actions(Model $model): array
    {
        /** @var Contract $model */
        if ($model->archived_at || ! request()->user()?->permits(static::permission(), 'write')) {
            return [];
        }

        return [[
            'label' => __('Renew'), 'icon' => 'contract', 'url' => "/contracten/{$model->getKey()}/verlengen", 'button' => true, 'method' => 'post',
            'input' => ['field' => 'end_date', 'type' => 'date', 'label' => __('New end date'), 'title' => __('Renew contract'), 'confirmLabel' => __('Renew'),
                'value' => $model->proposedEnd()?->format('Y-m-d') ?? now()->addMonthsNoOverflow(max(1, (int) $model->renewal_months))->format('Y-m-d'),
                'message' => $model->end_date ? __('Current end date: :date. Proposal: one term (:months months) later.', ['date' => $model->end_date->format('d-m-Y'), 'months' => (int) $model->renewal_months]) : null],
        ]];
    }

    public function tabs(Model $model): array
    {
        /** @var Contract $model */
        $g = __('Links');

        return [
            RelatedList::make('meldingen', __('Tickets'), $model->linkedTickets()->latest('tickets.id')->limit(200)->get(), TicketResource::class, null, 'linkedTickets', $g),
            ...(Modules::enabled('changes') ? [RelatedList::make('wijzigingen', __('Changes'), $model->linkedChanges()->latest('changes.id')->limit(200)->get(), ChangeResource::class, null, 'linkedChanges', $g)] : []),
            ...(Modules::enabled('problems') ? [RelatedList::make('problemen', __('Problems'), $model->linkedProblems()->latest('problems.id')->limit(200)->get(), ProblemResource::class, null, 'linkedProblems', $g)] : []),
            // Objecten als gewone tabel tussen de andere koppelingen (zoals bij een melding)
            ...(Modules::enabled('assets') ? [RelatedList::make('objecten', __('Objects'), $model->linkedAssets()->with('type')->orderBy('number')->get(), AssetListResource::class, null, 'linkedAssets', $g)] : []),
            RelatedList::make('personen', __('Persons'), $model->persons()->orderBy('last_name')->get(), PersonResource::class, null, 'persons', $g),
        ];
    }

    /** Voorbeeld onder het overzicht: alles wat je wilt weten zonder de kaart te openen. */
    public function preview(Model $m): array
    {
        /** @var Contract $m */
        $sale = $m->isSale();
        $lines = fn (array $rows) => implode("\n", array_filter(array_map(fn ($k, $v) => filled($v) ? "{$k}: {$v}" : null, array_keys($rows), $rows)));
        $notice = $m->notice_amount ? ($m->notice_unit === 'days' ? trans_choice(':count day|:count days', (int) $m->notice_amount) : trans_choice(':count month|:count months', (int) $m->notice_amount)) : null;
        $reminder = $m->linkedTickets()->where('tickets.contract_id', $m->id)->latest('tickets.id')->first() ?? $m->reminderTickets()->latest('id')->first();
        $objects = $m->linkedAssets->map(fn ($a) => $a->number)->implode(', ');

        return [
            [__('Contract'), $lines([
                __('Type') => $m->contractType?->name, __('Number') => $m->reference,
                __('Supplier') => $sale ? null : $m->supplier?->name, ($sale ? __('Customer') : __('Organisation')) => $m->organisation?->name,
                __('Contact person') => $m->contactPerson?->display_name, __('Objects') => $objects,
            ])],
            [__('Term'), $lines([
                __('Starts') => $m->start_date?->format('d-m-Y'), __('Ends') => $m->end_date?->format('d-m-Y'),
                __('Renew by') => $m->renewal_months ? __(':count months', ['count' => $m->renewal_months]) : null, __('Renew automatically') => $m->auto_renew ? __('yes') : __('no'),
                __('Notice period') => $notice, __('Cancel before') => $m->noticeDate()?->format('d-m-Y'),
            ])],
            [__('Costs and reminder'), $lines([
                __('Costs') => $m->costsText(), __('Reminder on') => $m->reminderDate()?->format('d-m-Y'),
                __('Last reminder') => $reminder ? $reminder->number.' '.$reminder->subject : null,
            ]), ...($reminder ? [[['text' => __('Open ticket :number', ['number' => $reminder->number]), 'url' => '/meldingen/'.$reminder->id]]] : [[]])],
            [__('Explanation and attachments'), trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>'], "\n", (string) $m->notes))))
                ?: ($m->attachments->isEmpty() ? '' : __('Attachments:')), $m->attachments->map(fn ($a) => ['text' => $a->name, 'url' => "/contracten/bijlagen/{$a->id}", 'external' => true])->values()->all()],
        ];
    }

    public function summary(Builder $query): ?string
    {
        $totals = (clone $query)->with('contractType:id,name')->get(['id', 'contract_type_id', 'costs', 'costs_period'])
            ->groupBy(fn (Contract $c) => $c->contractType?->name ?? __('No type'))->map(fn ($g) => $g->sum(fn (Contract $c) => $c->yearlyCosts()));
        $fmt = fn (float $v) => '€ '.number_format($v, 0, ',', '.');
        $parts = $totals->filter(fn ($v) => $v > 0)->map(fn ($v, $l) => __(':type :amount per year', ['type' => $l, 'amount' => $fmt($v)]));

        return $parts->isEmpty() ? null : __('Costs: :list', ['list' => $parts->implode(' · ')]);
    }
}
