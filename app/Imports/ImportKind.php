<?php

namespace App\Imports;

use App\Models\ImportBatchItem;
use App\Models\User;

/**
 * Wat je kunt importeren (personen, organisaties, …, assets van één soort): velden, herkennen van bestaande kaarten
 * en het verwerken / ongedaan maken van één regel.
 *
 * Een veld: ['key', 'label', 'type' (text|number|date|bool|select|relation|…), 'required', 'aliases', 'options'?, 'help'?].
 */
abstract class ImportKind
{
    abstract public function slug(): string;

    /** "Personen", "Assets: Laptop" */
    abstract public function title(): string;

    /** "persoon", "asset" */
    abstract public function singular(): string;

    abstract public function allows(User $user, string $action): bool;

    /** @return list<array<string, mixed>> */
    abstract public function fields(): array;

    /** Herkennen van bestaande kaarten: veldsleutel => omschrijving. @return array<string, string> */
    abstract public function matchOptions(): array;

    /** Voorbeeldregel voor het voorbeeldbestand: veldsleutel => waarde. @return array<string, string> */
    abstract public function example(): array;

    /**
     * Eén regel verwerken. $values = veldsleutel => celwaarde (alleen toegewezen kolommen, lege cellen weggelaten).
     *
     * @param  array<string, string>  $values
     * @return array{status: string, message?: ?string, title?: ?string, url?: ?string, changes?: list<array{0: string, 1: ?string, 2: ?string}>, item?: array<string, mixed>}
     */
    abstract public function apply(array $values, ImportRun $run): array;

    /** Eén aangemaakte of bijgewerkte kaart terugdraaien. @return array{0: string, 1: ?string} [uitkomst, toelichting] */
    abstract public function undo(ImportBatchItem $item, ImportRun $run): array;

    /** Extra uitleg in stap 1. @return list<string> */
    public function notes(): array
    {
        return [];
    }

    /** Veld bij sleutel. @return array<string, mixed>|null */
    public function field(string $key): ?array
    {
        return collect($this->fields())->firstWhere('key', $key);
    }

    /** Velden die naar de frontend gaan. */
    public function describe(): array
    {
        return [
            'slug' => $this->slug(),
            'title' => $this->title(),
            'singular' => $this->singular(),
            'fields' => collect($this->fields())->map(fn ($f) => [
                'key' => $f['key'], 'label' => $f['label'], 'type' => $f['type'], 'required' => (bool) ($f['required'] ?? false),
                'aliases' => array_values($f['aliases'] ?? []), 'help' => $f['help'] ?? null,
                'options' => isset($f['options']) ? collect($f['options'])->pluck('label')->filter()->values()->all() : null,
            ])->values()->all(),
            'match' => collect($this->matchOptions())->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
            'example' => (object) $this->example(),
            'notes' => $this->notes(),
        ];
    }

    /** Celwaarde omzetten volgens het veldtype. @return array{0: mixed, 1: ?string} */
    protected function parse(array $f, string $v, ImportRun $run, array $context = []): array
    {
        return match ($f['type']) {
            'bool' => Values::bool($v, $f['label']),
            'date' => Values::date($v, $f['label']),
            'datetime' => Values::date($v, $f['label'], true),
            'number' => Values::number($v, $f['label']),
            'select' => Values::option($v, $f['options'] ?? [], $f['label']),
            'relation' => $run->lookups->find($f['resource'], $v, $context['organisation_id'] ?? null),
            default => [trim($v), null],
        };
    }
}
