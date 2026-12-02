<?php

namespace App\Support;

use App\Models\Category;

/**
 * Automatisch categoriseren op steekwoorden (Instellingen → Categorieën): de (sub)categorie met de meeste treffers in
 * korte omschrijving en verzoek. Subcategorie wint van hoofdcategorie bij gelijke stand (specifieker).
 * "Alleen exact overeenkomende steekwoorden" (Meldingenbeheer → Algemeen): hele woorden i.p.v. deel van een woord.
 */
class AutoCategorize
{
    /** @return array{category_id: int, subcategory_id: int|null, keyword: string}|null */
    public static function guess(string $text, bool $exact = false): ?array
    {
        $text = mb_strtolower(strip_tags($text));
        if (trim($text) === '') {
            return null;
        }
        $best = null;
        foreach (Category::query()->whereNull('archived_at')->whereNotNull('keywords')->get(['id', 'parent_id', 'keywords']) as $c) {
            $hits = 0;
            $first = null;
            foreach (array_filter(array_map(fn ($k) => mb_strtolower(trim($k)), explode(',', (string) $c->keywords))) as $kw) {
                $found = $exact ? preg_match('/(?<![\p{L}\p{N}])'.preg_quote($kw, '/').'(?![\p{L}\p{N}])/u', $text) : str_contains($text, $kw);
                if ($found) {
                    $hits++;
                    $first ??= $kw;
                }
            }
            $score = $hits * 10 + ($c->parent_id ? 1 : 0);
            if ($hits && (! $best || $score > $best['score'])) {
                $best = ['score' => $score, 'category' => $c, 'keyword' => $first];
            }
        }
        if (! $best) {
            return null;
        }
        $c = $best['category'];

        return ['category_id' => $c->parent_id ?? $c->id, 'subcategory_id' => $c->parent_id ? $c->id : null, 'keyword' => $best['keyword']];
    }
}
