<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Dataset: tabel met eigen kolommen op de assetkaart (blok "Dataset" in het sjabloon), herbruikbaar in meerdere sjablonen.
 * Kolommen: [{key, label, type, options}]; regels per middel in data['@ds:<id>'] = [{kolom: waarde}, …].
 */
class AssetDataset extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['columns' => 'array'];

    public const COLUMN_TYPES = ['text' => 'Text', 'number' => 'Numeric', 'date' => 'Date', 'checkbox' => 'Tick', 'lookup' => 'Dropdown list'];

    public const MAX_ROWS = 500;

    public static function dataKey(int $id): string
    {
        return '@ds:'.$id;
    }

    /** Regels opschonen: alleen bekende kolommen, waarden naar het kolomtype, lege regels weg. @return list<array<string, mixed>> */
    public function cleanRows(mixed $rows): array
    {
        $cols = collect($this->columns ?? [])->keyBy('key');
        $out = [];
        foreach (array_slice(is_array($rows) ? array_values($rows) : [], 0, self::MAX_ROWS) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $clean = [];
            foreach ($cols as $key => $col) {
                $v = $row[$key] ?? null;
                $clean[$key] = match ($col['type'] ?? 'text') {
                    'number' => is_numeric($v) ? $v + 0 : null,
                    'date' => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null,
                    'checkbox' => (bool) $v,
                    'lookup' => in_array($v, $col['options'] ?? [], true) ? $v : null,
                    default => is_scalar($v) && trim((string) $v) !== '' ? mb_substr(trim((string) $v), 0, 500) : null,
                };
            }
            if (collect($clean)->contains(fn ($v) => $v !== null && $v !== false)) {
                $out[] = $clean;
            }
        }

        return $out;
    }
}
