<?php

namespace App\Support;

use App\Http\Controllers\TicketSearchController;
use App\Models\Change;
use App\Models\KnowledgeItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Uitgebreid zoeken voor alle kaartsoorten behalve meldingen (die hebben TicketSearchController): per soort zoekvelden
 * (bevat / begint met / is gelijk aan, of een keuzelijst), registratiedatum en "ook gearchiveerd".
 * Kolommen zijn SQL op alias x; namen van gekoppelde kaarten via subquery's.
 */
class AdvancedSearch
{
    protected const PERSON_NAME = "concat_ws(' ', %s.first_name, %s.name_prefix, %s.last_name)";

    /** @return array<string, array{table: string, fields: array<string, array{0: string, 1: string, 2?: array<string, string>}>}> */
    public static function kinds(): array
    {
        $name = fn (string $table, string $col) => "(select name from {$table} where id = x.{$col})";
        $user = fn (string $col) => "(select name from users where id = x.{$col})";
        $lookup = fn (string $col) => "(select name from lookup_values where id = x.{$col})";
        $person = fn (string $col) => '(select '.sprintf(self::PERSON_NAME, 'p', 'p', 'p')." from persons p where p.id = x.{$col})";

        return [
            'wijzigingen' => ['table' => 'changes', 'fields' => [
                'nummer' => [__('Change number'), "replace(x.number, ' ', '')"],
                'omschrijving' => [__('Brief description'), 'x.subject'],
                'aanvraag' => [__('Request (change)'), "regexp_replace(coalesce(x.request, ''), '<[^>]+>', ' ', 'g')"],
                'aanvrager' => [__('Requester (change)'), $person('caller_id')],
                'categorie' => [__('Category'), $name('categories', 'category_id')],
                'subcategorie' => [__('Subcategory'), $name('categories', 'subcategory_id')],
                'fase' => [__('Phase'), 'x.phase', Change::PHASES],
                'status' => [__('Status'), $lookup('status_id')],
                'coordinator' => [__('Coordinator'), $user('coordinator_id')],
                'behandelaar' => [__('Operator'), $user('operator_id')],
                'behandelaarsgroep' => [__('Operator group'), $name('operator_groups', 'operator_group_id')],
                'extern' => [__('External number'), 'x.external_number'],
                'object' => [__('Object ID'), '(select number from assets where id = x.asset_id)'],
            ]],
            'problemen' => ['table' => 'problems', 'fields' => [
                'nummer' => [__('Problem number'), "replace(x.number, ' ', '')"],
                'omschrijving' => [__('Brief description'), 'x.subject'],
                'toelichting' => [__('Description'), "regexp_replace(coalesce(x.description, ''), '<[^>]+>', ' ', 'g')"],
                'oorzaak' => [__('Cause'), "regexp_replace(coalesce(x.cause, ''), '<[^>]+>', ' ', 'g')"],
                'oplossing' => [__('Solution'), "regexp_replace(coalesce(x.solution, ''), '<[^>]+>', ' ', 'g')"],
                'categorie' => [__('Category'), $name('categories', 'category_id')],
                'status' => [__('Status'), $lookup('status_id')],
                'beheerder' => [__('Problem manager'), $user('manager_id')],
                'behandelaar' => [__('Operator'), $user('operator_id')],
                'behandelaarsgroep' => [__('Operator group'), $name('operator_groups', 'operator_group_id')],
                'bekend' => [__('Known error'), "case when x.known_error then '1' else '0' end", ['1' => __('Yes'), '0' => __('No')]],
                'extern' => [__('External number'), 'x.external_number'],
            ]],
            'assets' => ['table' => 'assets', 'fields' => [
                'nummer' => [__('Asset ID'), "replace(x.number, ' ', '')"],
                'soort' => [__('Asset type'), $name('asset_types', 'asset_type_id')],
                'omschrijving' => [__('Description'), 'x.summary'],
                'naam' => [__('Name'), "x.data->>'naam'"],
                'serienummer' => [__('Serial number'), "x.data->>'serienummer'"],
                'toegewezen' => [__('Assigned to'), "(select string_agg(coalesce(nullif(concat_ws(' ', p.first_name, p.name_prefix, p.last_name), ''), l.name, o.name), ' ')
                    from asset_assignments aa
                    left join persons p on aa.assignable_type = 'App\\Models\\Person' and p.id = aa.assignable_id
                    left join locations l on aa.assignable_type = 'App\\Models\\Location' and l.id = aa.assignable_id
                    left join organisations o on aa.assignable_type = 'App\\Models\\Organisation' and o.id = aa.assignable_id
                    where aa.asset_id = x.id)"],
                'operationeel' => [__('Operational'), "case when coalesce(x.operational, true) then '1' else '0' end", ['1' => __('Yes'), '0' => __('No')]],
            ]],
            'kennis' => ['table' => 'knowledge_items', 'fields' => [
                'nummer' => [__('Number'), 'x.number'],
                'titel' => [__('Title'), 'x.title'],
                'map' => [__('Folder'), $name('knowledge_folders', 'folder_id')],
                'steekwoorden' => [__('Keywords'), 'x.keywords'],
                'inhoud' => [__('Content'), "regexp_replace(coalesce(x.description, '') || ' ' || coalesce(x.content, ''), '<[^>]+>', ' ', 'g')"],
                'status' => [__('Status'), 'x.status', KnowledgeItem::STATUSES],
            ]],
            'personen' => ['table' => 'persons', 'fields' => [
                'naam' => [__('Name'), sprintf(self::PERSON_NAME, 'x', 'x', 'x')],
                'email' => [__('Email'), 'x.email'],
                'nummer' => [__('Employee number'), 'x.number'],
                'organisatie' => [__('Organisation'), $name('organisations', 'organisation_id')],
                'vestiging' => [__('Site'), $name('locations', 'location_id')],
                'afdeling' => [__('Department'), 'x.department'],
                'functie' => [__('Job title'), 'x.job_title'],
                'telefoon' => [__('Phone'), "concat_ws(' ', x.phone, x.mobile)"],
                'login' => [__('Network login'), 'x.network_login'],
            ]],
            'organisaties' => ['table' => 'organisations', 'fields' => [
                'naam' => [__('Name'), 'x.name'],
                'nummer' => [__('Number'), 'x.number'],
                'plaats' => [__('City'), 'x.city'],
                'email' => [__('Email'), 'x.email'],
                'telefoon' => [__('Phone'), 'x.phone'],
            ]],
            'vestigingen' => ['table' => 'locations', 'fields' => [
                'naam' => [__('Name'), 'x.name'],
                'organisatie' => [__('Organisation'), $name('organisations', 'organisation_id')],
                'plaats' => [__('City'), 'x.city'],
                'telefoon' => [__('Phone'), 'x.phone'],
            ]],
            'behandelaars' => ['table' => 'users', 'fields' => [
                'naam' => [__('Name'), 'x.name'],
                'email' => [__('Email'), 'x.email'],
                'groep' => [__('Operator group'), '(select string_agg(g.name, \' \') from operator_group_user gu join operator_groups g on g.id = gu.operator_group_id where gu.user_id = x.id)'],
                'telefoon' => [__('Phone'), 'x.phone'],
            ]],
            'leveranciers' => ['table' => 'suppliers', 'fields' => [
                'naam' => [__('Name'), 'x.name'],
                'email' => [__('Email'), 'x.email'],
                'telefoon' => [__('Phone'), 'x.phone'],
                'plaats' => [__('City'), 'x.city'],
                'debiteur' => [__('Debtor number'), 'x.debtor_number'],
            ]],
        ];
    }

    /** Velden voor het formulier: [{key, label, options?}]. */
    public static function fieldsFor(string $kind): array
    {
        return collect(self::kinds()[$kind]['fields'] ?? [])->map(fn ($f, $k) => array_filter([
            'key' => $k, 'label' => $f[0], 'options' => isset($f[2]) ? collect($f[2])->map(fn ($l, $v) => ['value' => (string) $v, 'label' => __($l)])->values()->all() : null,
        ], fn ($v) => $v !== null))->values()->all();
    }

    /**
     * Gevonden ids (tot 1000), nieuwste eerst. $restrict: alleen deze ids (bv. uit de gewone zoekfunctie of leesrechten).
     *
     * @param  list<int>|null  $restrict
     * @return list<int>
     */
    public static function ids(string $kind, Request $request, ?array $restrict = null): array
    {
        $cfg = self::kinds()[$kind] ?? abort(404);
        $q = DB::table($cfg['table'].' as x')
            ->when(! $request->boolean('archief'), fn ($w) => $w->whereNull('x.archived_at'))
            ->when($restrict !== null, fn ($w) => $w->whereIn('x.id', $restrict ?: [0]));
        foreach ((array) $request->query('velden', []) as $key => $f) {
            $field = $cfg['fields'][$key] ?? null;
            $value = is_array($f) ? trim((string) ($f['waarde'] ?? '')) : '';
            if (! $field || $value === '') {
                continue;
            }
            $col = $field[1];
            if (isset($field[2]) || ($f['op'] ?? '') === 'gelijk') {
                $q->whereRaw("lower(({$col})::text) = lower(?)", [$key === 'nummer' ? preg_replace('/\s+/', '', $value) : $value]);
            } elseif (($f['op'] ?? '') === 'begint') {
                $q->whereRaw("({$col})::text ilike ?", [self::like($key === 'nummer' ? preg_replace('/\s+/', '', $value) : $value).'%']);
            } else {
                $q->whereRaw("({$col})::text ilike ?", ['%'.self::like($key === 'nummer' ? preg_replace('/\s+/', '', $value) : $value).'%']);
            }
        }
        if ($range = TicketSearchController::dateRange($request)) {
            $q->whereBetween('x.created_at', $range);
        }

        return $q->orderByDesc('x.id')->limit(1000)->pluck('x.id')->map(fn ($id) => (int) $id)->all();
    }

    protected static function like(string $v): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $v);
    }
}
