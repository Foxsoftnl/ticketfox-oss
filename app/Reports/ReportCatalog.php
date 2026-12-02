<?php

namespace App\Reports;

/**
 * Standaardrapporten (meegeleverde rapporten). Elk rapport is gewoon een definitie voor de ReportEngine;
 * de behandelaar kan het aanpassen en "Opslaan als" eigen rapport.
 */
class ReportCatalog
{
    /** @return array<string, array{name: string, description: string, definition: array<string, mixed>}> */
    public static function all(): array
    {
        $r = fn (string $name, string $description, array $def) => compact('name', 'description') + ['definition' => $def];
        $t = fn (array $def) => $def + ['source' => 'tickets', 'measure' => 'count', 'date' => 'reported', 'period' => ['preset' => 'last_90']];

        return [
            // Meldingen
            'meldingen-per-maand' => $r(__('Tickets reported per month'), __('Number of new tickets per month, split into first-line and second-line.'),
                $t(['group' => 'time:month', 'split' => 'line', 'period' => ['preset' => 'last_12m'], 'chart' => 'stacked'])),
            'gereed-per-week' => $r(__('Tickets resolved per week'), __('How many tickets were resolved per week.'),
                $t(['group' => 'time:week', 'date' => 'completed', 'chart' => 'line'])),
            'meldingen-per-categorie' => $r(__('Tickets per category'), __('What are the tickets about? The 15 largest categories.'),
                $t(['group' => 'category', 'limit' => 15, 'chart' => 'bar'])),
            'meldingen-per-soort' => $r(__('Tickets per type, per month'), __('Incidents, questions, requests … per month.'),
                $t(['group' => 'time:month', 'split' => 'ticket_type', 'period' => ['preset' => 'last_12m'], 'chart' => 'stacked'])),
            'meldingswijze' => $r(__('Entry method'), __('Through which channel tickets come in (phone, email, portal, …).'),
                $t(['group' => 'entry_type', 'chart' => 'pie'])),
            'open-per-groep' => $r(__('Open tickets per operator group'), __('Current workload per operator group, split by past target date.'),
                $t(['group' => 'operator_group', 'split' => 'overdue', 'period' => ['preset' => 'all'], 'filters' => ['state' => ['open']], 'chart' => 'stacked'])),
            'open-per-behandelaar' => $r(__('Open tickets per operator'), __('Current workload per operator.'),
                $t(['group' => 'operator', 'period' => ['preset' => 'all'], 'filters' => ['state' => ['open']], 'limit' => 25, 'chart' => 'bar'])),
            'op-tijd-per-maand' => $r(__('Percentage resolved on time per month'), __('Which share of the resolved tickets was within the target date (SLA).'),
                $t(['group' => 'time:month', 'measure' => 'on_time', 'date' => 'completed', 'period' => ['preset' => 'last_12m'], 'chart' => 'line'])),
            'op-tijd-per-groep' => $r(__('Resolved on time per operator group'), __('Percentage resolved on time per operator group, this period.'),
                $t(['group' => 'operator_group', 'measure' => 'on_time', 'date' => 'completed', 'chart' => 'bar'])),
            'doorlooptijd-per-categorie' => $r(__('Average duration per category'), __('How long (in hours, excluding on-hold time) a ticket is open on average until resolved.'),
                $t(['group' => 'category', 'measure' => 'lead', 'date' => 'completed', 'limit' => 15, 'chart' => 'bar'])),
            'doorlooptijd-per-prioriteit' => $r(__('Average duration per priority'), __('Average duration (hours) per priority, split by line.'),
                $t(['group' => 'priority', 'split' => 'line', 'measure' => 'lead', 'date' => 'completed', 'sort' => 'label', 'chart' => 'bar'])),
            'bestede-tijd-per-groep' => $r(__('Time spent per operator group'), __('Total registered time (hours) on tickets per operator group.'),
                $t(['group' => 'operator_group', 'measure' => 'time_spent', 'chart' => 'bar'])),
            'meldingen-per-organisatie' => $r(__('Tickets per organisation'), __('Which organisations report the most (top 20).'),
                $t(['group' => 'organisation', 'limit' => 20, 'hide_empty' => true, 'chart' => 'bar'])),
            'meldingen-per-object' => $r(__('Tickets per object'), __('Objects with the most tickets (top 20).'),
                $t(['group' => 'asset', 'limit' => 20, 'hide_empty' => true, 'chart' => 'bar'])),
            'meldingen-per-weekdag' => $r(__('Tickets per day of the week'), __('On which days the most tickets come in.'),
                $t(['group' => 'time:weekday', 'split' => 'line', 'chart' => 'stacked'])),
            'meldingen-per-uur' => $r(__('Tickets per hour of the day'), __('Busyness during the day, useful for staffing.'),
                $t(['group' => 'time:hour', 'chart' => 'bar'])),
            'afhandelingscodes' => $r(__('Closure codes'), __('How tickets were handled.'),
                $t(['group' => 'closure_code', 'date' => 'completed', 'hide_empty' => true, 'chart' => 'pie'])),

            // Waar komen de meldingen vandaan
            'meldingen-herkomst' => $r(__('Origin of tickets'), __('How tickets come in: self-service portal, email, phone, contract reminder, …'),
                $t(['group' => 'origin', 'chart' => 'pie'])),
            'meldingen-herkomst-per-maand' => $r(__('Origin of tickets per month'), __('The trend per month, split by origin (portal, email, phone, …).'),
                $t(['group' => 'time:month', 'split' => 'origin', 'period' => ['preset' => 'last_12m'], 'chart' => 'stacked'])),
            'meldingen-per-organisatie-per-maand' => $r(__('Tickets per organisation, per month'), __('The trend per month for the organisations with the most tickets.'),
                $t(['group' => 'time:month', 'split' => 'organisation', 'period' => ['preset' => 'last_12m'], 'chart' => 'stacked'])),
            'meldingen-per-vestiging' => $r(__('Tickets per site'), __('Which sites the most tickets come from (top 20).'),
                $t(['group' => 'location', 'limit' => 20, 'hide_empty' => true, 'chart' => 'bar'])),
            'meldingen-per-afdeling' => $r(__('Tickets per department'), __('Which requester departments the most tickets come from (top 20).'),
                $t(['group' => 'department', 'limit' => 20, 'hide_empty' => true, 'chart' => 'bar'])),
            'top-aanmelders' => $r(__('Top requesters'), __('Who reports the most tickets (top 20).'),
                $t(['group' => 'caller', 'limit' => 20, 'hide_empty' => true, 'chart' => 'bar'])),

            // Gebruik van de selfserviceportal (alleen totalen, geen namen)
            'portaal-bezoekers-per-dag' => $r(__('Portal: unique visitors per day'), __('How many different requesters used the self-service portal per day.'),
                ['source' => 'portal_visits', 'measure' => 'visitors', 'date' => 'date', 'group' => 'time:day', 'period' => ['preset' => 'last_30'], 'chart' => 'line']),
            'portaal-bezoekers-per-maand' => $r(__('Portal: unique visitors per month'), __('How many different requesters used the self-service portal per month.'),
                ['source' => 'portal_visits', 'measure' => 'visitors', 'date' => 'date', 'group' => 'time:month', 'period' => ['preset' => 'last_12m'], 'chart' => 'bar']),
            'portaal-paginas' => $r(__('Portal: most used sections'), __('Page views per section: home, knowledge base, services, my tickets, search, …'),
                ['source' => 'portal_visits', 'measure' => 'views', 'date' => 'date', 'group' => 'page', 'period' => ['preset' => 'last_90'], 'chart' => 'bar']),
            'portaal-bezoekers-per-organisatie' => $r(__('Portal: visitors per organisation'), __('Unique visitors of the self-service portal per organisation (top 20).'),
                ['source' => 'portal_visits', 'measure' => 'visitors', 'date' => 'date', 'group' => 'organisation', 'period' => ['preset' => 'last_90'], 'limit' => 20, 'hide_empty' => true, 'chart' => 'bar']),
            'portaal-formulieren' => $r(__('Portal: most used forms'), __('How many tickets were submitted through each form of the self-service portal.'),
                $t(['group' => 'portal_form', 'limit' => 15, 'hide_empty' => true, 'chart' => 'bar'])),
            'portaal-kennis-meest-bekeken' => $r(__('Portal: most viewed knowledge articles'), __('Knowledge articles that requesters viewed most often in the self-service portal (top 20).'),
                ['source' => 'knowledge', 'measure' => 'count', 'date' => 'viewed', 'group' => 'item', 'filters' => ['viewer' => ['portal']], 'period' => ['preset' => 'last_90'], 'limit' => 20, 'chart' => 'bar']),
            'portaal-zoektermen-zonder-resultaat' => $r(__('Portal: search terms without results'), __('What requesters searched for without finding anything: good topics for new knowledge articles.'),
                ['source' => 'portal_search', 'measure' => 'count', 'date' => 'created', 'group' => 'term', 'filters' => ['found' => ['no']], 'period' => ['preset' => 'last_90'], 'limit' => 25, 'chart' => 'table']),

            // Bestede tijd (per registratie: wie, wanneer, voor welke organisatie)
            'bestede-tijd-per-organisatie' => $r(__('Time spent per organisation'), __('Registered time (hours) on tickets per requester organisation, in the chosen period.'),
                ['source' => 'time', 'measure' => 'time_spent', 'date' => 'registered', 'group' => 'organisation', 'period' => ['preset' => 'last_month'], 'chart' => 'bar']),
            'bestede-tijd-per-behandelaar' => $r(__('Time spent per operator'), __('Registered time (hours) on tickets per operator, in the chosen period.'),
                ['source' => 'time', 'measure' => 'time_spent', 'date' => 'registered', 'group' => 'operator', 'period' => ['preset' => 'last_month'], 'chart' => 'bar']),
            'bestede-tijd-per-maand' => $r(__('Time spent per month'), __('Registered time (hours) on tickets per month, split by operator.'),
                ['source' => 'time', 'measure' => 'time_spent', 'date' => 'registered', 'group' => 'time:month', 'split' => 'operator', 'period' => ['preset' => 'last_12m'], 'chart' => 'stacked']),

            // Klanttevredenheid (feedback van aanmelders)
            'klanttevredenheid-per-maand' => $r(__('Customer satisfaction per month'), __('Average number of stars that requesters gave, per month.'),
                $t(['group' => 'time:month', 'measure' => 'feedback_avg', 'date' => 'feedback', 'period' => ['preset' => 'last_12m'], 'chart' => 'line'])),
            'klanttevredenheid-per-behandelaar' => $r(__('Customer satisfaction per operator'), __('Average number of stars per operator who received the feedback.'),
                $t(['group' => 'feedback_operator', 'measure' => 'feedback_avg', 'date' => 'feedback', 'period' => ['preset' => 'last_12m'], 'hide_empty' => true, 'chart' => 'bar'])),
            'klanttevredenheid-verdeling' => $r(__('Distribution of stars'), __('How often 1 to 5 stars were given.'),
                $t(['group' => 'feedback_rating', 'measure' => 'feedback_count', 'date' => 'feedback', 'period' => ['preset' => 'last_12m'], 'hide_empty' => true, 'sort' => 'label', 'chart' => 'bar'])),
            'klanttevredenheid-tevreden' => $r(__('Percentage satisfied per month'), __('Which share of the ratings was 4 or 5 stars.'),
                $t(['group' => 'time:month', 'measure' => 'feedback_happy', 'date' => 'feedback', 'period' => ['preset' => 'last_12m'], 'chart' => 'line'])),

            // Wijzigingen
            'wijzigingen-per-maand' => $r(__('Changes per month'), __('Requested changes per month, per kind.'),
                ['source' => 'changes', 'measure' => 'count', 'date' => 'requested', 'group' => 'time:month', 'split' => 'kind', 'period' => ['preset' => 'last_12m'], 'chart' => 'stacked']),
            'wijzigingen-per-fase' => $r(__('Changes per phase'), __('Where the changes are now.'),
                ['source' => 'changes', 'measure' => 'count', 'date' => 'requested', 'group' => 'phase', 'period' => ['preset' => 'all'], 'chart' => 'bar']),
            'wijzigingen-doorlooptijd' => $r(__('Change duration per change type'), __('Average number of days from request to closing.'),
                ['source' => 'changes', 'measure' => 'lead', 'date' => 'closed', 'group' => 'change_type', 'period' => ['preset' => 'last_12m'], 'chart' => 'bar']),

            // Problemen
            'problemen-per-status' => $r(__('Problems per status'), __('Open and handled problems per status.'),
                ['source' => 'problems', 'measure' => 'count', 'date' => 'created', 'group' => 'status', 'split' => 'known_error', 'period' => ['preset' => 'all'], 'chart' => 'stacked']),
            'problemen-meeste-meldingen' => $r(__('Linked tickets per problem category'), __('How many tickets are linked to problems, per category of the problem.'),
                ['source' => 'problems', 'measure' => 'tickets', 'date' => 'created', 'group' => 'category', 'period' => ['preset' => 'last_12m'], 'limit' => 15, 'chart' => 'bar']),

            // Assets
            'assets-per-soort' => $r(__('Assets per type'), __('Number of assets per asset type, split by status. To show archived assets: filter Archive.'),
                ['source' => 'assets', 'measure' => 'count', 'date' => 'created', 'group' => 'type', 'split' => 'operational', 'period' => ['preset' => 'all'], 'chart' => 'stacked']),

            // Taken
            'taken-uitgevoerd-per-behandelaar' => $r(__('Completed tasks per operator'), __('Tasks completed as Done or with a deviation, per operator who completed them.'),
                ['source' => 'tasks', 'measure' => 'count', 'date' => 'completed', 'group' => 'completed_by', 'split' => 'outcome', 'filters' => ['outcome' => ['done', 'anomaly']], 'period' => ['preset' => 'last_30'], 'hide_empty' => true, 'chart' => 'stacked']),
            'taken-per-afronding' => $r(__('Tasks per completion'), __('How tasks were completed: done, skipped or with a deviation, per month.'),
                ['source' => 'tasks', 'measure' => 'count', 'date' => 'completed', 'group' => 'time:month', 'split' => 'outcome', 'filters' => ['outcome' => ['done', 'skipped', 'anomaly']], 'period' => ['preset' => 'last_12m'], 'chart' => 'stacked']),
            'taken-verlopen-per-groep' => $r(__('Overdue tasks per operator group'), __('Tasks whose end date has passed and that have not been completed yet, per operator group.'),
                ['source' => 'tasks', 'measure' => 'count', 'date' => 'start', 'group' => 'operator_group', 'filters' => ['state' => ['overdue']], 'period' => ['preset' => 'all'], 'chart' => 'bar']),

            // Kennis
            'kennis-meest-bekeken' => $r(__('Most viewed knowledge articles'), __('Top 20 knowledge articles by number of views, operators and portal.'),
                ['source' => 'knowledge', 'measure' => 'count', 'date' => 'viewed', 'group' => 'item', 'split' => 'viewer', 'period' => ['preset' => 'last_90'], 'limit' => 20, 'chart' => 'stacked']),
        ];
    }
}
