<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** Middelsoort met sjabloon (blokken + velden), nummering en samenvatting. */
class AssetType extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['summary_fields' => 'array', 'layout' => 'array', 'auto_number' => 'boolean', 'portal_hidden' => 'boolean'];

    /** Widgets op de assetkaart (naast blokken met velden). Algemeen kan niet weg. */
    public const WIDGETS = ['general' => 'General', 'notes' => 'Card notes', 'assignments' => 'Assignments', 'relations' => 'Relations', 'history' => 'History'];

    public const LAYOUT_COLUMNS = ['single', 'wide-narrow', 'equal', 'narrow-wide'];

    /**
     * Layout = lijst items {kind, column, title, fields}. Oude layouts (alleen veldblokken) krijgen de
     * standaardindeling: Algemeen + blokken + Aantekeningen links, Toewijzingen/Relaties/Geschiedenis rechts.
     *
     * @return list<array{kind: string, column: string, title: string, fields: array}>
     */
    public static function normalizeLayout(array $layout): array
    {
        $legacy = collect($layout)->every(fn ($b) => ! isset($b['kind']));
        $items = collect($layout)->map(fn ($b) => [
            'kind' => $b['kind'] ?? 'fields',
            'column' => ($b['column'] ?? 'left') === 'right' ? 'right' : 'left',
            'title' => (string) ($b['title'] ?? (isset(self::WIDGETS[$b['kind'] ?? '']) ? __(self::WIDGETS[$b['kind']]) : __('Field block'))),
            'fields' => ($b['kind'] ?? 'fields') === 'fields' ? array_values($b['fields'] ?? []) : [],
            // Dataset-blok: verwijst naar een (herbruikbare) dataset
            ...(($b['kind'] ?? '') === 'dataset' ? ['dataset_id' => (int) ($b['dataset_id'] ?? 0)] : []),
        ]);
        if ($legacy) {
            $items = collect([['kind' => 'general', 'column' => 'left', 'title' => __('General'), 'fields' => []]])
                ->concat($items)
                ->push(['kind' => 'notes', 'column' => 'left', 'title' => __('Card notes'), 'fields' => []])
                ->concat(collect(['assignments', 'relations', 'history'])->map(fn ($k) => ['kind' => $k, 'column' => 'right', 'title' => __(self::WIDGETS[$k]), 'fields' => []]));
        }

        // Algemeen staat altijd linksboven (niet verplaatsbaar)
        $general = $items->firstWhere('kind', 'general') ?? ['kind' => 'general', 'title' => __('General'), 'fields' => []];
        $items = $items->reject(fn ($b) => $b['kind'] === 'general')->prepend([...$general, 'column' => 'left']);

        return $items->values()->all();
    }

    /** @return list<array{kind: string, column: string, title: string, fields: array}> */
    public function cardLayout(): array
    {
        return self::normalizeLayout($this->layout ?? []);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /** Prefix met tokens invullen: {YYYY}, {YY}, {MM} (zodat je niet elk jaar handmatig hoeft aan te passen). */
    public function prefix(?\DateTimeInterface $at = null): string
    {
        $at ??= now();

        return strtr($this->number_prefix, ['{YYYY}' => $at->format('Y'), '{YY}' => $at->format('y'), '{MM}' => $at->format('m')]);
    }

    public function example(): string
    {
        return $this->prefix().str_pad((string) $this->number_next, $this->number_length, '0', STR_PAD_LEFT);
    }

    /** Volgende middel-ID reserveren (atomair). */
    public function nextNumber(): string
    {
        return DB::transaction(function () {
            $type = self::query()->lockForUpdate()->find($this->id);
            do {
                $number = $type->prefix().str_pad((string) $type->number_next, $type->number_length, '0', STR_PAD_LEFT);
                $type->number_next++;
            } while (Asset::where('number', $number)->exists());
            $type->save();

            return $number;
        });
    }

    /** Alle veld-keys uit het sjabloon. @return list<string> */
    /** Samenvatting als tekst met {veld}-codes; zonder eigen tekst: de gekozen velden met spaties ertussen. */
    public function summaryTemplate(): string
    {
        return $this->summary_template ?: collect($this->summary_fields ?? [])->map(fn ($k) => '{'.$k.'}')->implode(' ');
    }

    /** @return list<string> velden die in een samenvattingstekst voorkomen */
    public static function templateKeys(string $template): array
    {
        preg_match_all('/\{([a-z0-9_]+)\}/', $template, $m);

        return array_values(array_unique($m[1]));
    }

    /**
     * Samenvatting invullen. De tekst vóór een veld hoort bij dat veld: is het veld leeg, dan valt die tekst ook weg
     * ("SN: {serienummer} - {model}" zonder serienummer → "Latitude", niet "SN:  - Latitude").
     *
     * @param  callable(string): ?string  $value
     */
    public static function renderSummary(string $template, callable $value): ?string
    {
        $parts = preg_split('/(\{[a-z0-9_]+\})/', $template, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = '';
        $pending = '';
        $any = false;
        foreach ($parts as $part) {
            if (preg_match('/^\{([a-z0-9_]+)\}$/', $part, $m)) {
                $v = trim((string) $value($m[1]));
                if ($v !== '') {
                    $out .= ($any ? $pending : ltrim($pending)).$v;
                    $any = true;
                }
                $pending = '';
            } else {
                $pending .= $part;
            }
        }
        if (! $any) {
            return null;
        }
        $out .= rtrim($pending);
        // Losse scheidingstekens aan het begin/eind en dubbele spaties weg
        $out = preg_replace('/\s{2,}/', ' ', $out);

        return trim($out, " \t-–:|,·/") ?: null;
    }

    /** @return list<int> datasets op de kaart van deze middelsoort */
    public function datasetIds(): array
    {
        return collect($this->layout ?? [])->where('kind', 'dataset')->pluck('dataset_id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
    }

    public function fieldKeys(): array
    {
        return collect($this->layout ?? [])->flatMap(fn ($b) => collect($b['fields'] ?? [])->pluck('key'))->values()->all();
    }
}
