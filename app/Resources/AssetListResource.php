<?php

namespace App\Resources;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Model;

/**
 * Alleen voor lijsten van middelen in tabbladen (Koppelingen → Middelen).
 * Niet in de Registry: de assetkaart heeft eigen routes (/assets/{id}).
 */
class AssetListResource extends Resource
{
    public static function slug(): string
    {
        return 'assets';
    }

    public static function model(): string
    {
        return Asset::class;
    }

    public static function permission(): string
    {
        return 'assets.assets';
    }

    public static function singular(): string
    {
        return __('Asset');
    }

    public static function plural(): string
    {
        return __('Assets');
    }

    public static function icon(): string
    {
        return 'asset';
    }

    public function columns(): array
    {
        return [
            ['key' => 'number', 'label' => __('Asset ID')],
            ['key' => 'type', 'label' => __('Type')],
            ['key' => 'summary', 'label' => __('Summary')],
            ['key' => 'status', 'label' => __('Status')],
        ];
    }

    public function row(Model $m): array
    {
        return ['number' => $m->number, 'type' => $m->type?->name, 'summary' => $m->summary, 'status' => $m->operational ? __('Operational') : __('Not operational')];
    }

    public function sections(): array
    {
        return [];
    }

    public function rules(?Model $model): array
    {
        return [];
    }

    public function title(Model $m): string
    {
        return $m->number;
    }
}
