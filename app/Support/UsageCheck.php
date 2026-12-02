<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Waar wordt een kaart nog gebruikt? Kijkt naar alle verwijzingen in de database naar deze rij. Verwijzingen die bij
 * verwijderen vanzelf meegaan (ON DELETE CASCADE, bv. groepslidmaatschap) tellen niet; alle andere (bv. aanmelder van
 * een melding) blokkeren het verwijderen, zodat er nooit gegevens verdwijnen of leeg raken.
 */
class UsageCheck
{
    /** Leesbare namen per tabel; onbekende tabellen worden met hun tabelnaam getoond. */
    /** Engelse brontekst; vertaald bij tonen met __(). */
    public const LABELS = [
        'tickets' => 'tickets', 'ticket_actions' => 'actions on tickets', 'ticket_history' => 'ticket history',
        'changes' => 'changes', 'change_activities' => 'change activities', 'problems' => 'problems',
        'users' => 'operators', 'persons' => 'persons', 'assets' => 'assets', 'asset_assignments' => 'asset assignments',
        'asset_history' => 'asset history', 'knowledge_items' => 'knowledge articles', 'appointments' => 'appointments',
        'card_actions' => 'timelines', 'portal_approvals' => 'approvals', 'ticket_emails' => 'sent emails',
        'operator_notifications' => 'notifications', 'locations' => 'sites', 'organisations' => 'organisations',
        'rooms' => 'locations', 'operator_groups' => 'operator groups', 'standard_solutions' => 'standard solutions',
        'attachments' => 'attachments', 'change_activity_approvers' => 'activity approvers',
    ];

    /** @return list<string> bv. ["meldingen (12)", "assets (1)"] */
    public static function usedIn(Model $model): array
    {
        $conn = DB::connection($model->getConnectionName());
        $refs = $conn->select(<<<'SQL'
            SELECT kcu.table_name AS tbl, kcu.column_name AS col, rc.delete_rule AS rule
            FROM information_schema.referential_constraints rc
            JOIN information_schema.key_column_usage kcu ON kcu.constraint_name = rc.constraint_name AND kcu.constraint_schema = rc.constraint_schema
            JOIN information_schema.constraint_column_usage ccu ON ccu.constraint_name = rc.unique_constraint_name AND ccu.constraint_schema = rc.unique_constraint_schema
            WHERE ccu.table_name = ? AND ccu.column_name = ? AND kcu.table_schema = current_schema()
            SQL, [$model->getTable(), $model->getKeyName()]);

        $used = [];
        foreach ($refs as $ref) {
            if ($ref->rule === 'CASCADE') {
                continue;
            }
            $query = $conn->table($ref->tbl)->where($ref->col, $model->getKey());
            // Een kaart die naar zichzelf verwijst (bv. aangemaakt door zichzelf) telt niet
            if ($ref->tbl === $model->getTable()) {
                $query->where($model->getKeyName(), '!=', $model->getKey());
            }
            if ($n = $query->count()) {
                $label = isset(self::LABELS[$ref->tbl]) ? __(self::LABELS[$ref->tbl]) : str_replace('_', ' ', $ref->tbl);
                $used[$label] = ($used[$label] ?? 0) + $n;
            }
        }

        return collect($used)->map(fn ($n, $label) => "{$label} ({$n})")->values()->all();
    }
}
