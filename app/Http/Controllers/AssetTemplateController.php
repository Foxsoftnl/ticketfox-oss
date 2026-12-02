<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetDataset;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Support\AssetTemplateTransfer;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sjabloondesigner (ontwerpmodus): middelsoorten met blokken en velden,
 * nummering en samenvatting. Velden komen uit een gedeelde bibliotheek en zijn herbruikbaar.
 */
class AssetTemplateController extends Controller
{
    protected function can(Request $request, string $action): void
    {
        abort_unless($request->user()->permits('assets.settings', $action), 403, __('You do not have permission for the Template designer.'));
    }

    public function index(Request $request): Response|RedirectResponse
    {
        $this->can($request, 'read');
        $first = AssetType::query()->active()->orderBy('name')->value('id');

        return $first ? redirect("/assets/sjablonen/{$first}") : $this->render($request, null);
    }

    public function show(Request $request, AssetType $type): Response
    {
        $this->can($request, 'read');

        return $this->render($request, $type);
    }

    protected function render(Request $request, ?AssetType $type): Response
    {
        return Inertia::render('assets/designer', [
            'types' => AssetType::query()->orderBy('name')->withCount('assets')->get()->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'icon' => $t->icon, 'count' => $t->assets_count, 'archived' => (bool) $t->archived_at]),
            'designer' => $type ? $this->designerData($type) : null,
            'canWrite' => $request->user()->permits('assets.settings', 'write'),
        ]);
    }

    /** Alles wat de ontwerpmodus nodig heeft (ook gebruikt op de assetkaart: "Ontwerpmodus openen"). */
    public function designerData(AssetType $type): array
    {
        $types = AssetType::query()->get();

        return [
            'type' => [
                'id' => $type->id, 'name' => $type->name, 'icon' => $type->icon, 'archived' => (bool) $type->archived_at,
                'number_prefix' => $type->number_prefix, 'number_length' => $type->number_length, 'number_next' => $type->number_next,
                'auto_number' => $type->auto_number, 'summary_fields' => $type->summary_fields ?? [], 'summary_template' => $type->summaryTemplate(), 'portal_template' => (string) $type->portal_template, 'portal_hidden' => (bool) $type->portal_hidden, 'layout' => $type->cardLayout(), 'layout_columns' => $type->layout_columns ?? 'equal',
            ],
            'fields' => AssetField::query()->orderBy('label')->get()->map(fn ($f) => [
                'key' => $f->key, 'label' => $f->label, 'type' => $f->type, 'options' => $f->options ?? [], 'max_length' => $f->max_length, 'unique' => $f->unique,
                'used_in' => $types->filter(fn ($t) => in_array($f->key, $t->fieldKeys(), true))->pluck('name')->values(),
            ]),
            'fieldTypes' => collect(AssetField::TYPES)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
            // Datasets: om te tonen in dit sjabloon en om te hergebruiken ("Bestaande dataset hergebruiken")
            'datasets' => AssetDataset::query()->orderBy('name')->get()->map(fn (AssetDataset $d) => [
                'id' => $d->id, 'name' => $d->name, 'columns' => $d->columns ?? [],
                'used_in' => $types->filter(fn ($t) => in_array($d->id, $t->datasetIds(), true))->pluck('name')->values(),
            ]),
            'columnTypes' => collect(AssetDataset::COLUMN_TYPES)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values(),
        ];
    }

    /** Middelsoorten exporteren naar een bestand (om te delen met een klant of een andere omgeving). */
    public function export(Request $request): StreamedResponse
    {
        $this->can($request, 'read');
        $ids = array_map('intval', (array) $request->query('ids', [])) ?: null;
        $json = json_encode(AssetTemplateTransfer::export($ids), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response()->streamDownload(fn () => print ($json), 'middelsoorten-'.now()->format('Y-m-d').'.json', ['Content-Type' => 'application/json']);
    }

    /** Middelsoorten importeren uit een exportbestand; alleen de aangevinkte, bestaande alleen bijwerken als dat is aangevinkt. */
    public function import(Request $request): RedirectResponse
    {
        $this->can($request, 'write');
        $v = $request->validate([
            'data' => ['required', 'string', 'max:5000000'],
            'names' => ['required', 'array', 'min:1'], 'names.*' => ['string', 'max:100'],
            'update' => ['array'], 'update.*' => ['string', 'max:100'],
            'merge_options' => ['boolean'],
        ], ['names.required' => __('Tick at least one asset type.')]);
        $data = json_decode($v['data'], true);
        if (! is_array($data)) {
            throw ValidationException::withMessages(['data' => __('The file could not be read.')]);
        }
        $r = AssetTemplateTransfer::import($data, $v['names'], $v['update'] ?? [], (bool) ($v['merge_options'] ?? true));
        $parts = array_filter([
            $r['created'] ? __(':count created', ['count' => count($r['created'])]) : null,
            $r['updated'] ? __(':count updated', ['count' => count($r['updated'])]) : null,
            $r['skipped'] ? __(':count skipped (already existed)', ['count' => count($r['skipped'])]) : null,
            $r['fields'] ? __(':count new fields', ['count' => $r['fields']]) : null,
        ]);

        return back();
    }

    public function storeType(Request $request): RedirectResponse
    {
        $this->can($request, 'write');
        $data = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('asset_types', 'name')]]);
        $prefix = Str::upper(Str::substr(Str::slug($data['name'], ''), 0, 3)).'-{YY}';
        $type = AssetType::create(['name' => $data['name'], 'number_prefix' => $prefix, 'layout' => AssetType::normalizeLayout([['title' => __('Card details', [], Locales::default()), 'fields' => []]])]);

        return redirect("/assets/sjablonen/{$type->id}");
    }

    public function updateType(Request $request, AssetType $type): RedirectResponse
    {
        $this->can($request, 'write');
        $keys = AssetField::pluck('key')->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('asset_types', 'name')->ignore($type->id)],
            'number_prefix' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-\/. {}]*$/'],
            'number_length' => ['required', 'integer', 'min:1', 'max:12'],
            'number_next' => ['required', 'integer', 'min:1'],
            'auto_number' => ['boolean'],
            'icon' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/'], // iconenbibliotheek staat in de frontend (asset-icon.tsx)
            'summary_fields' => ['array'],
            'summary_fields.*' => [Rule::in($keys)],
            'summary_template' => ['nullable', 'string', 'max:300'],
            // Omschrijving in de selfserviceportal (Mijn objecten)
            'portal_template' => ['nullable', 'string', 'max:300'],
            'portal_hidden' => ['sometimes', 'boolean'],
            'layout' => ['array'],
            'layout_columns' => ['sometimes', Rule::in(AssetType::LAYOUT_COLUMNS)],
            'layout.*.kind' => ['sometimes', Rule::in(['fields', 'dataset', ...array_keys(AssetType::WIDGETS)])],
            'layout.*.dataset_id' => ['nullable', 'integer'],
            // Datasets (tabelblokken) die in dit sjabloon staan: bestaande (id > 0) bijwerken, nieuwe (id < 0) aanmaken
            'datasets' => ['array', 'max:20'],
            'datasets.*.id' => ['required', 'integer'],
            'datasets.*.name' => ['required', 'string', 'max:60'],
            'datasets.*.columns' => ['array', 'max:20'],
            'datasets.*.columns.*.key' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/'],
            'datasets.*.columns.*.label' => ['required', 'string', 'max:60'],
            'datasets.*.columns.*.type' => ['required', Rule::in(array_keys(AssetDataset::COLUMN_TYPES))],
            'datasets.*.columns.*.options' => ['array', 'max:200'],
            'datasets.*.columns.*.options.*' => ['string', 'max:100'],
            'layout.*.column' => ['sometimes', Rule::in(['left', 'right'])],
            'layout.*.title' => ['required', 'string', 'max:60'],
            'layout.*.fields' => ['array'],
            'layout.*.fields.*.key' => ['required', Rule::in($keys)],
            'layout.*.fields.*.required' => ['boolean'],
        ]);
        // Samenvattingstekst: alleen bestaande velden; summary_fields volgt de velden uit de tekst
        if (array_key_exists('summary_template', $data)) {
            $template = trim((string) $data['summary_template']);
            $unknown = array_diff(AssetType::templateKeys($template), $keys);
            if ($unknown) {
                throw ValidationException::withMessages(['summary_template' => __('Unknown field in the summary: :fields.', ['fields' => '{'.implode('}, {', $unknown).'}'])]);
            }
            $data['summary_template'] = $template ?: null;
            $data['summary_fields'] = AssetType::templateKeys($template);
        }
        if (array_key_exists('portal_template', $data)) {
            $template = trim((string) $data['portal_template']);
            $unknown = array_diff(AssetType::templateKeys($template), $keys);
            if ($unknown) {
                throw ValidationException::withMessages(['portal_template' => __('Unknown field in the description for the self-service portal: :fields.', ['fields' => '{'.implode('}, {', $unknown).'}'])]);
            }
            $data['portal_template'] = $template ?: null;
        }
        $used = collect($data['layout'] ?? [])->flatMap(fn ($b) => collect($b['fields'] ?? [])->pluck('key'));
        if ($used->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['layout' => __('A field may appear only once in a template.')]);
        }
        $widgets = collect($data['layout'] ?? [])->pluck('kind')->filter(fn ($k) => $k && ! in_array($k, ['fields', 'dataset'], true));
        if ($widgets->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['layout' => __('A widget may appear only once on the card.')]);
        }
        if (array_key_exists('layout', $data)) {
            $data['layout'] = AssetType::normalizeLayout($this->saveDatasets($data['layout'], $data['datasets'] ?? []));
        }
        unset($data['datasets']);
        $type->fill([...$data, 'number_prefix' => $data['number_prefix'] ?? '']);
        $type->save();

        // Samenvatting van bestaande middelen bijwerken
        $type->assets()->each(function (Asset $a) use ($type) {
            $a->setRelation('type', $type);
            $a->refreshSummary();
            $a->saveQuietly();
        });

        return back();
    }

    /**
     * Datasets uit de ontwerpmodus opslaan en de blokken naar de echte id's laten wijzen.
     * Nieuw (negatief id) → aanmaken; bestaand → naam/kolommen bijwerken (geldt voor alle sjablonen waar hij in staat).
     *
     * @param  array<int, array<string, mixed>>  $layout
     * @param  array<int, array<string, mixed>>  $datasets
     * @return array<int, array<string, mixed>>
     */
    protected function saveDatasets(array $layout, array $datasets): array
    {
        $ids = [];
        foreach ($datasets as $d) {
            $columns = collect($d['columns'] ?? [])->unique('key')->map(fn ($c) => [
                'key' => $c['key'], 'label' => $c['label'], 'type' => $c['type'],
                'options' => $c['type'] === 'lookup' ? array_values(array_unique(array_filter(array_map('trim', $c['options'] ?? [])))) : [],
            ])->values()->all();
            $model = $d['id'] > 0 ? AssetDataset::find($d['id']) : null;
            $model ??= new AssetDataset;
            $model->fill(['name' => $d['name'], 'columns' => $columns])->save();
            $ids[$d['id']] = $model->id;
        }
        $seen = [];
        foreach ($layout as $i => $b) {
            if (($b['kind'] ?? '') !== 'dataset') {
                continue;
            }
            $id = $ids[$b['dataset_id'] ?? 0] ?? (AssetDataset::whereKey($b['dataset_id'] ?? 0)->exists() ? (int) $b['dataset_id'] : null);
            if (! $id) {
                throw ValidationException::withMessages(['layout' => __('Dataset ":title" does not exist (any more).', ['title' => $b['title']])]);
            }
            if (in_array($id, $seen, true)) {
                throw ValidationException::withMessages(['layout' => __('A dataset may appear only once in a template.')]);
            }
            $seen[] = $id;
            $layout[$i]['dataset_id'] = $id;
        }

        return $layout;
    }

    public function archiveType(Request $request, AssetType $type): RedirectResponse
    {
        $this->can($request, 'write');
        if ($type->archived_at) {
            $type->restore();

            return back();
        }
        $reasonId = AssetType::archiveReasonFrom($request);
        $type->archive($reasonId);
        // Optioneel: alle assets van deze soort ook archiveren (met een regel in hun geschiedenis)
        $count = 0;
        if ($request->boolean('assets')) {
            $type->assets()->whereNull('archived_at')->get()->each(function ($asset) use ($request, $reasonId, &$count) {
                $asset->archive($reasonId);
                $asset->history()->create(['user_id' => $request->user()->id, 'event' => 'archived', 'new' => trim(($asset->archiveReasonName() ?? '').' – '.__('asset type archived'), ' –')]);
                $count++;
            });
        }

        return back();
    }

    /** Middelsoort definitief verwijderen: alleen zonder assets (anders archiveren, dan blijven de gegevens bewaard). */
    public function destroyType(Request $request, AssetType $type): RedirectResponse
    {
        $this->can($request, 'write');
        if ($type->assets()->exists()) {
            return back()->with('error', __(':name still has assets and cannot be deleted. Archive it; the assets are then kept.', ['name' => $type->name]));
        }
        $name = $type->name;
        $type->delete();
        $next = AssetType::query()->active()->orderBy('name')->value('id');

        return redirect($next ? "/assets/sjablonen/{$next}" : '/assets/sjablonen');
    }

    /** Nieuw veld in de gedeelde bibliotheek (of bestaand veld bijwerken). */
    public function saveField(Request $request): RedirectResponse
    {
        $this->can($request, 'write');
        $data = $request->validate([
            'key' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'label' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_keys(AssetField::TYPES))],
            'options' => ['array'],
            'options.*' => ['nullable', 'string', 'max:100'],
            'max_length' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'unique' => ['nullable', Rule::in(['type', 'all'])],
            'existing' => ['boolean'],
        ]);
        $options = collect($data['options'] ?? [])->map(fn ($o) => trim((string) $o))->filter()->unique()->values()->all();

        if ($request->boolean('existing')) {
            $field = AssetField::where('key', $data['key'])->firstOrFail();
            // Soort van een bestaand veld wijzig je niet (bestaande waarden zouden ongeldig worden)
            $field->update(['label' => $data['label'], 'options' => $data['type'] === 'lookup' ? $options : null, 'max_length' => $data['max_length'] ?? null, 'unique' => $data['unique'] ?? null]);
        } else {
            $key = ($data['key'] ?? null) ?: Str::snake(Str::ascii($data['label']));
            $key = preg_replace('/[^a-z0-9_]/', '', $key) ?: 'veld';
            $base = $key;
            for ($i = 2; AssetField::where('key', $key)->exists(); $i++) {
                $key = "{$base}_{$i}";
            }
            AssetField::create(['key' => $key, 'label' => $data['label'], 'type' => $data['type'], 'options' => $data['type'] === 'lookup' ? $options : null, 'max_length' => $data['max_length'] ?? null, 'unique' => $data['unique'] ?? null]);
        }

        return back();
    }
}
