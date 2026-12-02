<?php

namespace App\Imports;

use App\Models\AssetType;
use App\Models\ImportBatch;
use App\Models\ImportBatchItem;
use App\Models\Setting;
use App\Models\User;
use App\Support\Audit;
use App\Support\LiveUpdates;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Imports verwerken: voorbeeld (proefrun die volledig wordt teruggedraaid), importeren in stukken en ongedaan maken.
 * Elke regel in een eigen savepoint: een fout blokkeert alleen die regel.
 */
class Importer
{
    public const KINDS = ['personen', 'organisaties', 'vestigingen', 'leveranciers', 'assets'];

    /** Regels per verzoek (voorbeeld, importeren en ongedaan maken). */
    public const CHUNK = 250;

    public static function kind(string $slug, ?int $assetTypeId = null): ImportKind
    {
        abort_unless(in_array($slug, self::KINDS, true), 404);
        if ($slug === 'assets') {
            $type = AssetType::query()->whereNull('archived_at')->find($assetTypeId);
            abort_unless($type, 422, __('Choose an asset type.'));

            return new AssetImport($type);
        }

        return new ResourceImport($slug);
    }

    /**
     * @param  list<array{row: int, values: array<string, string>}>  $rows
     * @return list<array<string, mixed>>
     */
    public function process(ImportKind $kind, array $rows, ImportRun $run): array
    {
        $results = [];
        $apply = function () use ($kind, $rows, $run, &$results) {
            foreach ($rows as $row) {
                $values = array_filter(array_map(fn ($v) => trim((string) $v), $row['values']), fn ($v) => $v !== '');
                try {
                    $result = DB::transaction(function () use ($kind, $values, $run) {
                        $result = $kind->apply($values, $run);
                        // Foutregel: alles wat deze regel al schreef terugdraaien
                        throw_if($result['status'] === 'error', new RowFailed($result));

                        return $result;
                    });
                } catch (RowFailed $e) {
                    $result = $e->result;
                } catch (\Throwable $e) {
                    report($e);
                    $result = ['status' => 'error', 'message' => __('This row could not be processed (unexpected error).')];
                }
                if (! $run->dry && $run->batch && isset($result['item'])) {
                    ImportBatchItem::create(['import_batch_id' => $run->batch->id, 'row' => $row['row'], 'subject_type' => $kind->slug()] + $result['item']);
                }
                unset($result['item']);
                $results[] = ['row' => (int) $row['row']] + $result;
            }
        };

        Audit::withSource('import', __('Data import').($run->fileName ? ": {$run->fileName}" : ''), function () use ($apply, $run) {
            if (! $run->dry) {
                $apply();

                return;
            }
            DB::beginTransaction();
            try {
                $apply();
            } finally {
                DB::rollBack();
                // Teruggedraaid: tellers (persoonsnummer) en live-meldingen van de proefrun vergeten
                Cache::forget('setting:persons.numbering');
                Setting::flushMemo();
                app(LiveUpdates::class)->discard();
            }
        });

        if (! $run->dry && $run->batch) {
            $counts = collect($results)->countBy('status');
            $run->batch->forceFill([
                'rows' => $run->batch->rows + count($results),
                'created' => $run->batch->created + ($counts['created'] ?? 0),
                'updated' => $run->batch->updated + ($counts['updated'] ?? 0),
                'unchanged' => $run->batch->unchanged + ($counts['unchanged'] ?? 0),
                'skipped' => $run->batch->skipped + ($counts['skipped'] ?? 0),
                'failed' => $run->batch->failed + ($counts['error'] ?? 0),
            ])->touch();
        }

        return $results;
    }

    /**
     * Volgende stuk van een import ongedaan maken (nieuwste eerst). Aangemaakte kaarten weg, of gearchiveerd als ze
     * sindsdien gekoppeld of gewijzigd zijn; bijgewerkte velden terug naar de oude waarde als niemand ze sindsdien wijzigde.
     *
     * @return array{done: bool, result: array<string, mixed>}
     */
    public function undo(ImportBatch $batch, User $user): array
    {
        $kind = self::kind($batch->kind, $batch->asset_type_id);
        $run = new ImportRun($user, '', 'both', false, $batch, $batch->file_name);
        $result = $batch->undo_result ?? ['counts' => [], 'notes' => []];
        $batch->forceFill(['status' => 'undoing'])->save();

        $items = $batch->items()->whereNull('undo')->orderByDesc('id')->limit(self::CHUNK)->get();
        Audit::withSource('import', __('Import undone').($batch->file_name ? ": {$batch->file_name}" : ''), function () use ($items, $kind, $run, &$result, $batch) {
            foreach ($items as $item) {
                $item->setRelation('batch', $batch);
                try {
                    [$outcome, $note] = DB::transaction(fn () => $kind->undo($item, $run));
                } catch (\Throwable $e) {
                    report($e);
                    [$outcome, $note] = ['error', __('Row :row: could not be undone.', ['row' => $item->row])];
                }
                $item->forceFill(['undo' => $outcome])->save();
                $result['counts'][$outcome] = ($result['counts'][$outcome] ?? 0) + 1;
                if ($note && in_array($outcome, ['archived', 'partial', 'kept', 'error'], true) && count($result['notes']) < 300) {
                    $result['notes'][] = $note;
                }
            }
        });

        $done = ! $batch->items()->whereNull('undo')->exists();
        $batch->forceFill(['undo_result' => $result] + ($done ? ['status' => 'undone', 'undone_at' => now(), 'undone_by' => $user->id] : []))->save();

        return ['done' => $done, 'result' => $result];
    }
}
