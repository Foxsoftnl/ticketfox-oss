<?php

namespace App\Support;

use App\Models\LookupValue;
use App\Models\Organisation;
use App\Models\Person;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Attentie (algemene opzoeklijst, bv. "VIP", "Let op: alleen telefonisch"): op een persoon en/of organisatie, en
 * duidelijk zichtbaar bij de aanmelder op meldingen en wijzigingen. Kleur per waarde via de opzoeklijst.
 */
class Attention
{
    public const LIST = 'attention';

    /** Keuzes voor het veld op de kaart. @return array<int|string, string> */
    public static function options(): array
    {
        return ['' => ''] + LookupValue::query()->list(self::LIST)->active()->pluck('name', 'id')->all();
    }

    /** @return list<mixed> */
    public static function rule(): array
    {
        return ['nullable', 'integer', Rule::exists('lookup_values', 'id')->where('list', self::LIST)];
    }

    /**
     * Attenties van een aanmelder: die van de persoon en die van zijn organisatie (dubbele maar één keer).
     *
     * @return list<array{name: string, color: ?string, source: string}>
     */
    public static function of(?Person $person, ?Organisation $organisation = null): array
    {
        $organisation ??= $person?->organisation;
        $out = [];
        foreach ([[$person?->attention_id, 'persoon'], [$organisation?->attention_id, 'organisatie']] as [$id, $source]) {
            if (! $id || isset($out[$id]) || ! ($v = LookupValue::query()->find($id))) {
                continue;
            }
            $out[$id] = ['name' => $v->name, 'color' => $v->meta['color'] ?? null, 'source' => $source];
        }

        return array_values($out);
    }

    /** Filter voor overzichten: "alle", "met" (een attentie) of het id van een waarde. @return array<string, string> */
    public static function filterOptions(): array
    {
        return ['alle' => __('All'), 'met' => __('With an attention flag')] + LookupValue::query()->list(self::LIST)->active()->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])->all();
    }

    public static function applyFilter(Builder $query, string $value): void
    {
        $col = $query->getModel()->qualifyColumn('attention_id');
        match (true) {
            $value === 'met' => $query->whereNotNull($col),
            ctype_digit($value) => $query->where($col, (int) $value),
            default => null,
        };
    }
}
