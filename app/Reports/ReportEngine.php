<?php

namespace App\Reports;

use App\Models\Change;
use App\Models\Task;
use App\Models\User;
use App\Support\Modules;
use App\Support\PortalVisits;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rapportage-engine: per bron (meldingen, wijzigingen, …) een meting (aantal, doorlooptijd, …),
 * gegroepeerd op een dimensie of tijdseenheid en eventueel gesplitst op een tweede dimensie, binnen een periode en met filters.
 *
 * Een definitie: {source, measure, group, split, date, period: {preset, from, to}, filters: {dim: [waarden]}, chart, limit}.
 * Alle SQL-expressies komen uit deze klasse; waarden van de gebruiker gaan alleen als bindings mee.
 */
class ReportEngine
{
    public const NULL = '__null';

    /** Labels zijn Engelse brontekst: vertalen bij tonen met __(). */
    public const TIME = ['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'quarter' => 'Quarter', 'year' => 'Year', 'weekday' => 'Day of the week', 'hour' => 'Hour of the day'];

    public const PERIODS = [
        'today' => 'Today', 'this_week' => 'This week', 'last_week' => 'Last week', 'this_month' => 'This month', 'last_month' => 'Last month',
        'last_30' => 'Last 30 days', 'last_90' => 'Last 90 days', 'last_12m' => 'Last 12 months', 'this_quarter' => 'This quarter',
        'this_year' => 'This year', 'last_year' => 'Last year', 'all' => 'All time', 'custom' => 'Custom period',
    ];

    public const CHARTS = ['bar' => 'Bar chart', 'stacked' => 'Stacked bars', 'line' => 'Line chart', 'pie' => 'Pie chart', 'table' => 'Table only'];

    /** Maximaal aantal splitsingen (kleuren) in één grafiek; de rest wordt "Overig". */
    public const MAX_SPLITS = 8;

    /** @return array<string, array<string, mixed>> */
    public static function sources(): array
    {
        $lookup = fn (string $label, string $col) => [$label, "t.{$col}", 'lookup'];
        $state = fn (string $completed, string $closed) => [__('Status (open/resolved)'), "case when t.{$closed} is not null then 'closed' when t.{$completed} is not null then 'completed' else 'open' end",
            ['open' => __('Open (status)'), 'completed' => __('Resolved'), 'closed' => __('Closed')]];

        return [
            'tickets' => [
                'label' => __('Tickets'), 'table' => 'tickets', 'card' => '/meldingen/', 'number' => 't.number', 'subject' => 't.subject',
                'dates' => [
                    'reported' => [__('Report date'), 'coalesce(t.reported_at, t.created_at)'],
                    'completed' => [__('Resolved date'), 't.completed_at'],
                    'closed' => [__('Closed date'), 't.closed_at'],
                    'feedback' => [__('Feedback date'), 't.feedback_at'],
                ],
                'dimensions' => [
                    'state' => $state('completed_at', 'closed_at'),
                    'line' => [__('Line'), 't.line', ['1' => __('First-line'), '2' => __('Second-line')]],
                    'category' => [__('Category'), 't.category_id', 'categories'],
                    'subcategory' => [__('Subcategory'), 't.subcategory_id', 'categories'],
                    'ticket_type' => $lookup(__('Ticket type'), 'ticket_type_id'),
                    'entry_type' => $lookup(__('Entry method'), 'entry_type_id'),
                    'priority' => $lookup(__('Priority'), 'priority_id'),
                    'impact' => $lookup(__('Impact'), 'impact_id'),
                    'urgency' => $lookup(__('Urgency'), 'urgency_id'),
                    'status' => $lookup(__('Status'), 'status_id'),
                    'closure_code' => $lookup(__('Resolution code'), 'closure_code_id'),
                    'operator_group' => [__('Operator group'), 't.operator_group_id', 'operator_groups'],
                    'operator' => [__('Operator'), 't.operator_id', 'users'],
                    'organisation' => [__('Requester organisation'), 't.caller_organisation_id', 'organisations'],
                    'location' => [__('Requester site'), 't.caller_location_id', 'locations'],
                    'caller' => [__('Requester'), 't.caller_name', 'text'],
                    'asset' => [__('Object'), 't.asset_id', 'assets'],
                    // Waar komt de melding vandaan: contractherinnering, anders de soort binnenkomst
                    'origin' => [__('Origin'), "case when t.contract_id is not null then 'contract' else coalesce((select lv.name from lookup_values lv where lv.id = t.entry_type_id), 'none') end",
                        ['contract' => __('Contract reminder'), 'none' => __('Unknown')]],
                    'department' => [__('Requester department'), '(select p.department from persons p where p.id = t.caller_id)', 'text'],
                    'portal_form' => [__('Portal form'), 't.portal_form_id', 'portal_forms'],
                    'on_time' => [__('Resolved on time'), "case when t.completed_at is null or t.deadline_at is null then null when t.completed_at <= t.deadline_at then 'yes' else 'no' end", ['yes' => __('On time'), 'no' => __('Late')]],
                    'overdue' => [__('Past target date (open)'), "case when t.completed_at is null and t.on_hold = false and t.deadline_at < now() then 'yes' else 'no' end", ['yes' => __('Past target date'), 'no' => __('Not past target date')]],
                    'major' => [__('Is a major incident'), "case when t.is_major then 'yes' else 'no' end", ['yes' => __('Yes'), 'no' => __('No')]],
                    'partial' => [__('Sub-ticket'), "case when t.parent_ticket_id is not null then 'yes' else 'no' end", ['yes' => __('Yes'), 'no' => __('No')]],
                    // Feedback (klanttevredenheid)
                    'feedback_rating' => [__('Feedback (stars)'), 't.feedback_rating::text', ['1' => __('1 star'), '2' => __('2 stars'), '3' => __('3 stars'), '4' => __('4 stars'), '5' => __('5 stars')]],
                    'feedback_operator' => [__('Operator (feedback)'), 't.feedback_operator_id', 'users'],
                ],
                'measures' => [
                    'count' => [__('Number of tickets'), 'count(*)', 'int', true],
                    'feedback_avg' => [__('Average number of stars'), 'avg(t.feedback_rating) filter (where t.feedback_at is not null)', 'stars', false],
                    'feedback_count' => [__('Number of ratings'), 'count(*) filter (where t.feedback_at is not null)', 'int', true],
                    'feedback_happy' => [__('% satisfied (4 or 5 stars)'), '100.0 * count(*) filter (where t.feedback_rating >= 4) / nullif(count(*) filter (where t.feedback_at is not null), 0)', 'pct', false],
                    'lead' => [__('Average duration (hours)'), 'avg(greatest(0, extract(epoch from (t.completed_at - coalesce(t.reported_at, t.created_at))) / 3600.0 - coalesce(t.on_hold_minutes, 0) / 60.0)) filter (where t.completed_at is not null)', 'hours', false],
                    'on_time' => [__('% resolved on time'), '100.0 * count(*) filter (where t.completed_at <= t.deadline_at) / nullif(count(*) filter (where t.completed_at is not null and t.deadline_at is not null), 0)', 'pct', false],
                    'time_spent' => [__('Time spent (hours)'), 'coalesce(sum(t.time_spent_minutes), 0) / 60.0', 'hours', true],
                ],
                'permission' => fn (User $u) => $u->permits('tickets.first_line') || $u->permits('tickets.second_line'),
                'scope' => function (Builder $q, User $u) {
                    $q->whereNull('t.archived_at');
                    $lines = array_values(array_filter([$u->permits('tickets.first_line') ? 1 : null, $u->permits('tickets.second_line') ? 2 : null]));
                    $q->whereIn('t.line', $lines ?: [0]);
                },
            ],
            // Bestede tijd: per geregistreerde tijd op een melding (wie, wanneer, voor welke organisatie)
            'time' => [
                'label' => __('Time spent (tickets)'), 'table' => 'ticket_actions', 'card' => '/meldingen/', 'number' => 'm.number', 'subject' => 'm.subject', 'card_id' => 'm.id',
                'join' => fn (Builder $q) => $q->join('tickets as m', 'm.id', '=', 't.ticket_id'),
                'dates' => ['registered' => [__('Date registered'), 't.created_at']],
                'dimensions' => [
                    'organisation' => [__('Requester organisation'), 'm.caller_organisation_id', 'organisations'],
                    'operator' => [__('Operator'), 't.author_id', 'users'],
                    'operator_group' => [__('Operator group'), 'm.operator_group_id', 'operator_groups'],
                    'line' => [__('Line'), 'm.line', ['1' => __('First-line'), '2' => __('Second-line')]],
                    'category' => [__('Category'), 'm.category_id', 'categories'],
                    'caller' => [__('Requester'), 'm.caller_name', 'text'],
                    'reason' => $lookup(__('Reason'), 'time_reason_id'),
                    'reason_note' => [__('Explanatory note'), 't.time_reason', 'text'],
                ],
                'measures' => [
                    'time_spent' => [__('Time spent (hours)'), 'coalesce(sum(t.time_spent_minutes), 0) / 60.0', 'hours', true],
                    'count' => [__('Number of registrations'), 'count(*)', 'int', true],
                ],
                'permission' => fn (User $u) => $u->permits('tickets.first_line') || $u->permits('tickets.second_line'),
                // Ook tijd op gearchiveerde meldingen telt (bestede tijd blijft bestede tijd)
                'scope' => function (Builder $q, User $u) {
                    $q->where('t.time_spent_minutes', '>', 0);
                    $lines = array_values(array_filter([$u->permits('tickets.first_line') ? 1 : null, $u->permits('tickets.second_line') ? 2 : null]));
                    $q->whereIn('m.line', $lines ?: [0]);
                },
            ],
            // Gebruik van de selfserviceportal: alleen geaggregeerd (geen doorklik naar personen)
            'portal_visits' => [
                'label' => __('Self-service portal (visits)'), 'table' => 'portal_visits', 'no_details' => true,
                'dates' => ['date' => [__('Date'), 't.date']],
                'dimensions' => [
                    'page' => [__('Page'), 't.page', array_map(fn ($l) => __($l), PortalVisits::LABELS)],
                    'organisation' => [__('Organisation'), 't.organisation_id', 'organisations'],
                    'location' => [__('Site'), 't.location_id', 'locations'],
                ],
                'measures' => [
                    'visitors' => [__('Unique visitors'), 'count(distinct t.person_id)', 'int', false],
                    'views' => [__('Page views'), 'coalesce(sum(t.views), 0)', 'int', true],
                ],
                'permission' => fn (User $u) => $u->permits('portal.settings', 'read'),
                'scope' => fn (Builder $q) => $q,
            ],
            'portal_search' => [
                'label' => __('Self-service portal (search terms)'), 'table' => 'portal_search_terms', 'no_details' => true,
                'dates' => ['created' => [__('Searched on'), 't.created_at']],
                'dimensions' => [
                    'term' => [__('Search term'), 't.term', 'text'],
                    'found' => [__('Result'), "case when t.results > 0 then 'yes' else 'no' end", ['yes' => __('With result'), 'no' => __('Without result')]],
                ],
                'measures' => ['count' => [__('Number of searches'), 'count(*)', 'int', true]],
                'permission' => fn (User $u) => $u->permits('portal.settings', 'read'),
                'scope' => fn (Builder $q) => $q,
            ],
            'changes' => [
                'label' => __('Changes'), 'table' => 'changes', 'card' => '/wijzigingen/', 'number' => 't.number', 'subject' => 't.subject',
                'dates' => [
                    'requested' => [__('Request date'), 'coalesce(t.requested_at, t.created_at)'],
                    'implemented' => [__('Implementation date'), 't.implemented_at'],
                    'closed' => [__('Closing date'), 't.closed_at'],
                ],
                'dimensions' => [
                    'phase' => [__('Phase'), 't.phase', array_map(fn ($l) => __($l), Change::PHASES)],
                    'kind' => [__('Kind (simple/extended)'), 't.kind', array_map(fn ($l) => __($l), Change::KINDS)],
                    'change_type' => $lookup(__('Change type'), 'change_type_id'),
                    'change_reason' => $lookup(__('Change reason'), 'change_reason_id'),
                    'status' => $lookup(__('Status'), 'status_id'),
                    'category' => [__('Category'), 't.category_id', 'categories'],
                    'subcategory' => [__('Subcategory'), 't.subcategory_id', 'categories'],
                    'priority' => $lookup(__('Priority'), 'priority_id'),
                    'impact' => $lookup(__('Impact'), 'impact_id'),
                    'operator_group' => [__('Operator group'), 't.operator_group_id', 'operator_groups'],
                    'operator' => [__('Operator'), 't.operator_id', 'users'],
                    'coordinator' => [__('Coordinator'), 't.coordinator_id', 'users'],
                    'template' => [__('Template'), 't.template_id', 'change_templates'],
                    'emergency' => [__('Urgent change'), "case when t.emergency then 'yes' else 'no' end", ['yes' => __('Yes'), 'no' => __('No')]],
                ],
                'measures' => [
                    'count' => [__('Number of changes'), 'count(*)', 'int', true],
                    'lead' => [__('Average duration (days)'), 'avg(extract(epoch from (t.closed_at - coalesce(t.requested_at, t.created_at))) / 86400.0) filter (where t.closed_at is not null)', 'days', false],
                    'time_spent' => [__('Time spent (hours)'), 'coalesce(sum(t.time_spent_minutes), 0) / 60.0', 'hours', true],
                    'costs' => [__('Costs'), 'coalesce(sum(t.costs), 0)', 'money', true],
                ],
                'permission' => fn (User $u) => $u->permits('changes.changes'),
                'scope' => fn (Builder $q) => $q->whereNull('t.archived_at'),
            ],
            'problems' => [
                'label' => __('Problems'), 'table' => 'problems', 'card' => '/problemen/', 'number' => 't.number', 'subject' => 't.subject',
                'dates' => [
                    'created' => [__('Creation date'), 't.created_at'],
                    'completed' => [__('Resolved date'), 't.completed_at'],
                    'closed' => [__('Closed date'), 't.closed_at'],
                ],
                'dimensions' => [
                    'state' => $state('completed_at', 'closed_at'),
                    'known_error' => [__('Known error'), "case when t.known_error then 'yes' else 'no' end", ['yes' => __('Known error'), 'no' => __('No known error')]],
                    'problem_type' => $lookup(__('Problem type'), 'problem_type_id'),
                    'status' => $lookup(__('Status'), 'status_id'),
                    'category' => [__('Category'), 't.category_id', 'categories'],
                    'subcategory' => [__('Subcategory'), 't.subcategory_id', 'categories'],
                    'priority' => $lookup(__('Priority'), 'priority_id'),
                    'impact' => $lookup(__('Impact'), 'impact_id'),
                    'operator_group' => [__('Operator group'), 't.operator_group_id', 'operator_groups'],
                    'operator' => [__('Operator'), 't.operator_id', 'users'],
                    'manager' => [__('Problem owner'), 't.manager_id', 'users'],
                    'asset' => [__('Object'), 't.asset_id', 'assets'],
                ],
                'measures' => [
                    'count' => [__('Number of problems'), 'count(*)', 'int', true],
                    'tickets' => [__('Number of linked tickets'), '(select count(*) from tickets x where x.problem_id = any(array_agg(t.id)))', 'int', true],
                    'lead' => [__('Average duration (days)'), 'avg(extract(epoch from (t.completed_at - t.created_at)) / 86400.0) filter (where t.completed_at is not null)', 'days', false],
                    'time_spent' => [__('Time spent (hours)'), 'coalesce(sum(t.time_spent_minutes), 0) / 60.0', 'hours', true],
                ],
                'permission' => fn (User $u) => $u->permits('problems.problems'),
                'scope' => fn (Builder $q) => $q->whereNull('t.archived_at'),
            ],
            'assets' => [
                'label' => __('Asset register'), 'table' => 'assets', 'card' => '/assets/', 'number' => 't.number', 'subject' => 't.summary',
                'dates' => ['created' => [__('Creation date'), 't.created_at']],
                'dimensions' => [
                    'type' => [__('Asset type'), 't.asset_type_id', 'asset_types'],
                    'operational' => [__('Status'), "case when t.operational then 'yes' else 'no' end", ['yes' => __('Operational'), 'no' => __('Not operational')]],
                    'auto_status' => [__('Determine status'), "case when t.auto_status then 'yes' else 'no' end", ['yes' => __('Automatic'), 'no' => __('Manual')]],
                    'archived' => [__('Archive status'), "case when t.archived_at is null then 'no' else 'yes' end", ['no' => __('Active'), 'yes' => __('Archived')]],
                ],
                'measures' => [
                    'count' => [__('Number of assets'), 'count(*)', 'int', true],
                    'tickets' => [__('Number of tickets on the object'), '(select count(*) from tickets x where x.asset_id = any(array_agg(t.id)) and x.archived_at is null)', 'int', true],
                ],
                'permission' => fn (User $u) => $u->permits('assets.assets'),
                // Gearchiveerde assets alleen als "Archief" als filter, groepering of splitsing gekozen is
                'scope' => fn (Builder $q, ?User $u = null, array $def = []) => self::usesDimension($def, 'archived') ? $q : $q->whereNull('t.archived_at'),
            ],
            // Taken (operationele activiteiten): alleen als de functie Taken aan staat
            'tasks' => [
                'label' => __('Tasks'), 'table' => 'tasks', 'card' => '/taken/', 'number' => 't.number', 'subject' => 't.subject',
                'dates' => [
                    'start' => [__('Starting date'), 't.start_at'],
                    'completed' => [__('Completion date'), 't.completed_at'],
                ],
                'dimensions' => [
                    'state' => [__('State'), "case when t.outcome is not null then 'done' when t.end_at < now() then 'overdue' when t.start_at > now() then 'planned' else 'open' end",
                        ['open' => __('To do'), 'planned' => __('Planned'), 'overdue' => __('Past due'), 'done' => __('Completed')]],
                    'outcome' => [__('Completion'), "coalesce(t.outcome, 'none')", ['done' => __('Task done'), 'skipped' => __('Skipped'), 'anomaly' => __('Deviation'), 'none' => __('Not completed')]],
                    'task_type' => $lookup(__('Task type'), 'task_type_id'),
                    'status' => $lookup(__('Status'), 'status_id'),
                    'category' => [__('Category'), 't.category_id', 'categories'],
                    'subcategory' => [__('Subcategory'), 't.subcategory_id', 'categories'],
                    'operator_group' => [__('Operator group'), 't.operator_group_id', 'operator_groups'],
                    'operator' => [__('Operator'), 't.operator_id', 'users'],
                    'completed_by' => [__('Completed by'), 't.completed_by', 'users'],
                    'series' => [__('Series'), 't.task_series_id', 'task_series'],
                    'on_time' => [__('Completed on time'), "case when t.completed_at is null or t.end_at is null then null when t.completed_at <= t.end_at then 'yes' else 'no' end", ['yes' => __('On time'), 'no' => __('Late')]],
                ],
                'measures' => [
                    'count' => [__('Number of tasks'), 'count(*)', 'int', true],
                    'on_time' => [__('% completed on time'), '100.0 * count(*) filter (where t.completed_at <= t.end_at) / nullif(count(*) filter (where t.completed_at is not null and t.end_at is not null), 0)', 'pct', false],
                    'time_spent' => [__('Time spent (hours)'), "coalesce(sum((select sum(c.time_spent_minutes) from card_actions c where c.subject_type = '".str_replace("'", "''", (new Task)->getMorphClass())."' and c.subject_id = t.id)), 0) / 60.0", 'hours', true],
                ],
                'permission' => fn (User $u) => Modules::enabled('tasks') && $u->permits('tasks.tasks'),
                'scope' => fn (Builder $q) => $q->whereNull('t.archived_at'),
            ],
            'knowledge' => [
                'label' => __('Knowledge articles (views)'), 'table' => 'knowledge_item_views', 'card' => '/kennis/', 'number' => 'k.number', 'subject' => 'k.title', 'card_id' => 'k.id',
                'join' => fn (Builder $q) => $q->join('knowledge_items as k', 'k.id', '=', 't.knowledge_item_id'),
                'dates' => ['viewed' => [__('Viewed on'), 't.viewed_at']],
                'dimensions' => [
                    'item' => [__('Knowledge article'), 't.knowledge_item_id', 'knowledge_items'],
                    'folder' => [__('Folder'), 'k.folder_id', 'knowledge_folders'],
                    'viewer' => [__('Viewed by'), "case when t.user_id is null then 'portal' else 'operator' end", ['portal' => __('Self-service portal'), 'operator' => __('Operator')]],
                ],
                'measures' => [
                    'count' => [__('Number of views'), 'count(*)', 'int', true],
                    'items' => [__('Number of different knowledge articles'), 'count(distinct t.knowledge_item_id)', 'int', false],
                ],
                'permission' => fn (User $u) => $u->permits('knowledge.items'),
                'scope' => fn (Builder $q) => $q->whereNull('k.archived_at'),
            ],
        ];
    }

    /** Bronnen die deze behandelaar mag gebruiken. @return array<string, array<string, mixed>> */
    public static function sourcesFor(User $user): array
    {
        return array_filter(self::sources(), fn ($s) => ($s['permission'])($user));
    }

    /** Beschrijving voor het scherm (zonder SQL). */
    public static function schema(User $user): array
    {
        return collect(self::sourcesFor($user))->map(fn ($s, $key) => [
            'key' => $key, 'label' => $s['label'], 'details' => empty($s['no_details']),
            'dates' => collect($s['dates'])->map(fn ($d, $k) => ['value' => $k, 'label' => $d[0]])->values(),
            'dimensions' => collect($s['dimensions'])->map(fn ($d, $k) => ['value' => $k, 'label' => $d[0]])->sortBy('label')->values(),
            'measures' => collect($s['measures'])->map(fn ($m, $k) => ['value' => $k, 'label' => $m[0], 'format' => $m[2]])->values(),
        ])->values()->all();
    }

    /** Definitie aanvullen met standaardwaarden en controleren tegen de bron. */
    public static function normalize(array $def, User $user): array
    {
        $sources = self::sourcesFor($user);
        $source = $sources[$def['source'] ?? ''] ?? null;
        if (! $source) {
            throw ValidationException::withMessages(['source' => __('This source does not exist or you do not have permission for it.')]);
        }
        $dims = $source['dimensions'];
        $isGroup = fn ($g) => is_string($g) && (isset($dims[$g]) || (str_starts_with($g, 'time:') && isset(self::TIME[substr($g, 5)])));
        $group = $isGroup($def['group'] ?? null) ? $def['group'] : array_key_first($dims);
        $split = $isGroup($def['split'] ?? null) && ($def['split'] ?? null) !== $group ? $def['split'] : null;
        $period = (array) ($def['period'] ?? []);
        $preset = isset(self::PERIODS[$period['preset'] ?? '']) ? $period['preset'] : 'last_90';
        $filters = [];
        foreach ((array) ($def['filters'] ?? []) as $k => $values) {
            if (isset($dims[$k]) && is_array($values) && $values) {
                $filters[$k] = array_values(array_slice(array_map('strval', $values), 0, 200));
            }
        }

        return [
            'source' => $def['source'],
            'measure' => isset($source['measures'][$def['measure'] ?? '']) ? $def['measure'] : 'count',
            'group' => $group,
            'split' => $split,
            'date' => isset($source['dates'][$def['date'] ?? '']) ? $def['date'] : array_key_first($source['dates']),
            'period' => ['preset' => $preset, 'from' => self::date($period['from'] ?? null), 'to' => self::date($period['to'] ?? null)],
            'filters' => (object) $filters,
            'chart' => isset(self::CHARTS[$def['chart'] ?? '']) ? $def['chart'] : (str_starts_with($group, 'time:') ? 'line' : 'bar'),
            'limit' => in_array((int) ($def['limit'] ?? 0), [5, 10, 15, 20, 25, 50, 100], true) ? (int) $def['limit'] : null,
            'sort' => in_array($def['sort'] ?? null, ['value', 'label'], true) ? $def['sort'] : (str_starts_with($group, 'time:') ? 'label' : 'value'),
            'hide_empty' => (bool) ($def['hide_empty'] ?? false),
        ];
    }

    protected static function date(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    /** @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable} van (inclusief) – tot (exclusief) */
    public static function range(array $period): array
    {
        $now = CarbonImmutable::now();
        $today = $now->startOfDay();

        return match ($period['preset']) {
            'today' => [$today, $today->addDay()],
            'this_week' => [$today->startOfWeek(), $today->startOfWeek()->addWeek()],
            'last_week' => [$today->startOfWeek()->subWeek(), $today->startOfWeek()],
            'this_month' => [$today->startOfMonth(), $today->startOfMonth()->addMonth()],
            'last_month' => [$today->startOfMonth()->subMonth(), $today->startOfMonth()],
            'last_30' => [$today->subDays(29), $today->addDay()],
            'last_90' => [$today->subDays(89), $today->addDay()],
            'last_12m' => [$today->startOfMonth()->subMonths(11), $today->startOfMonth()->addMonth()],
            'this_quarter' => [$today->firstOfQuarter(), $today->firstOfQuarter()->addMonths(3)],
            'this_year' => [$today->startOfYear(), $today->startOfYear()->addYear()],
            'last_year' => [$today->startOfYear()->subYear(), $today->startOfYear()],
            'custom' => [$period['from'] ? CarbonImmutable::parse($period['from']) : null, $period['to'] ? CarbonImmutable::parse($period['to'])->addDay() : null],
            default => [null, null],
        };
    }

    /** Gebruikt deze definitie de dimensie (als filter, groepering of splitsing)? */
    public static function usesDimension(array $def, string $dim): bool
    {
        return array_key_exists($dim, (array) ($def['filters'] ?? [])) || ($def['group'] ?? null) === $dim || ($def['split'] ?? null) === $dim;
    }

    /** Basisquery: bron, rechten, periode en filters (zonder groepering). */
    public static function query(array $def, User $user): Builder
    {
        $s = self::sources()[$def['source']];
        $q = DB::table($s['table'].' as t');
        if (isset($s['join'])) {
            ($s['join'])($q);
        }
        ($s['scope'])($q, $user, $def);

        $dateExpr = $s['dates'][$def['date']][1];
        [$from, $to] = self::range($def['period']);
        if ($from) {
            $q->whereRaw("{$dateExpr} >= ?", [$from->toDateTimeString()]);
        }
        if ($to) {
            $q->whereRaw("{$dateExpr} < ?", [$to->toDateTimeString()]);
        }

        foreach ((array) $def['filters'] as $dim => $values) {
            $expr = $s['dimensions'][$dim][1];
            $plain = array_values(array_filter($values, fn ($v) => $v !== self::NULL));
            $q->where(function ($w) use ($expr, $plain, $values) {
                if ($plain) {
                    $w->orWhereRaw("({$expr})::text in (".implode(',', array_fill(0, count($plain), '?')).')', $plain);
                }
                if (in_array(self::NULL, $values, true)) {
                    $w->orWhereRaw("({$expr}) is null");
                }
            });
        }

        return $q;
    }

    /** SQL-expressie voor een groepering (dimensie of tijd). */
    public static function groupExpr(array $def, string $group): string
    {
        $s = self::sources()[$def['source']];
        if (! str_starts_with($group, 'time:')) {
            return "({$s['dimensions'][$group][1]})::text";
        }
        $d = $s['dates'][$def['date']][1];

        return match (substr($group, 5)) {
            'weekday' => "extract(isodow from {$d})::int::text",
            'hour' => "lpad(extract(hour from {$d})::int::text, 2, '0')",
            default => "to_char(date_trunc('".substr($group, 5)."', {$d}), 'YYYY-MM-DD')",
        };
    }

    /**
     * Rapport uitvoeren.
     *
     * @return array{measure: array{key: string, label: string, format: string}, groupLabel: string, splitLabel: ?string, splits: list<array{key: string, label: string}>, rows: list<array{key: string, label: string, values: array<string, float|int|null>, total: float|int|null}>, total: float|int|null, note: ?string}
     */
    public static function run(array $def, User $user): array
    {
        $s = self::sources()[$def['source']];
        [$mLabel, $mExpr, $format, $additive] = $s['measures'][$def['measure']];
        $g = self::groupExpr($def, $def['group']);
        $sp = $def['split'] ? self::groupExpr($def, $def['split']) : null;
        $base = self::query($def, $user);
        if ($def['hide_empty']) {
            $base->whereRaw("{$g} is not null");
        }
        $cast = fn ($v) => $v === null ? null : ($format === 'int' ? (int) $v : round((float) $v, 2));

        $totals = (clone $base)->selectRaw("{$g} as g, {$mExpr} as v")->groupByRaw('1')->get()
            ->mapWithKeys(fn ($r) => [$r->g ?? self::NULL => $cast($r->v)]);
        $grand = $cast((clone $base)->selectRaw("{$mExpr} as v")->value('v'));

        // Volgorde en top-N van de groepen
        $keys = array_map('strval', $totals->keys()->all());
        if ($def['sort'] === 'value') {
            usort($keys, fn ($a, $b) => ($totals[$b] ?? 0) <=> ($totals[$a] ?? 0));
        }
        $note = null;
        $rest = [];
        if ($def['limit'] && count($keys) > $def['limit']) {
            $rest = array_slice($keys, $def['limit']);
            $keys = array_slice($keys, 0, $def['limit']);
            $note = $additive ? __(':count smaller groups merged into "Other".', ['count' => count($rest)]) : __(':count smaller groups left out.', ['count' => count($rest)]);
        }

        // Splitsing: hoogstens MAX_SPLITS kleuren, de rest "Overig"
        $splitKeys = ['_'];
        $cells = [];
        if ($sp) {
            $raw = (clone $base)->selectRaw("{$g} as g, {$sp} as s, {$mExpr} as v")->groupByRaw('1, 2')->get();
            $splitTotals = (clone $base)->selectRaw("{$sp} as s, {$mExpr} as v")->groupByRaw('1')->get()
                ->mapWithKeys(fn ($r) => [$r->s ?? self::NULL => $cast($r->v)]);
            $splitKeys = array_map('strval', $splitTotals->keys()->all());
            if (str_starts_with($def['split'], 'time:')) {
                sort($splitKeys);
            } else {
                usort($splitKeys, fn ($a, $b) => ($splitTotals[$b] ?? 0) <=> ($splitTotals[$a] ?? 0));
            }
            $foldSplits = count($splitKeys) > self::MAX_SPLITS;
            if ($foldSplits) {
                $splitKeys = array_slice($splitKeys, 0, self::MAX_SPLITS - ($additive ? 1 : 0));
                $note = trim(($note ?? '').' '.($additive ? __('Only the :count largest splits, the rest in "Other".', ['count' => count($splitKeys)]) : __('Only the :count largest splits.', ['count' => count($splitKeys)])));
            }
            foreach ($raw as $r) {
                $gk = (string) ($r->g ?? self::NULL);
                $sk = (string) ($r->s ?? self::NULL);
                if (! in_array($sk, $splitKeys, true)) {
                    if (! $additive) {
                        continue;
                    }
                    $sk = '__other';
                }
                $cells[$gk][$sk] = ($cells[$gk][$sk] ?? 0) + ($cast($r->v) ?? 0);
            }
            if ($foldSplits && $additive) {
                $splitKeys[] = '__other';
            }
        } else {
            foreach ($totals as $gk => $v) {
                $cells[$gk]['_'] = $v;
            }
        }

        // Tijdreeks zonder gaten (zodat een lijn geen periodes overslaat)
        if (str_starts_with($def['group'], 'time:') && $def['sort'] === 'label') {
            $keys = self::fillTime(substr($def['group'], 5), $keys, $def['period']);
        }

        $labels = self::labels($def, $def['group'], $keys);
        $rows = [];
        foreach ($keys as $k) {
            $values = [];
            foreach ($splitKeys as $sk) {
                $values[$sk] = $cells[$k][$sk] ?? ($additive ? 0 : null);
            }
            $rows[] = ['key' => (string) $k, 'label' => $labels[$k] ?? (string) $k, 'values' => $values, 'total' => $totals[$k] ?? ($additive ? 0 : null)];
        }
        if ($rest && $additive) {
            $values = [];
            foreach ($splitKeys as $sk) {
                $values[$sk] = array_sum(array_map(fn ($k) => $cells[$k][$sk] ?? 0, $rest));
            }
            $rows[] = ['key' => '__other', 'label' => __('Other'), 'values' => $values, 'total' => array_sum(array_map(fn ($k) => $totals[$k] ?? 0, $rest))];
        }

        $splitLabels = $sp ? self::labels($def, $def['split'], $splitKeys) : [];

        return [
            'measure' => ['key' => $def['measure'], 'label' => $mLabel, 'format' => $format, 'additive' => $additive],
            'groupLabel' => self::groupLabel($def, $def['group']),
            'splitLabel' => $def['split'] ? self::groupLabel($def, $def['split']) : null,
            'splits' => $sp ? array_map(fn ($k) => ['key' => (string) $k, 'label' => $k === '__other' ? __('Other') : ($splitLabels[$k] ?? (string) $k)], $splitKeys) : [],
            'rows' => $rows,
            'total' => $grand,
            'note' => $note,
        ];
    }

    public static function groupLabel(array $def, string $group): string
    {
        return str_starts_with($group, 'time:')
            ? __(':unit (:date)', ['unit' => __(self::TIME[substr($group, 5)]), 'date' => mb_strtolower(self::sources()[$def['source']]['dates'][$def['date']][0])])
            : self::sources()[$def['source']]['dimensions'][$group][0];
    }

    /** @param list<string> $keys @return list<string> */
    protected static function fillTime(string $unit, array $keys, array $period): array
    {
        if (in_array($unit, ['weekday', 'hour'], true)) {
            $all = $unit === 'weekday' ? array_map('strval', range(1, 7)) : array_map(fn ($h) => str_pad((string) $h, 2, '0', STR_PAD_LEFT), range(0, 23));

            return array_values(array_unique([...$all, ...array_filter($keys, fn ($k) => $k === self::NULL)]));
        }
        [$from, $to] = self::range($period);
        $real = array_filter($keys, fn ($k) => $k !== self::NULL);
        if (! $from && $real) {
            $from = CarbonImmutable::parse(min($real));
        }
        if (! $to && $real) {
            $to = CarbonImmutable::parse(max($real))->addDay();
        }
        if (! $from || ! $to) {
            return $keys;
        }
        $cursor = match ($unit) {
            'week' => $from->startOfWeek(), 'month' => $from->startOfMonth(), 'quarter' => $from->firstOfQuarter(), 'year' => $from->startOfYear(), default => $from->startOfDay(),
        };
        $out = [];
        for ($i = 0; $cursor < $to && $i < 1000; $i++) {
            $out[] = $cursor->toDateString();
            $cursor = match ($unit) {
                'week' => $cursor->addWeek(), 'month' => $cursor->addMonth(), 'quarter' => $cursor->addMonths(3), 'year' => $cursor->addYear(), default => $cursor->addDay(),
            };
        }

        return array_values(array_unique([...$out, ...array_diff($real, $out), ...array_filter($keys, fn ($k) => $k === self::NULL)]));
    }

    /** Leesbare namen voor groepssleutels (id's → namen, tijd → "nov 2026"). @return array<string, string> */
    public static function labels(array $def, string $group, array $keys): array
    {
        $out = [];
        $keys = array_map('strval', $keys);
        $ids = array_values(array_filter($keys, fn ($k) => $k !== self::NULL && $k !== '__other' && $k !== ''));
        if (str_starts_with($group, 'time:')) {
            // Maand- en dagnamen in de taal van de gebruiker (nl: "mrt 2026", "maandag")
            $locale = app()->getLocale();
            foreach ($ids as $k) {
                $out[$k] = match (substr($group, 5)) {
                    'weekday' => ctype_digit($k) && (int) $k >= 1 && (int) $k <= 7 ? CarbonImmutable::parse('2024-01-01')->addDays((int) $k - 1)->locale($locale)->isoFormat('dddd') : $k,
                    'hour' => $k.':00',
                    'day' => CarbonImmutable::parse($k)->format('d-m-Y'),
                    'week' => __('wk :week :year', ['week' => CarbonImmutable::parse($k)->isoWeek(), 'year' => CarbonImmutable::parse($k)->isoWeekYear()]),
                    'month' => rtrim(CarbonImmutable::parse($k)->locale($locale)->isoFormat('MMM'), '.').' '.CarbonImmutable::parse($k)->year,
                    'quarter' => __('Q:quarter :year', ['quarter' => CarbonImmutable::parse($k)->quarter, 'year' => CarbonImmutable::parse($k)->year]),
                    'year' => (string) CarbonImmutable::parse($k)->year,
                    default => $k,
                };
            }
        } else {
            $resolver = self::sources()[$def['source']]['dimensions'][$group][2];
            if (is_array($resolver)) {
                foreach ($ids as $k) {
                    $out[$k] = $resolver[$k] ?? $k;
                }
            } elseif ($resolver === 'text') {
                foreach ($ids as $k) {
                    $out[$k] = $k;
                }
            } else {
                $numeric = array_values(array_filter($ids, 'ctype_digit'));
                $table = $resolver === 'lookup' ? 'lookup_values' : $resolver;
                $column = match ($resolver) {
                    'assets' => "coalesce(nullif(summary, ''), number)",
                    'knowledge_items' => "number || ' ' || title",
                    'task_series' => 'subject',
                    default => 'name',
                };
                if ($numeric) {
                    $out = DB::table($table)->whereIn('id', $numeric)->selectRaw("id::text as id, {$column} as label")->pluck('label', 'id')->all();
                }
            }
        }
        foreach ($keys as $k) {
            if ($k === self::NULL || $k === '') {
                $out[$k] = __('(empty)');
            }
        }

        return $out;
    }

    /** Keuzes voor een filter: alle waarden die in de bron voorkomen (max 300). @return list<array{value: string, label: string}> */
    public static function options(array $def, string $dim, User $user): array
    {
        $s = self::sources()[$def['source']];
        if (! isset($s['dimensions'][$dim])) {
            return [];
        }
        $resolver = $s['dimensions'][$dim][2];
        if (is_array($resolver)) {
            return collect($resolver)->map(fn ($l, $v) => ['value' => (string) $v, 'label' => $l])->values()->all();
        }
        $q = DB::table($s['table'].' as t');
        if (isset($s['join'])) {
            ($s['join'])($q);
        }
        ($s['scope'])($q, $user, $def);
        $keys = $q->selectRaw("({$s['dimensions'][$dim][1]})::text as k")->distinct()->limit(300)->pluck('k')
            ->map(fn ($k) => (string) ($k ?? self::NULL))->all();
        $labels = self::labels($def, $dim, $keys);

        return collect($keys)->map(fn ($k) => ['value' => $k, 'label' => $labels[$k] ?? $k])->sortBy(fn ($o) => [$o['value'] === self::NULL ? 0 : 1, mb_strtolower($o['label'])])->values()->all();
    }

    /** Kaarten achter één cel (doorklikken). @return list<array{id: int, number: string, subject: ?string, url: string}> */
    public static function details(array $def, User $user, ?string $groupKey, ?string $splitKey, int $limit = 500): array
    {
        $s = self::sources()[$def['source']];
        if (! empty($s['no_details'])) {
            return [];
        }
        $q = self::query($def, $user);
        foreach ([[$def['group'], $groupKey], [$def['split'], $splitKey]] as [$dim, $key]) {
            if (! $dim || $key === null || $key === '' || $key === '__other') {
                continue;
            }
            $expr = self::groupExpr($def, $dim);
            $key === self::NULL ? $q->whereRaw("{$expr} is null") : $q->whereRaw("{$expr} = ?", [$key]);
        }
        $id = $s['card_id'] ?? 't.id';

        return $q->selectRaw("{$id} as id, {$s['number']} as number, {$s['subject']} as subject")->distinct()->orderByRaw('2 desc')->limit($limit)->get()
            ->map(fn ($r) => ['id' => (int) $r->id, 'number' => (string) $r->number, 'subject' => $r->subject, 'url' => $s['card'].$r->id])->all();
    }
}
