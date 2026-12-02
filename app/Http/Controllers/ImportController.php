<?php

namespace App\Http\Controllers;

use App\Imports\AssetImport;
use App\Imports\Importer;
use App\Imports\ImportKind;
use App\Imports\ImportRun;
use App\Models\AssetType;
use App\Models\ImportBatch;
use App\Support\Modules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Importeren via CSV of Excel (Modules → Importeren), altijd in een eigen tabblad: uitleg + voorbeeldbestand,
 * kolommen toewijzen, voorbeeld, importeren in stukken en ongedaan maken. Het bestand wordt in de browser gelezen;
 * hier komen alleen de regels binnen (per stuk), met de waarden al per veld.
 */
class ImportController extends Controller
{
    public const KINDS = Importer::KINDS;

    /** Engelse brontekst; vertaald bij het tonen. */
    public const TITLES = ['personen' => 'Persons', 'organisaties' => 'Organisations', 'vestigingen' => 'Sites',
        'leveranciers' => 'Suppliers', 'assets' => 'Assets'];

    public function __construct(protected Importer $importer) {}

    public function show(Request $request, string $kind): Response
    {
        $user = $request->user();
        abort_if($kind === 'assets' && ! Modules::enabled('assets'), 404);
        if ($kind === 'assets') {
            $types = AssetType::query()->whereNull('archived_at')->orderBy('name')->get()
                ->filter(fn (AssetType $t) => $user->permitsAssetType($t->id, 'create') || $user->permitsAssetType($t->id, 'write'));
            abort_if($types->isEmpty(), 403, __('You do not have permission to import assets.'));
            $definitions = $types->map(fn (AssetType $t) => ['id' => $t->id, 'name' => $t->name, 'can' => $this->can(new AssetImport($t), $request)] + (new AssetImport($t))->describe())->values();
        } else {
            $def = Importer::kind($kind);
            abort_unless($def->allows($user, 'create') || $def->allows($user, 'write'), 403, __('You do not have permission to import this.'));
            $definitions = [['id' => null, 'name' => $def->title(), 'can' => $this->can($def, $request)] + $def->describe()];
        }

        return Inertia::render('importeren/index', [
            'kind' => $kind,
            'title' => isset(self::TITLES[$kind]) ? __(self::TITLES[$kind]) : $kind,
            'definitions' => $definitions,
            'chunk' => Importer::CHUNK,
            'history' => $this->history($request, $kind),
        ]);
    }

    /** Eerdere imports van deze soort (voor het starttabblad). */
    public function history(Request $request, string $kind): array
    {
        return ImportBatch::query()->where('kind', $kind)->with(['user:id,name', 'undoneBy:id,name', 'assetType:id,name'])
            ->latest('id')->limit(25)->get()
            ->map(fn (ImportBatch $b) => [
                'id' => $b->id, 'file' => $b->file_name, 'type' => $b->assetType?->name, 'user' => $b->user?->name,
                'at' => $b->created_at->format('d-m-Y H:i'), 'status' => $b->status,
                'counts' => ['rows' => $b->rows, 'created' => $b->created, 'updated' => $b->updated, 'unchanged' => $b->unchanged, 'skipped' => $b->skipped, 'failed' => $b->failed],
                'undone' => $b->undone_at ? ['at' => $b->undone_at->format('d-m-Y H:i'), 'by' => $b->undoneBy?->name] : null,
                'undo_result' => $b->undo_result,
                'canUndo' => $b->status !== 'undone' && ($b->created + $b->updated) > 0 && $this->mayUndo($request, $b),
            ])->all();
    }

    public function preview(Request $request, string $kind): JsonResponse
    {
        [$def, $data] = $this->input($request, $kind);
        $run = new ImportRun($request->user(), $data['match'], $data['mode'], true, null, $data['file_name'] ?? null);

        return response()->json(['results' => $this->importer->process($def, $data['rows'], $run)]);
    }

    public function start(Request $request, string $kind): JsonResponse
    {
        [$def, $data] = $this->input($request, $kind, rows: false);
        $batch = ImportBatch::create([
            'kind' => $kind, 'asset_type_id' => $data['type_id'] ?? null, 'file_name' => $data['file_name'] ?? null,
            'user_id' => $request->user()->id, 'status' => 'running',
            'options' => ['match' => $data['match'], 'mode' => $data['mode'], 'columns' => $data['columns'] ?? []],
        ]);

        return response()->json(['batch' => $batch->id]);
    }

    public function rows(Request $request, ImportBatch $batch): JsonResponse
    {
        abort_unless($batch->user_id === $request->user()->id && $batch->status === 'running', 409, __('This import is no longer running.'));
        $def = Importer::kind($batch->kind, $batch->asset_type_id);
        $data = $request->validate($this->rowRules());
        $run = new ImportRun($request->user(), $batch->options['match'], $batch->options['mode'], false, $batch, $batch->file_name);

        return response()->json(['results' => $this->importer->process($def, $data['rows'], $run)]);
    }

    public function finish(Request $request, ImportBatch $batch): JsonResponse
    {
        abort_unless($batch->user_id === $request->user()->id, 403);
        if ($batch->status === 'running') {
            // Dubbele regels in het bestand vangt het tabblad zelf af: die tellen mee als foutregel
            $extra = min(max(0, $request->integer('failed')), 100000);
            $batch->forceFill(['status' => 'done', 'finished_at' => now(), 'failed' => $batch->failed + $extra, 'rows' => $batch->rows + $extra])->save();
        }

        return response()->json(['history' => $this->history($request, $batch->kind)]);
    }

    public function undo(Request $request, ImportBatch $batch): JsonResponse
    {
        abort_if($batch->status === 'undone', 409, __('This import has already been undone.'));
        abort_unless($this->mayUndo($request, $batch), 403, __('You do not have permission to undo this import.'));
        if ($batch->status === 'running') {
            $batch->forceFill(['finished_at' => now()])->save();
        }
        $out = $this->importer->undo($batch, $request->user());

        return response()->json($out + ['history' => $out['done'] ? $this->history($request, $batch->kind) : null]);
    }

    protected function mayUndo(Request $request, ImportBatch $batch): bool
    {
        if ($batch->kind === 'assets') {
            return $batch->asset_type_id && $request->user()->permitsAssetType($batch->asset_type_id, 'write');
        }
        $def = Importer::kind($batch->kind);

        return $def->allows($request->user(), 'write') && ($batch->created === 0 || $def->allows($request->user(), 'create'));
    }

    /** @return array{create: bool, write: bool} */
    protected function can(ImportKind $def, Request $request): array
    {
        return ['create' => $def->allows($request->user(), 'create'), 'write' => $def->allows($request->user(), 'write')];
    }

    /** @return array{0: ImportKind, 1: array<string, mixed>} */
    protected function input(Request $request, string $kind, bool $rows = true): array
    {
        abort_if($kind === 'assets' && ! Modules::enabled('assets'), 404);
        $def = Importer::kind($kind, $request->integer('type_id') ?: null);
        $data = $request->validate([
            'type_id' => [Rule::requiredIf($kind === 'assets'), 'nullable', 'integer'],
            'match' => ['required', 'string', Rule::in(array_keys($def->matchOptions()))],
            'mode' => ['required', Rule::in(['both', 'new', 'update'])],
            'file_name' => ['nullable', 'string', 'max:200'],
            'columns' => ['nullable', 'array', 'max:300'],
            ...($rows ? $this->rowRules() : []),
        ]);
        $need = match ($data['mode']) {
            'new' => ['create'], 'update' => ['write'], default => ['create', 'write'],
        };
        foreach ($need as $action) {
            abort_unless($def->allows($request->user(), $action), 403, __('You do not have permission for this import.'));
        }

        return [$def, $data];
    }

    protected function rowRules(): array
    {
        return [
            'rows' => ['required', 'array', 'max:'.Importer::CHUNK],
            'rows.*.row' => ['required', 'integer'],
            'rows.*.values' => ['present', 'array'],
            'rows.*.values.*' => ['nullable', 'string', 'max:20000'],
        ];
    }
}
