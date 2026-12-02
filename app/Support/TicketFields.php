<?php

namespace App\Support;

use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Setting;

/**
 * Velden van een melding per lijn instellen ("Eerstelijns meldingen" / "Tweedelijns meldingen"):
 * zichtbaar ja/nee en verplicht: nooit / altijd / bij gereedmelden / bij afmelden.
 * Eén bron voor zowel de server (validatie) als de meldingkaart (sterretjes, verbergen).
 */
class TicketFields
{
    /**
     * veld => [label, kan verborgen worden, standaard verplicht, vast verplicht (niet instelbaar)]
     *
     * @return array<string, array{label: string, hideable: bool, required: string, locked?: bool}>
     */
    public static function catalog(): array
    {
        return [
            'subject' => ['label' => __('Brief description'), 'hideable' => false, 'required' => 'always', 'locked' => true],
            // Altijd verplicht bij een nieuwe melding (niet instelbaar)
            'request' => ['label' => __('Request'), 'hideable' => false, 'required' => 'always', 'locked' => true],
            'entry_type_id' => ['label' => __('Entry type'), 'hideable' => true, 'required' => 'never'],
            'ticket_type_id' => ['label' => __('Ticket type'), 'hideable' => true, 'required' => 'always'],
            'category_id' => ['label' => __('Category'), 'hideable' => true, 'required' => 'always'],
            'subcategory_id' => ['label' => __('Subcategory'), 'hideable' => true, 'required' => 'never'],
            'external_number' => ['label' => __('External number'), 'hideable' => true, 'required' => 'never'],
            'asset_id' => ['label' => __('Object'), 'hideable' => false, 'required' => 'never'],
            'impact_id' => ['label' => __('Impact'), 'hideable' => true, 'required' => 'always'],
            'urgency_id' => ['label' => __('Urgency'), 'hideable' => true, 'required' => 'always'],
            'priority_id' => ['label' => __('Priority'), 'hideable' => true, 'required' => 'never'],
            'duration_id' => ['label' => __('Duration'), 'hideable' => true, 'required' => 'never'],
            'deadline_at' => ['label' => __('Target date'), 'hideable' => true, 'required' => 'never'],
            // Altijd verplicht (ook bij de-escaleren): een melding moet altijd in een bak zitten
            'operator_group_id' => ['label' => __('Operator group'), 'hideable' => false, 'required' => 'always', 'locked' => true],
            'operator_id' => ['label' => __('Operator'), 'hideable' => false, 'required' => 'never'],
            'status_id' => ['label' => __('Status'), 'hideable' => true, 'required' => 'never'],
            'closure_code_id' => ['label' => __('Closure code'), 'hideable' => true, 'required' => 'never'],
            'action' => ['label' => __('Action'), 'hideable' => false, 'required' => 'never'],
            'time_spent' => ['label' => __('Time spent'), 'hideable' => false, 'required' => 'never'],
        ];
    }

    /** Velden met een standaardwaarde per lijn: veld => bron (opzoeklijst, 'category' of 'group'). */
    public const DEFAULTABLE = [
        'entry_type_id' => 'entry_types', 'ticket_type_id' => 'ticket_types', 'category_id' => 'category',
        'impact_id' => 'impacts', 'urgency_id' => 'urgencies', 'status_id' => 'statuses', 'operator_group_id' => 'group',
    ];

    /** Keuzes voor "verplicht" (Engelse brontekst; vertaald via requiredOptions()). */
    public const REQUIRED = [
        'never' => 'Not required',
        'always' => 'Always required',
        'completed' => 'Required when resolving or closing',
        'closed' => 'Required when closing',
    ];

    /** @return array<string, string> waarde => vertaald label */
    public static function requiredOptions(): array
    {
        return array_map(fn (string $label) => __($label), self::REQUIRED);
    }

    /** @return array{fields: array<string, array{visible: bool, required: string}>, auto_operator: string, min_time: int, round_time: int} */
    public static function config(int $line, bool $applyGeneral = true): array
    {
        $saved = (array) Setting::get("tickets.fields.{$line}", []);
        // Algemene schakelaars (Meldingenbeheer → Algemeen) uit = veld nergens zichtbaar (en dus nooit verplicht)
        $hiddenEverywhere = $applyGeneral ? array_keys(self::globallyOff()) : [];
        $fields = [];
        foreach (self::catalog() as $key => $def) {
            $s = $saved['fields'][$key] ?? [];
            $fields[$key] = [
                'visible' => in_array($key, $hiddenEverywhere, true) ? false : ($def['hideable'] ? (bool) ($s['visible'] ?? true) : true),
                'required' => ($def['locked'] ?? false) ? $def['required'] : ($s['required'] ?? $def['required']),
                'default' => isset(self::DEFAULTABLE[$key]) && ! empty($s['default']) ? (int) $s['default'] : null,
            ];
        }

        return [
            'fields' => $fields,
            'auto_operator' => $saved['auto_operator'] ?? 'never', // never | self
            'min_time' => (int) ($saved['min_time'] ?? 0),
            'round_time' => (int) ($saved['round_time'] ?? 0),
        ];
    }

    /**
     * Standaardwaarden van een lijn (Meldingenbeheer → Eerstelijns/Tweedelijns meldingen), alleen nog bestaande en actieve waarden.
     *
     * @return array<string, int> veld => id
     */
    public static function defaults(int $line): array
    {
        $out = [];
        foreach (self::config($line, false)['fields'] as $key => $f) {
            if (! $f['default']) {
                continue;
            }
            $ok = collect(self::defaultOptions($line)[$key] ?? [])->contains('value', $f['default']);
            if ($ok) {
                $out[$key] = $f['default'];
            }
        }

        return $out;
    }

    /** Keuzes voor de standaardwaarde per veld. @return array<string, list<array{value: int, label: string}>> */
    public static function defaultOptions(int $line): array
    {
        $map = fn ($rows) => $rows->map(fn ($r) => ['value' => (int) $r->id, 'label' => (string) $r->name])->values()->all();
        $out = [];
        foreach (self::DEFAULTABLE as $key => $source) {
            $out[$key] = match ($source) {
                'category' => $map(Category::query()->whereNull('parent_id')->whereNull('archived_at')->orderBy('name')->get(['id', 'name'])),
                'group' => $map(OperatorGroup::query()->whereNull('archived_at')->orderBy('name')->get(['id', 'name', 'tasks'])
                    ->filter(fn ($g) => in_array($line === 2 ? 'second_line' : 'first_line', (array) $g->tasks, true))),
                default => $map(LookupValue::query()->list($source)->whereNull('archived_at')->get(['id', 'name'])),
            };
        }

        return $out;
    }

    /** Velden die bij Meldingenbeheer → Algemeen zijn uitgeschakeld: veld => reden. @return array<string, string> */
    public static function globallyOff(): array
    {
        $general = (array) Setting::get('tickets.general', []);
        $off = [];
        if (! ($general['show_external_number'] ?? true)) {
            $off['external_number'] = __('":setting" is off in Ticket management → General', ['setting' => __('Show external number')]);
        }
        if (! ($general['use_closure_code'] ?? true)) {
            $off['closure_code_id'] = __('":setting" is off in Ticket management → General', ['setting' => __('Use closure code')]);
        }

        return $off;
    }

    /** Is het veld verplicht in deze situatie? */
    public static function isRequired(int $line, string $field, bool $completing, bool $closing): bool
    {
        $cfg = self::config($line)['fields'][$field] ?? ['visible' => true, 'required' => 'never'];
        // Een veld dat niet wordt weergegeven, kan niet verplicht zijn
        if (! $cfg['visible']) {
            return false;
        }
        $req = $cfg['required'];

        return $req === 'always' || ($req === 'completed' && ($completing || $closing)) || ($req === 'closed' && $closing);
    }
}
