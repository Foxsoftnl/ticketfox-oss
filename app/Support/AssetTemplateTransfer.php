<?php

namespace App\Support;

use App\Models\AssetDataset;
use App\Models\AssetField;
use App\Models\AssetType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Middelsoorten (asset-sjablonen) exporteren naar één bestand en importeren in een andere omgeving, bv. om een
 * sjabloon met een klant te delen. Het bestand bevat de middelsoorten met hun kaartindeling, de gebruikte velden
 * (met keuzelijsten) en de datasets. Bij importeren kies je per middelsoort of hij mee moet.
 */
class AssetTemplateTransfer
{
    public const FORMAT = 'ticketfox-middelsoorten';

    /** @param  list<int>|null  $ids  null = alle actieve middelsoorten */
    public static function export(?array $ids): array
    {
        $types = AssetType::query()->whereNull('archived_at')->when($ids, fn ($q) => $q->whereIn('id', $ids))->orderBy('name')->get();
        $keys = $types->flatMap(fn (AssetType $t) => $t->fieldKeys())->unique()->values();
        $datasets = AssetDataset::query()->whereIn('id', $types->flatMap(fn (AssetType $t) => $t->datasetIds())->unique())->get()->keyBy('id');

        return [
            'format' => self::FORMAT, 'version' => 1, 'exported_at' => now()->toIso8601String(), 'source' => CompanyName::get(),
            'fields' => AssetField::query()->whereIn('key', $keys)->orderBy('key')->get()->mapWithKeys(fn (AssetField $f) => [$f->key => [
                'label' => $f->label, 'type' => $f->type, 'options' => $f->options ?? [], 'max_length' => $f->max_length, 'unique' => $f->unique,
            ]])->all(),
            'datasets' => $datasets->mapWithKeys(fn (AssetDataset $d) => ['d'.$d->id => ['name' => $d->name, 'columns' => $d->columns ?? []]])->all(),
            'types' => $types->map(fn (AssetType $t) => [
                'name' => $t->name, 'icon' => $t->icon, 'number_prefix' => $t->number_prefix, 'number_length' => $t->number_length,
                'auto_number' => (bool) $t->auto_number, 'summary_template' => $t->summary_template, 'portal_template' => $t->portal_template, 'portal_hidden' => (bool) $t->portal_hidden, 'layout_columns' => $t->layout_columns,
                // Datasetblokken verwijzen naar de dataset in dit bestand (niet naar een id van deze omgeving)
                'layout' => collect($t->cardLayout())->map(fn ($b) => ($b['kind'] === 'dataset')
                    ? ['kind' => 'dataset', 'column' => $b['column'], 'title' => $b['title'], 'fields' => [], 'dataset' => 'd'.$b['dataset_id']]
                    : $b)->all(),
            ])->values()->all(),
        ];
    }

    /**
     * @param  list<string>  $names  middelsoorten (naam) die geïmporteerd moeten worden
     * @param  list<string>  $update  bestaande middelsoorten (naam) die bijgewerkt mogen worden; andere bestaande worden overgeslagen
     * @return array{created: list<string>, updated: list<string>, skipped: list<string>, fields: int}
     */
    public static function import(array $data, array $names, array $update = [], bool $mergeOptions = true): array
    {
        if (($data['format'] ?? null) !== self::FORMAT || ! is_array($data['types'] ?? null)) {
            throw ValidationException::withMessages(['file' => __('This is not a TicketFox asset type export file.')]);
        }
        $wanted = collect($data['types'])->filter(fn ($t) => in_array($t['name'] ?? null, $names, true));
        $fieldTypes = array_keys(AssetField::TYPES);
        $result = ['created' => [], 'updated' => [], 'skipped' => [], 'fields' => 0];

        DB::transaction(function () use ($data, $wanted, $update, $fieldTypes, $mergeOptions, &$result) {
            $keyMap = [];
            $field = function (string $key) use ($data, $fieldTypes, $mergeOptions, &$keyMap, &$result) {
                if (isset($keyMap[$key])) {
                    return $keyMap[$key];
                }
                $def = $data['fields'][$key] ?? null;
                if (! $def || ! in_array($def['type'] ?? null, $fieldTypes, true) || ! preg_match('/^[a-z0-9_]{1,60}$/', $key)) {
                    return $keyMap[$key] = null;
                }
                $existing = AssetField::query()->where('key', $key)->first();
                if ($existing && $existing->type === $def['type']) {
                    // Zelfde veld: hergebruiken; ontbrekende keuzes van een opzoeklijst aanvullen
                    if ($existing->type === 'lookup' && $mergeOptions) {
                        $existing->update(['options' => array_values(array_unique([...($existing->options ?? []), ...array_map('strval', $def['options'] ?? [])]))]);
                    }

                    return $keyMap[$key] = $existing->key;
                }
                // Sleutel bestaat met een andere soort: onder een nieuwe sleutel aanmaken
                $new = $key;
                for ($i = 2; AssetField::where('key', $new)->exists(); $i++) {
                    $new = Str::limit($key, 55, '').'_'.$i;
                }
                AssetField::create(['key' => $new, 'label' => Str::limit((string) ($def['label'] ?? $key), 100, ''), 'type' => $def['type'],
                    'options' => $def['type'] === 'lookup' ? array_values(array_map('strval', $def['options'] ?? [])) : null,
                    'max_length' => $def['max_length'] ?? null, 'unique' => in_array($def['unique'] ?? null, ['type', 'all'], true) ? $def['unique'] : null]);
                $result['fields']++;

                return $keyMap[$key] = $new;
            };
            $datasetMap = [];
            $dataset = function (string $ref) use ($data, &$datasetMap) {
                if (isset($datasetMap[$ref])) {
                    return $datasetMap[$ref];
                }
                $def = $data['datasets'][$ref] ?? null;
                if (! $def) {
                    return $datasetMap[$ref] = null;
                }
                $columns = array_values(array_filter((array) ($def['columns'] ?? []), fn ($c) => isset($c['key'], $c['label'], $c['type']) && isset(AssetDataset::COLUMN_TYPES[$c['type']])));
                // Bestaat er al een dataset met dezelfde naam en kolommen: hergebruiken
                $same = AssetDataset::query()->where('name', $def['name'])->get()->first(fn ($d) => json_encode($d->columns ?? []) === json_encode($columns));

                return $datasetMap[$ref] = ($same ?? AssetDataset::create(['name' => Str::limit((string) $def['name'], 60, ''), 'columns' => $columns]))->id;
            };

            foreach ($wanted as $t) {
                $name = Str::limit(trim((string) $t['name']), 100, '');
                $existing = AssetType::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
                if ($existing && ! in_array($t['name'], $update, true)) {
                    $result['skipped'][] = $name;

                    continue;
                }
                $layout = collect($t['layout'] ?? [])->map(function ($b) use ($field, $dataset) {
                    if (($b['kind'] ?? 'fields') === 'dataset') {
                        $id = $dataset((string) ($b['dataset'] ?? ''));

                        return $id ? ['kind' => 'dataset', 'column' => $b['column'] ?? 'left', 'title' => $b['title'] ?? 'Dataset', 'fields' => [], 'dataset_id' => $id] : null;
                    }
                    $b['fields'] = collect($b['fields'] ?? [])->map(fn ($f) => ($k = $field((string) ($f['key'] ?? ''))) ? ['key' => $k, 'required' => (bool) ($f['required'] ?? false)] : null)->filter()->values()->all();

                    return $b;
                })->filter()->values()->all();
                // Samenvatting: veldsleutels omzetten als ze een andere sleutel kregen
                $summary = preg_replace_callback('/\{([a-z0-9_]+)\}/', fn ($m) => '{'.($field($m[1]) ?? $m[1]).'}', (string) ($t['summary_template'] ?? '')) ?: null;
                $portal = preg_replace_callback('/\{([a-z0-9_]+)\}/', fn ($m) => '{'.($field($m[1]) ?? $m[1]).'}', (string) ($t['portal_template'] ?? '')) ?: null;
                $values = [
                    'name' => $name, 'icon' => preg_match('/^[a-z0-9-]{1,40}$/', (string) ($t['icon'] ?? '')) ? $t['icon'] : 'box',
                    'number_prefix' => preg_match('/^[A-Za-z0-9\-\/. {}]{0,30}$/', (string) ($t['number_prefix'] ?? '')) ? (string) $t['number_prefix'] : '',
                    'number_length' => max(1, min(12, (int) ($t['number_length'] ?? 4))), 'auto_number' => (bool) ($t['auto_number'] ?? false),
                    'summary_template' => $summary, 'summary_fields' => AssetType::templateKeys((string) $summary), 'portal_template' => $portal, 'portal_hidden' => (bool) ($t['portal_hidden'] ?? false),
                    'layout_columns' => in_array($t['layout_columns'] ?? null, AssetType::LAYOUT_COLUMNS, true) ? $t['layout_columns'] : 'equal',
                    'layout' => AssetType::normalizeLayout($layout),
                ];
                if ($existing) {
                    $existing->update($values);
                    $result['updated'][] = $name;
                } else {
                    AssetType::create($values + ['number_next' => 1]);
                    $result['created'][] = $name;
                }
            }
        });

        return $result;
    }
}
