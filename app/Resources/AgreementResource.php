<?php

namespace App\Resources;

use App\Models\Agreement;
use App\Models\AgreementTemplate;
use App\Services\AgreementService;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Overeenkomsten (bv. leenlaptop): persoon, assets, sjabloon, status, ondertekening en pdf. */
class AgreementResource extends Resource
{
    public static function slug(): string
    {
        return 'overeenkomsten';
    }

    public static function model(): string
    {
        return Agreement::class;
    }

    public static function permission(): string
    {
        return 'contracts.agreements';
    }

    public static function singular(): string
    {
        return __('Agreement');
    }

    public static function newLabel(): string
    {
        return __('New agreement');
    }

    public static function plural(): string
    {
        return __('Agreements');
    }

    public static function icon(): string
    {
        return 'contract';
    }

    public function columns(): array
    {
        return [
            ['key' => 'person', 'label' => __('Person')], ['key' => 'assets', 'label' => __('Assets')], ['key' => 'template', 'label' => __('Template')],
            ['key' => 'status', 'label' => __('Status')], ['key' => 'signed_at', 'label' => __('Signed on')], ['key' => 'created_at', 'label' => __('Created')],
        ];
    }

    public function sorts(): array
    {
        return ['person' => self::sortByRelated('persons', 'person_id', 'last_name'), 'status' => 'status', 'signed_at' => 'signed_at', 'created_at' => 'created_at'];
    }

    public function filters(): array
    {
        return [['key' => 'status', 'label' => __('Status'), 'default' => 'alle', 'options' => ['alle' => __('All agreements')] + array_map(fn ($l) => __($l), Agreement::STATUSES)]];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        if (array_key_exists($values['status'] ?? '', Agreement::STATUSES)) {
            $query->where('status', $values['status']);
        }
    }

    public function query(): Builder
    {
        return Agreement::query()->with(['person', 'template', 'linkedAssets']);
    }

    public function search(Builder $query, string $term): void
    {
        $query->whereHas('person', fn ($q) => $q->where('last_name', 'ilike', "%{$term}%")->orWhere('first_name', 'ilike', "%{$term}%"));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderByRaw("status = 'to_sign' desc")->latest('id');
    }

    public function row(Model $m): array
    {
        /** @var Agreement $m */
        return ['person' => $m->person?->display_name, 'assets' => $m->linkedAssets->pluck('number')->implode(', '), 'template' => $m->template?->name,
            'status' => $m->statusLabel(), 'signed_at' => $m->signed_at?->format('d-m-Y H:i'), 'created_at' => $m->created_at?->format('d-m-Y')];
    }

    public function rowFlags(Model $m): array
    {
        return ['danger' => $m->status === 'to_sign' && $m->created_at?->lt(now()->subDays(7))];
    }

    public function title(Model $m): string
    {
        /** @var Agreement $m */
        return $m->exists ? ($m->template?->name ?? __('Agreement')).' – '.$m->person?->display_name : __('Agreement');
    }

    public function subtitle(Model $m): ?string
    {
        /** @var Agreement $m */
        if (! $m->exists) {
            return null;
        }

        return implode(' · ', array_filter([$m->statusLabel(),
            $m->signed_at ? ($m->signed_via === 'paper'
                ? __('Signed on :date by :name (on paper)', ['date' => $m->signed_at->format('d-m-Y H:i'), 'name' => $m->signed_name])
                : __('Signed on :date by :name (self-service portal)', ['date' => $m->signed_at->format('d-m-Y H:i'), 'name' => $m->signed_name])) : null,
            $m->ended_at ? __('Ended on :date', ['date' => $m->ended_at->format('d-m-Y')]) : null]));
    }

    public function preview(Model $m): array
    {
        /** @var Agreement $m */
        return [[__('Text'), trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], "\n", app(AgreementService::class)->render($m)))))]];
    }

    public function sections(): array
    {
        return [
            ['title' => __('Agreement'), 'fields' => [
                self::relation('person_id', __('Person'), 'personen', ['required' => true]),
                ['name' => 'agreement_template_id', 'label' => __('Template'), 'type' => 'lookup', 'required' => true,
                    'options' => AgreementTemplate::query()->active()->where('active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($t) => ['value' => $t->id, 'label' => $t->name])->values()->all()],
            ]],
            ...(Modules::enabled('assets') ? [['title' => __('Assets'), 'existingOnly' => true, 'fields' => [
                ['name' => '_objects', 'label' => __('Assets'), 'type' => 'objects', 'hideLabel' => true, 'base' => '/overeenkomsten'],
            ]]] : []),
            ['title' => __('PDF and scans'), 'side' => 'right', 'existingOnly' => true, 'fields' => [
                ['name' => '_attachments', 'label' => __('Attachments'), 'type' => 'attachments', 'hideLabel' => true, 'base' => '/overeenkomsten'],
            ]],
        ];
    }

    public function virtualFields(): array
    {
        return ['_attachments', '_objects'];
    }

    public function values(Model $m): array
    {
        /** @var Agreement $m */
        $v = parent::values($m);
        $v['_record_id'] = $m->getKey();
        $v['_attachments'] = $m->exists ? $m->attachments->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'size' => $a->size, 'url' => "/overeenkomsten/bijlagen/{$a->id}",
            'viewable' => (bool) preg_match('#^(image/(png|jpe?g|gif|webp)|application/pdf)$#', (string) $a->mime)])->values()->all() : [];
        $v['_objects'] = $m->exists ? $m->linkedAssetRows() : [];

        return $v;
    }

    public function defaults(): array
    {
        return ['agreement_template_id' => AgreementTemplate::query()->active()->where('active', true)->orderBy('id')->value('id'), '_attachments' => [], '_objects' => []];
    }

    public function rules(?Model $model): array
    {
        return ['person_id' => ['required', 'integer', Rule::exists('persons', 'id')],
            'agreement_template_id' => ['required', 'integer', Rule::exists('agreement_templates', 'id')]];
    }

    public function fill(Model $model, array $data): void
    {
        /** @var Agreement $model */
        // Na ondertekenen ligt de inhoud vast
        if ($model->exists && $model->status !== 'to_sign') {
            return;
        }
        $model->fill(collect($data)->only($this->fillable())->all());
        $model->status ??= 'to_sign';
        $model->save();
    }

    public function actions(Model $model): array
    {
        /** @var Agreement $model */
        if (! $model->exists || ! request()->user()?->permits(static::permission(), 'write')) {
            return [];
        }
        // Ondertekend: met de hand beëindigen (bv. persoon uit dienst, laptop al terug); beëindigd: weer actief maken
        if ($model->status === 'signed') {
            return [['label' => __('End agreement'), 'icon' => 'contract', 'url' => "/overeenkomsten/{$model->getKey()}/beeindigen", 'button' => true, 'method' => 'post',
                'input' => ['field' => 'reason', 'title' => __('End the agreement'), 'label' => __('Reason (optional)'), 'value' => '', 'confirmLabel' => __('End agreement'),
                    'message' => __('The agreement gets the status Ended. This normally happens automatically once all assets have been returned.')]]];
        }
        if ($model->status === 'ended') {
            return [['label' => __('Reopen'), 'icon' => 'contract', 'url' => "/overeenkomsten/{$model->getKey()}/heropenen", 'button' => true, 'method' => 'post',
                'input' => ['field' => 'reason', 'title' => __('Reopen the agreement'), 'label' => __('Reason (optional)'), 'value' => '', 'confirmLabel' => __('Reopen'),
                    'message' => __('The agreement becomes active again with the status Signed.')]]];
        }
        if ($model->status !== 'to_sign') {
            return [];
        }

        return [
            ['label' => __('Send agreement'), 'icon' => 'mail', 'url' => "/overeenkomsten/{$model->getKey()}/versturen", 'button' => true, 'method' => 'post'],
            ['label' => __('Signed on paper'), 'icon' => 'contract', 'url' => "/overeenkomsten/{$model->getKey()}/papier", 'button' => true, 'method' => 'post',
                'input' => ['field' => 'signed_name', 'title' => __('Signed on paper'), 'label' => __('Name of the signatory'), 'value' => (string) $model->person?->display_name,
                    'confirmLabel' => __('Record signature'), 'message' => __('Upload the scan of the signed agreement under PDF and scans. TicketFox also creates a PDF with the text and the registration.')]],
        ];
    }
}
