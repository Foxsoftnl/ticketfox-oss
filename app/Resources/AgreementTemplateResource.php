<?php

namespace App\Resources;

use App\Models\AgreementTemplate;
use App\Support\Html;
use Illuminate\Database\Eloquent\Model;

/** Sjablonen voor overeenkomsten (Contractbeheer → Overeenkomsten → Sjablonen). */
class AgreementTemplateResource extends Resource
{
    public static function slug(): string
    {
        return 'overeenkomstsjablonen';
    }

    public static function model(): string
    {
        return AgreementTemplate::class;
    }

    public static function permission(): string
    {
        return 'contracts.settings';
    }

    public static function singular(): string
    {
        return __('Agreement template');
    }

    public static function newLabel(): string
    {
        return __('New agreement template');
    }

    public static function plural(): string
    {
        return __('Agreement templates');
    }

    public static function icon(): string
    {
        return 'file';
    }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => __('Name')], ['key' => 'active', 'label' => __('Active')]];
    }

    public function row(Model $m): array
    {
        return ['name' => $m->name, 'active' => $m->active ? __('Yes') : __('No')];
    }

    public function title(Model $m): string
    {
        return (string) $m->name;
    }

    public function sections(): array
    {
        return [
            ['title' => __('Template'), 'fields' => [
                self::text('name', __('Name'), ['required' => true, 'autofocus' => true]),
                ['name' => 'active', 'label' => __('Active'), 'type' => 'checkbox'],
                ['name' => 'kind', 'label' => __('Type'), 'type' => 'select', 'options' => array_map(fn ($l) => __($l), AgreementTemplate::KINDS),
                    'help' => __('Text: write it here using placeholders. PDF file: upload your own document that the person reads and signs in the portal.')],
            ]],
            ['title' => __('PDF file'), 'wide' => true, 'existingOnly' => true, 'showWhen' => ['kind', 'pdf'], 'fields' => [
                ['name' => '_attachments', 'label' => __('PDF file'), 'type' => 'attachments', 'hideLabel' => true, 'base' => '/overeenkomstsjablonen',
                    'help' => __('Upload the agreement as a PDF. If there are several, the most recently uploaded one applies.')],
            ]],
            ['title' => __('Text'), 'wide' => true, 'showWhen' => ['kind', 'text'], 'fields' => [
                ['name' => 'body', 'label' => __('Text'), 'type' => 'richtext', 'hideLabel' => true, 'minHeight' => 260,
                    'help' => __('Placeholders: :list (the name, organisation, the first asset and its serial number, a list of all assets and the date).', ['list' => implode(' ', AgreementTemplate::PLACEHOLDERS)])],
            ]],
        ];
    }

    public function defaults(): array
    {
        return ['active' => true, 'body' => '', 'kind' => 'text', '_attachments' => []];
    }

    public function virtualFields(): array
    {
        return ['_attachments'];
    }

    public function values(Model $m): array
    {
        /** @var AgreementTemplate $m */
        $v = parent::values($m);
        $v['_record_id'] = $m->getKey();
        $v['_attachments'] = $m->exists ? $m->attachments->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'size' => $a->size, 'url' => "/overeenkomstsjablonen/bijlagen/{$a->id}",
            'viewable' => $a->mime === 'application/pdf'])->values()->all() : [];

        return $v;
    }

    public function rules(?Model $model): array
    {
        return ['name' => ['required', 'string', 'max:150'], 'active' => ['boolean'], 'body' => ['nullable', 'string', 'max:100000'],
            'kind' => ['required', 'in:'.implode(',', array_keys(AgreementTemplate::KINDS))]];
    }

    public function fill(Model $model, array $data): void
    {
        $data['body'] = Html::isEmpty($data['body'] ?? null) ? null : Html::clean((string) $data['body']);
        $model->fill(collect($data)->only($this->fillable())->all());
        $model->save();
    }
}
