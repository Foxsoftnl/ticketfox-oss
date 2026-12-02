<?php

namespace App\Actions\Tenants;

use App\Models\LookupValue;
use App\Models\Setting;
use App\Support\Locales;

/**
 * Standaardwaarden van de opzoeklijsten in een nieuwe omgeving (meldingen, problemen, wijzigingen),
 * gebaseerd op een gangbare servicedeskinrichting. De klant past ze daarna zelf aan.
 *
 * Vult alleen lijsten die nog helemaal leeg zijn: wat een omgeving al zelf heeft ingericht, blijft onaangeroerd.
 * Daardoor ook veilig om op bestaande omgevingen te draaien (ticketfox:standaardlijsten).
 *
 * Namen zijn Engelse brontekst en komen in de gekozen taal (standaard de hoofdtaal) in de lijsten.
 * Let op: "E-mail" en "Selfserviceportal" (soort binnenkomst) zoekt de code op naam (mailimport en portaal).
 */
class SeedDefaultLists
{
    /** Reden voor archiveren (algemene opzoeklijst: personen, organisaties, middelen, …). Engelse brontekst. */
    public const ARCHIVE_REASONS = ['No longer in use', 'Out of service', 'Left the organisation', 'Created twice', 'Sold or disposed of', 'Broken', 'Other'];

    /** @return list<string> de redenen voor archiveren in de gekozen taal */
    public static function archiveReasons(?string $locale = null): array
    {
        $locale ??= Locales::default();

        return array_map(fn ($r) => __($r, [], $locale), self::ARCHIVE_REASONS);
    }

    /** @return list<string> de lijsten die zijn gevuld */
    public function __invoke(?string $locale = null): array
    {
        $locale ??= Locales::default();
        $t = fn (string $text) => __($text, [], $locale);
        $filled = [];
        // Ids per Engelse brontekst (de naam in de database is de vertaling)
        $list = function (string $list, array $items) use (&$filled, $t): ?array {
            if (LookupValue::query()->where('list', $list)->exists()) {
                return null;
            }
            $ids = [];
            foreach (array_values($items) as $i => $item) {
                [$name, $meta] = is_array($item) ? $item : [$item, null];
                $ids[$name] = LookupValue::create(['list' => $list, 'name' => $t($name), 'position' => $i, 'meta' => $meta])->id;
            }
            $filled[] = $list;

            return $ids;
        };

        // ---- Meldingen ----
        $list('entry_types', ['By phone', 'E-mail', 'Self-service portal', 'In person', 'Self-registered']);
        $list('ticket_types', ['Incident', 'Request', 'Question', 'Purchase order', 'Feedback']);
        $list('statuses', [
            ['Not started', ['on_hold' => false]],
            ['Being handled', ['on_hold' => false]],
            ['Waiting for customer', ['on_hold' => true]],
            ['Waiting for supplier', ['on_hold' => true]],
            ['Resolved', ['on_hold' => false, 'completes' => true]],
            ['Closed', ['on_hold' => false, 'completes' => true, 'closes' => true]],
        ]);
        $impacts = $list('impacts', ['Individual', 'Team', 'Department', 'Organisation']);
        $urgencies = $list('urgencies', ['Low', 'Normal', 'High', 'Critical']);
        $d = $list('durations', [
            ['1 hour', ['minutes' => 60]],
            ['4 hours', ['minutes' => 240]],
            ['1 day', ['minutes' => 480]],
            ['2 days', ['minutes' => 960]],
            ['1 week', ['minutes' => 2400]],
            ['2 weeks', ['minutes' => 4800]],
        ]);
        // Doorlooptijden: uit de lijst hierboven, of (al ingericht) op naam
        $duration = fn (string $name) => $d[$name] ?? LookupValue::query()->where('list', 'durations')->where('name', $t($name))->value('id');
        $priorities = $list('priorities', [
            ['P1 Critical', ['duration_id' => $duration('4 hours'), 'color' => '#dc2626']],
            ['P2 High', ['duration_id' => $duration('1 day'), 'color' => '#ea580c']],
            ['P3 Normal', ['duration_id' => $duration('2 days'), 'color' => '#2563eb']],
            ['P4 Low', ['duration_id' => $duration('1 week'), 'color' => '#64748b']],
        ]);
        $list('closure_codes', ['Solved', 'Solved with workaround', 'From knowledge base', 'Own knowledge / experience', 'No action needed', 'Duplicate ticket']);

        // Prioriteitsmatrix urgentie × impact (alleen als impact, urgentie en prioriteit hier net zijn aangemaakt)
        if ($impacts && $urgencies && $priorities && ! Setting::get('tickets.priority_matrix')) {
            $grid = [
                'Critical' => ['P2 High', 'P1 Critical', 'P1 Critical', 'P1 Critical'],
                'High' => ['P3 Normal', 'P2 High', 'P2 High', 'P1 Critical'],
                'Normal' => ['P4 Low', 'P3 Normal', 'P3 Normal', 'P2 High'],
                'Low' => ['P4 Low', 'P4 Low', 'P3 Normal', 'P3 Normal'],
            ];
            $matrix = [];
            foreach ($grid as $urgency => $row) {
                foreach (['Individual', 'Team', 'Department', 'Organisation'] as $i => $impact) {
                    $matrix[$urgencies[$urgency]][$impacts[$impact]] = $priorities[$row[$i]];
                }
            }
            Setting::put('tickets.priority_matrix', $matrix);
            $filled[] = 'priority_matrix';
        }

        // ---- Algemeen ----
        $list('archive_reasons', self::ARCHIVE_REASONS);

        // ---- Contracten ----
        $list('contract_types', ['Purchase', ['Sale', ['sale' => true]]]);
        $list('contract_attachment_types', ['Contract', 'Invoice', 'Other']);

        // ---- Problemen ----
        $list('problem_types', ['Reactive (based on tickets)', 'Proactive']);
        $list('problem_statuses', [
            'Registered', 'Under investigation', 'Known error', 'Waiting for change',
            ['Solved', ['completes' => true]], ['Closed', ['closes' => true]],
        ]);
        $list('problem_closure_codes', ['Solved', 'Solved with change', 'Workaround is sufficient', 'Not reproducible', 'Lapsed']);
        $list('known_error_causes', ['Hardware', 'Software', 'Configuration', 'Supplier', 'Human error', 'Unknown']);
        $list('known_error_statuses', [
            'Registered', 'Being handled', 'Waiting for change',
            ['Solved', ['completes' => true]], ['Closed', ['closes' => true]],
        ]);

        // ---- Wijzigingen ----
        $list('change_types', ['Standard change', 'Normal change', 'Major change (CAB approval)']);
        $list('change_statuses', [
            'Not started', 'Being handled', 'Waiting for supplier', 'Planned', 'Carried out', ['Finalised', ['closes' => true]],
        ]);
        $list('activity_statuses', ['Not started', 'Being handled', 'Waiting', ['Resolved', ['completes' => true]]]);

        // ---- Taken ----
        $list('task_types', ['Maintenance', 'Check', 'Updates', 'Backup']);
        $list('task_statuses', ['Planned', 'Being handled', 'Waiting']);

        return $filled;
    }
}
