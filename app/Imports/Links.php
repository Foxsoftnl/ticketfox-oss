<?php

namespace App\Imports;

use App\Support\UsageCheck;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Is een kaart die een import aanmaakte sindsdien ergens aan gekoppeld? Strenger dan UsageCheck (verwijderen van een
 * kaart): ook koppelingen die bij verwijderen vanzelf meegaan (bv. persoonsgroep, melding ↔ asset) en polymorfe
 * koppelingen (toewijzing van een asset, koppelingen op afspraken/activiteiten) tellen. Dan archiveren we liever.
 */
class Links
{
    /** Tabellen die niets zeggen over gebruik (eigen logboeken). */
    public const IGNORED = ['audit_logs', 'import_batch_items', 'asset_history', 'ticket_history', 'mail_import_logs', 'live_updates'];

    /** @var array<string, list<object>> */
    protected static array $fks = [];

    /** @var list<array{0: string, 1: string, 2: string}>|null */
    protected static ?array $morphs = null;

    /**
     * @param  list<string>  $ignore  extra tabellen die niet als gebruik tellen (bv. de eigenaar van een onderdeel)
     * @return list<string> bv. ["meldingen (2)", "toewijzingen van assets (1)"]
     */
    public static function usedIn(Model $model, array $ignore = []): array
    {
        $conn = DB::connection($model->getConnectionName());
        $table = $model->getTable();
        self::$fks[$table] ??= $conn->select(<<<'SQL'
            SELECT kcu.table_name AS tbl, kcu.column_name AS col
            FROM information_schema.referential_constraints rc
            JOIN information_schema.key_column_usage kcu ON kcu.constraint_name = rc.constraint_name AND kcu.constraint_schema = rc.constraint_schema
            JOIN information_schema.constraint_column_usage ccu ON ccu.constraint_name = rc.unique_constraint_name AND ccu.constraint_schema = rc.unique_constraint_schema
            WHERE ccu.table_name = ? AND ccu.column_name = ? AND kcu.table_schema = current_schema()
            SQL, [$table, $model->getKeyName()]);

        $used = [];
        $count = function (string $tbl, int $n) use (&$used) {
            if ($n) {
                $label = isset(UsageCheck::LABELS[$tbl]) ? __(UsageCheck::LABELS[$tbl]) : str_replace('_', ' ', $tbl);
                $used[$label] = ($used[$label] ?? 0) + $n;
            }
        };
        foreach (self::$fks[$table] as $ref) {
            if (in_array($ref->tbl, self::IGNORED, true) || in_array($ref->tbl, $ignore, true)) {
                continue;
            }
            $q = $conn->table($ref->tbl)->where($ref->col, $model->getKey());
            if ($ref->tbl === $table) {
                $q->where($model->getKeyName(), '!=', $model->getKey());
            }
            $count($ref->tbl, $q->count());
        }

        foreach (self::morphCounts($model, $ignore) as $tbl => $n) {
            $count($tbl, $n);
        }

        return collect($used)->map(fn ($n, $label) => "{$label} ({$n})")->values()->all();
    }

    /**
     * Alleen polymorfe koppelingen die echt gebruik zijn (een asset toegewezen aan of gekoppeld met deze kaart,
     * koppelingen op afspraken en activiteiten), die een gewone controle op foreign keys niet ziet. Tijdlijn,
     * bijlagen en bladwijzers horen bij de kaart zelf en tellen hier niet.
     *
     * @return list<string>
     */
    public static function morphUsedIn(Model $model): array
    {
        $only = ['asset_assignments', 'asset_links', 'activity_links', 'appointment_links'];

        return collect(self::morphCounts($model))->only($only)->filter()
            ->map(fn ($n, $tbl) => (isset(UsageCheck::LABELS[$tbl]) ? __(UsageCheck::LABELS[$tbl]) : str_replace('_', ' ', $tbl))." ({$n})")->values()->all();
    }

    /** @return array<string, int> tabel => aantal */
    protected static function morphCounts(Model $model, array $ignore = []): array
    {
        $conn = DB::connection($model->getConnectionName());
        self::$morphs ??= collect($conn->select(<<<'SQL'
            SELECT t.table_name AS tbl, t.column_name AS type_col, replace(t.column_name, '_type', '_id') AS id_col
            FROM information_schema.columns t
            JOIN information_schema.columns i ON i.table_schema = t.table_schema AND i.table_name = t.table_name
                AND i.column_name = replace(t.column_name, '_type', '_id')
            WHERE t.table_schema = current_schema() AND t.column_name LIKE '%\_type'
            SQL))->reject(fn ($r) => in_array($r->tbl, self::IGNORED, true))->map(fn ($r) => [$r->tbl, $r->type_col, $r->id_col])->all();

        $out = [];
        foreach (self::$morphs as [$tbl, $typeCol, $idCol]) {
            if (in_array($tbl, $ignore, true)) {
                continue;
            }
            $n = $conn->table($tbl)->whereIn($typeCol, [$model->getMorphClass(), class_basename($model)])
                ->where($idCol, (string) $model->getKey())->count();
            if ($n) {
                $out[$tbl] = ($out[$tbl] ?? 0) + $n;
            }
        }

        return $out;
    }

    /** Na migraties (tests) opnieuw ophalen. */
    public static function flush(): void
    {
        self::$fks = [];
        self::$morphs = null;
    }
}
