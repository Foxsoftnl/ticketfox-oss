<?php

namespace App\Support;

use App\Models\Category;
use App\Models\LookupValue;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Inrichting exporteren en importeren (bv. om de standaardinrichting van Foxsoft met een klant te delen):
 * categorieën met subcategorieën, opzoeklijsten en de prioriteitenmatrix. Verwijzingen gaan op naam (ids verschillen
 * per omgeving). Importeren voegt toe en werkt bij op naam; er wordt nooit iets verwijderd.
 */
class SettingsTransfer
{
    public const FORMAT = 'ticketfox-inrichting';

    /** Onderdelen die je kunt kiezen: sleutel → label (met aantal in deze omgeving). @return list<array{key: string, label: string, count: int}> */
    public static function parts(): array
    {
        $parts = [['key' => 'categories', 'label' => __('Categories and subcategories'), 'count' => Category::query()->whereNull('archived_at')->count()]];
        foreach (LookupValue::LISTS as $list => $def) {
            $parts[] = ['key' => 'lookups.'.$list, 'label' => __('Lookup list: :name', ['name' => __($def['label'])]), 'count' => LookupValue::query()->list($list)->count()];
        }
        $parts[] = ['key' => 'matrix', 'label' => __('Priority matrix'), 'count' => collect((array) Setting::get('tickets.priority_matrix', []))->flatten()->count()];

        return $parts;
    }

    /** @param  list<string>  $parts */
    public static function export(array $parts): array
    {
        $out = ['format' => self::FORMAT, 'version' => 1, 'exported_at' => now()->toIso8601String(), 'source' => CompanyName::get()];
        if (in_array('categories', $parts, true)) {
            $row = fn (Category $c) => ['name' => $c->name, 'description' => $c->description, 'keywords' => $c->keywords, 'archived' => (bool) $c->archived_at];
            $out['categories'] = Category::query()->whereNull('parent_id')->orderBy('position')->orderBy('name')->with('children')->get()
                ->map(fn (Category $c) => $row($c) + ['children' => $c->children->map($row)->values()->all()])->values()->all();
        }
        $names = fn (string $list) => LookupValue::query()->list($list)->pluck('name', 'id');
        foreach (LookupValue::LISTS as $list => $def) {
            if (! in_array('lookups.'.$list, $parts, true)) {
                continue;
            }
            $refs = collect($def['meta'] ?? [])->filter(fn ($m) => ($m['type'] ?? null) === 'lookup')->mapWithKeys(fn ($m) => [$m['key'] => $names($m['list'])]);
            $out['lookups'][$list] = LookupValue::query()->list($list)->get()->map(function (LookupValue $v) use ($refs) {
                $meta = (array) ($v->meta ?? []);
                // Verwijzing naar een andere opzoeklijst (bv. doorlooptijd van een prioriteit) op naam
                foreach ($refs as $key => $map) {
                    if (isset($meta[$key])) {
                        $meta[$key] = $map[$meta[$key]] ?? null;
                    }
                }

                return ['name' => $v->name, 'archived' => $v->isArchived(), 'meta' => $meta];
            })->values()->all();
        }
        if (in_array('matrix', $parts, true)) {
            [$u, $i, $p] = [$names('urgencies'), $names('impacts'), $names('priorities')];
            $out['matrix'] = collect((array) Setting::get('tickets.priority_matrix', []))->flatMap(fn ($row, $urgency) => collect((array) $row)
                ->map(fn ($priority, $impact) => ['urgency' => $u[$urgency] ?? null, 'impact' => $i[$impact] ?? null, 'priority' => $p[$priority] ?? null]))
                ->filter(fn ($r) => $r['urgency'] && $r['impact'] && $r['priority'])->values()->all();
        }

        return $out;
    }

    /**
     * @param  list<string>  $parts  welke onderdelen uit het bestand
     * @return array<string, int> per onderdeel het aantal nieuw + bijgewerkt
     */
    public static function import(array $data, array $parts): array
    {
        if (($data['format'] ?? null) !== self::FORMAT) {
            throw ValidationException::withMessages(['file' => __('This is not a TicketFox configuration export file.')]);
        }
        $result = [];
        DB::transaction(function () use ($data, $parts, &$result) {
            // Eerst lijsten waar andere naar verwijzen (doorlooptijden vóór prioriteiten)
            $lists = collect(array_keys($data['lookups'] ?? []))->filter(fn ($l) => isset(LookupValue::LISTS[$l]) && in_array('lookups.'.$l, $parts, true))
                ->sortBy(fn ($l) => collect(LookupValue::LISTS[$l]['meta'] ?? [])->contains(fn ($m) => ($m['type'] ?? null) === 'lookup') ? 1 : 0);
            foreach ($lists as $list) {
                $result['lookups.'.$list] = self::importList($list, (array) $data['lookups'][$list]);
            }
            if (in_array('categories', $parts, true) && is_array($data['categories'] ?? null)) {
                $result['categories'] = self::importCategories($data['categories']);
            }
            if (in_array('matrix', $parts, true) && is_array($data['matrix'] ?? null)) {
                $id = fn (string $list, ?string $name) => $name === null ? null : LookupValue::query()->list($list)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->value('id');
                $matrix = (array) Setting::get('tickets.priority_matrix', []);
                $n = 0;
                foreach ($data['matrix'] as $r) {
                    [$u, $i, $p] = [$id('urgencies', $r['urgency'] ?? null), $id('impacts', $r['impact'] ?? null), $id('priorities', $r['priority'] ?? null)];
                    if ($u && $i && $p) {
                        $matrix[$u][$i] = $p;
                        $n++;
                    }
                }
                Setting::put('tickets.priority_matrix', $matrix);
                $result['matrix'] = $n;
            }
        });

        return $result;
    }

    protected static function importList(string $list, array $rows): int
    {
        $refs = collect(LookupValue::LISTS[$list]['meta'] ?? [])->filter(fn ($m) => ($m['type'] ?? null) === 'lookup');
        $allowed = collect(LookupValue::LISTS[$list]['meta'] ?? [])->pluck('key')->all();
        $pos = (int) LookupValue::query()->list($list)->max('position');
        $n = 0;
        foreach ($rows as $r) {
            $name = Str::limit(trim((string) ($r['name'] ?? '')), 100, '');
            if ($name === '') {
                continue;
            }
            $meta = collect((array) ($r['meta'] ?? []))->only($allowed)->all();
            foreach ($refs as $m) {
                if (isset($meta[$m['key']])) {
                    $meta[$m['key']] = LookupValue::query()->list($m['list'])->whereRaw('lower(name) = ?', [mb_strtolower((string) $meta[$m['key']])])->value('id');
                }
            }
            $v = LookupValue::query()->list($list)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
                ?? new LookupValue(['list' => $list, 'position' => ++$pos]);
            $v->fill(['name' => $name, 'meta' => array_filter($meta, fn ($x) => $x !== null) ?: null]);
            if (! $v->exists) {
                $v->archived_at = ! empty($r['archived']) ? now() : null;
            }
            $v->save();
            $n++;
        }

        return $n;
    }

    protected static function importCategories(array $rows): int
    {
        $n = 0;
        $store = function (array $r, ?int $parent, int &$pos) use (&$n): ?Category {
            $name = Str::limit(trim((string) ($r['name'] ?? '')), 100, '');
            if ($name === '') {
                return null;
            }
            $c = Category::query()->where('parent_id', $parent)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
                ?? new Category(['parent_id' => $parent, 'position' => ++$pos]);
            $c->fill(['name' => $name, 'description' => Str::limit((string) ($r['description'] ?? ''), 500, '') ?: null,
                'keywords' => Str::limit((string) ($r['keywords'] ?? ''), 2000, '') ?: null]);
            if (! $c->exists) {
                $c->archived_at = ! empty($r['archived']) ? now() : null;
            }
            $c->save();
            $n++;

            return $c;
        };
        $pos = (int) Category::query()->whereNull('parent_id')->max('position');
        foreach ($rows as $r) {
            $parent = $store((array) $r, null, $pos);
            if ($parent) {
                $sub = (int) Category::query()->where('parent_id', $parent->id)->max('position');
                foreach ((array) ($r['children'] ?? []) as $child) {
                    $store((array) $child, $parent->id, $sub);
                }
            }
        }

        return $n;
    }
}
