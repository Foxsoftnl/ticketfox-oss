<?php

namespace App\Support;

use App\Models\LookupValue;
use App\Models\Setting;
use Illuminate\Validation\ValidationException;

/**
 * Velden van wijzigingen en activiteiten instellen (Wijzigingsbeheer → Velden):
 * per soort (eenvoudig, uitgebreid, activiteit) zichtbaar ja/nee en verplicht: nooit / altijd / bij sluiten (activiteit: bij afronden).
 * Eén bron voor de server (niet opslaan en valideren) en de kaarten (verbergen, sterretjes).
 * De algemene schakelaars (Wijzigingsbeheer → Algemeen: bestede tijd, kosten, begroting) zetten velden overal uit.
 */
class ChangeFields
{
    /** Engelse brontekst; vertaald via scopes() / requiredOptions(). */
    public const SCOPES = ['simple' => 'Simple change', 'extended' => 'Extended change', 'activity' => 'Activities'];

    public const REQUIRED = [
        'never' => 'Not required',
        'always' => 'Always required',
        'closed' => 'Required when closing / completing',
    ];

    /** @return array<string, string> soort => vertaald label */
    public static function scopes(): array
    {
        return array_map(fn (string $label) => __($label), self::SCOPES);
    }

    /** @return array<string, string> waarde => vertaald label */
    public static function requiredOptions(): array
    {
        return array_map(fn (string $label) => __($label), self::REQUIRED);
    }

    /** Instellingen van Wijzigingsbeheer → Algemeen (schema-pagina). */
    public static function general(): array
    {
        return SettingsSchema::values('wijzigingen-algemeen');
    }

    /**
     * veld => label (+ alleen bij simple/extended). Getallen (tijd, kosten) tellen als leeg bij 0.
     *
     * @return array<string, array{label: string, number?: bool}>
     */
    public static function catalog(string $scope): array
    {
        if ($scope === 'activity') {
            return [
                'description' => ['label' => __('Description')],
                'planned_start_at' => ['label' => __('Planned start date')],
                'planned_end_at' => ['label' => __('Planned end date')],
                'operator_group_id' => ['label' => __('Operator group')],
                'operator_id' => ['label' => __('Operator')],
                'status_id' => ['label' => __('Status')],
                'time_spent_minutes' => ['label' => __('Time spent'), 'number' => true],
            ];
        }
        $simple = $scope === 'simple';

        return array_filter([
            'caller_id' => ['label' => __('Requester (change)')],
            'request' => ['label' => __('Request')],
            'change_type_id' => ['label' => __('Change type')],
            // Standaard alleen zichtbaar als de opzoeklijst (Instellingen → Opzoeklijsten → Reden van wijziging) waarden heeft
            'change_reason_id' => ['label' => __('Reason for change'), 'lookup' => 'change_reasons'],
            'category_id' => ['label' => __('Category')],
            'subcategory_id' => ['label' => __('Subcategory')],
            'external_number' => ['label' => __('External number')],
            'object' => ['label' => __('Object/location')],
            'impact_id' => ['label' => __('Impact')],
            'urgency_id' => ['label' => __('Urgency')],
            'priority_id' => ['label' => __('Priority')],
            'coordinator_id' => ['label' => __('Coordinator')],
            'status_id' => ['label' => __('Status')],
            'operator_group_id' => $simple ? ['label' => __('Operator group')] : null,
            'operator_id' => $simple ? ['label' => __('Operator')] : null,
            'supplier_id' => $simple ? ['label' => __('Supplier')] : null,
            'approver_group_id' => ['label' => __('Authorisation by (operator group)')],
            'approver_id' => ['label' => __('Authorisation by (operator)')],
            'submitted_at' => ['label' => __('Date submitted')],
            'planned_authorization_at' => ['label' => __('Planned authorisation date')],
            'planned_start_at' => $simple ? ['label' => __('Planned start date')] : null,
            'planned_implementation_at' => ['label' => __('Planned implementation date')],
            'planned_end_at' => $simple ? null : ['label' => __('Planned end date')],
            'time_spent_minutes' => ['label' => __('Time spent'), 'number' => true],
            'budget_minutes' => ['label' => __('Budgeted time'), 'number' => true],
            'costs' => ['label' => __('Costs'), 'number' => true],
            'budget_costs' => ['label' => __('Budgeted costs'), 'number' => true],
            'remarks' => ['label' => __('Remarks')],
            'involved_internal' => ['label' => __('Internal stakeholders')],
            'involved_external' => ['label' => __('External stakeholders')],
            'risks' => ['label' => __('Risks')],
            'communication' => ['label' => __('Communication')],
            'fallback' => ['label' => __('Fallback scenario')],
            'test_method' => ['label' => __('Testing: method used')],
            'tested_by' => ['label' => __('Tested by')],
            'acceptance_method' => ['label' => __('Acceptance via')],
            'acceptant' => ['label' => __('Acceptor')],
            'test_notes' => ['label' => __('Notes on testing')],
        ]);
    }

    /** Velden die bij Wijzigingsbeheer → Algemeen zijn uitgeschakeld: veld => reden. @return array<string, string> */
    public static function globallyOff(string $scope): array
    {
        $g = self::general();
        $why = fn (string $s) => __('":setting" is off in Change management → General', ['setting' => $s]);
        $off = [];
        if ($scope === 'activity') {
            if (! ($g['activity_time_registration'] ?? true)) {
                $off['time_spent_minutes'] = $why(__('Activities: register time spent'));
            }

            return $off;
        }
        if (! ($g['time_registration'] ?? true)) {
            $off['time_spent_minutes'] = $why(__('Register time spent'));
        }
        if (! ($g['budget_registration'] ?? true)) {
            $off['budget_minutes'] = $off['budget_costs'] = $why(__('Register budget'));
        }
        if (! ($g['costs_registration'] ?? true)) {
            $off['costs'] = $off['budget_costs'] = $why(__('Register costs'));
        }

        return $off;
    }

    /** @return array{fields: array<string, array{visible: bool, required: string}>} */
    public static function config(string $scope, bool $applyGeneral = true): array
    {
        $saved = (array) (Setting::get('changes.fields', [])[$scope] ?? []);
        $off = $applyGeneral ? self::globallyOff($scope) : [];
        $fields = [];
        foreach (self::catalog($scope) as $key => $def) {
            $s = $saved[$key] ?? [];
            $visible = isset($off[$key]) ? false : (bool) ($s['visible'] ?? (isset($def['lookup']) ? self::listInUse($def['lookup']) : true));
            $req = $s['required'] ?? 'never';
            $fields[$key] = [
                'visible' => $visible,
                // Een veld dat niet wordt weergegeven, kan niet verplicht zijn
                'required' => $visible && isset(self::REQUIRED[$req]) ? $req : 'never',
            ];
        }

        return ['fields' => $fields];
    }

    /** Heeft een opzoeklijst actieve waarden? (Dan is een nieuw veld met die lijst standaard zichtbaar.) */
    protected static function listInUse(string $list): bool
    {
        return LookupValue::query()->where('list', $list)->whereNull('archived_at')->exists();
    }

    /** Verborgen velden (worden niet opgeslagen). @return list<string> */
    public static function hidden(string $scope): array
    {
        return collect(self::config($scope)['fields'])->reject(fn ($f) => $f['visible'])->keys()
            ->flatMap(fn ($k) => $k === 'object' ? ['regarding', 'asset_id', 'location_id'] : [$k])->values()->all();
    }

    /**
     * Invoer van de kaart opschonen (verborgen velden eruit) en verplichte velden controleren.
     *
     * @param  array<string, mixed>  $data  gevalideerde invoer
     * @param  array<string, mixed>  $current  huidige waarden van het record (bij bijwerken)
     * @return array<string, mixed>
     */
    public static function enforce(string $scope, array $data, array $current, bool $closing): array
    {
        foreach (self::hidden($scope) as $k) {
            unset($data[$k]);
        }
        self::assertComplete($scope, array_replace($current, $data), $closing);

        return $data;
    }

    /** Ontbrekende verplichte velden → validatiefout per veld. @param array<string, mixed> $values */
    public static function assertComplete(string $scope, array $values, bool $closing): void
    {
        $catalog = self::catalog($scope);
        $errors = [];
        foreach (self::config($scope)['fields'] as $key => $cfg) {
            $needed = $cfg['required'] === 'always' || ($cfg['required'] === 'closed' && $closing);
            // Zo snel mogelijk: geplande datums niet verplicht
            if (! $needed || (! empty($values['asap']) && str_starts_with($key, 'planned_'))) {
                continue;
            }
            $empty = match (true) {
                $key === 'object' => blank($values['asset_id'] ?? null) && blank($values['location_id'] ?? null),
                (bool) ($catalog[$key]['number'] ?? false) => (float) ($values[$key] ?? 0) <= 0,
                in_array($key, ['request', 'remarks', 'risks', 'communication', 'fallback', 'test_notes', 'description'], true) => Html::isEmpty($values[$key] ?? null),
                default => blank($values[$key] ?? null),
            };
            if ($empty) {
                $field = mb_strtolower($catalog[$key]['label']);
                $errors[$key === 'object' ? 'asset_id' : $key] = match (true) {
                    $cfg['required'] !== 'closed' => __('Fill in :field.', ['field' => $field]),
                    $scope === 'activity' => __('Fill in :field (required when completing).', ['field' => $field]),
                    default => __('Fill in :field (required when closing).', ['field' => $field]),
                };
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
