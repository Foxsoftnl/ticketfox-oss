<?php

namespace App\Actions\Tenants;

use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Setting;
use App\Support\Locales;

/**
 * Standaardinrichting meldingenbeheer (gebaseerd op een gangbare servicedeskinrichting).
 */
class SeedTicketDefaults
{
    public function __invoke(?string $locale = null): void
    {
        $locale ??= Locales::default();
        $t = fn (string $text) => __($text, [], $locale);
        // Ids per Engelse brontekst (de naam in de database is de vertaling)
        $list = function (string $list, array $items) use ($t) {
            $ids = [];
            foreach (array_values($items) as $i => $item) {
                [$name, $meta] = is_array($item) ? $item : [$item, null];
                $ids[$name] = LookupValue::firstOrCreate(['list' => $list, 'name' => $t($name)], ['position' => $i, 'meta' => $meta])->id;
            }

            return $ids;
        };

        $list('ticket_types', ['Incident', 'Request', 'Question', 'Event', 'Purchase order', 'Feedback', 'Security incident', 'Maintenance']);
        $list('entry_types', ['By phone', 'E-mail', 'Self-service portal (channel)', 'Front desk', 'Mobile app', 'Chat']);
        $impacts = $list('impacts', ['Organisation', 'Department', 'Team', 'Individual']);
        $urgencies = $list('urgencies', ['Critical', 'Normal', 'Low', 'Project', 'Purchase order']);

        $d = $list('durations', [
            ['4 hours', ['minutes' => 240]],
            ['1 working day', ['minutes' => 480]],
            ['2 working days', ['minutes' => 960]],
            ['1 week', ['minutes' => 2400]],
            ['2 weeks', ['minutes' => 4800]],
            ['1 month', ['minutes' => 9600]],
        ]);

        $p = $list('priorities', [
            ['P1', ['duration_id' => $d['4 hours'], 'color' => '#dc2626']],
            ['P2', ['duration_id' => $d['1 working day'], 'color' => '#ea580c']],
            ['P3', ['duration_id' => $d['2 working days'], 'color' => '#d97706']],
            ['P4', ['duration_id' => $d['1 week'], 'color' => '#2563eb']],
            ['P5', ['duration_id' => $d['2 weeks'], 'color' => '#64748b']],
            ['P6', ['duration_id' => $d['2 weeks'], 'color' => '#94a3b8']],
        ]);

        // Standaardstatussen
        $list('statuses', [
            ['Not started', ['on_hold' => false]],
            ['Waiting for customer', ['on_hold' => true]],
            ['Waiting for handling', ['on_hold' => false]],
            ['Waiting for supplier', ['on_hold' => true]],
            ['Waiting for hotfix', ['on_hold' => true]],
            ['Awaiting approval', ['on_hold' => true]],
            ['Appointment', ['on_hold' => false]],
            ['Being handled', ['on_hold' => false]],
            ['Resolved', ['on_hold' => false, 'completes' => true]],
            ['Closed', ['on_hold' => false, 'completes' => true, 'closes' => true]],
        ]);
        $list('escalation_reasons', ['Specialist knowledge needed', 'Beyond first-line authority', 'Supplier needed', 'Physical presence needed', 'Could not be solved within the duration']);
        $list('deescalation_reasons', ['Escalated unnecessarily', 'First line can handle this', 'Waiting for information from requester']);
        $list('closure_codes', ['Solved', 'Workaround', 'No action needed', 'Referred', 'Duplicate ticket']);
        $list('archive_reasons', ['No longer in use', 'Duplicated', 'Out of service']);

        // Prioriteitenmatrix urgentie × impact
        $grid = [
            'Purchase order' => ['P4', 'P4', 'P5', 'P6'],
            'Project' => ['P4', 'P4', 'P5', 'P6'],
            'Critical' => ['P1', 'P1', 'P2', 'P2'],
            'Normal' => ['P2', 'P3', 'P4', 'P5'],
            'Low' => ['P3', 'P4', 'P5', 'P6'],
        ];
        $matrix = [];
        foreach ($grid as $urgency => $row) {
            foreach (['Organisation', 'Department', 'Team', 'Individual'] as $i => $impact) {
                $matrix[$urgencies[$urgency]][$impacts[$impact]] = $p[$row[$i]];
            }
        }
        Setting::put('tickets.priority_matrix', $matrix);

        Setting::put('tickets.numbering', ['format' => '{YY} {MM} {DD} {###}', 'reset' => 'daily']);
        Setting::put('tickets.general', [
            'deadline_from' => 'created',      // created | changed
            'escalation_reason' => false,
            'use_on_hold' => true,
            'pause_sla_on_hold' => true,
            'major_incidents' => true,
            'show_external_number' => true,
            'time_registration' => false,
        ]);

        // Categorieën
        $servicedesk = OperatorGroup::where('name', 'Servicedesk')->value('id');
        foreach (['Infrastructure' => ['Network', 'Server', 'Internet'], 'Software' => ['Application', 'Licence', 'Website'], 'Hardware' => ['Laptop/PC', 'Printer', 'Phone'], 'Security' => ['Phishing', 'Access'], 'Other' => ['Other']] as $i => $subs) {
            static $pos = 0;
            $cat = Category::firstOrCreate(['name' => $t($i), 'parent_id' => null], ['position' => $pos++, 'first_line_group_id' => $servicedesk]);
            foreach ($subs as $j => $sub) {
                Category::firstOrCreate(['name' => $t($sub), 'parent_id' => $cat->id], ['position' => $j]);
            }
        }
    }
}
