<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasAssetLinks;
use App\Models\Concerns\HasPortalAudience;
use App\Support\SettingsSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

/** Kennisitem (KI 0001): omschrijving, inhoud (oplossing), toelichting voor behandelaars, steekwoorden. */
class KnowledgeItem extends Model
{
    use Archivable, HasAssetLinks, HasPortalAudience;

    public const STATUSES = ['concept' => 'Draft', 'in_use' => 'In use', 'review' => 'Marked for review', 'obsolete' => 'Obsolete'];

    public const SSP = ['hidden' => 'Not available in the self-service portal', 'visible' => 'Available in the self-service portal', 'period' => 'Available in the self-service portal for a set period'];

    protected $guarded = ['id', 'number', 'archived_at', 'search'];

    protected $hidden = ['search'];

    protected $casts = ['ssp_from' => 'date', 'ssp_until' => 'date', 'is_news' => 'boolean', 'news_from' => 'date', 'news_until' => 'date'];

    public function folder(): BelongsTo
    {
        return $this->belongsTo(KnowledgeFolder::class, 'folder_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(KnowledgeItemView::class);
    }

    /** Nummering uit Instellingen → Kennisbeheer (voorvoegsel, lengte, startnummer). @return array{prefix: string, length: int, start: int} */
    public static function numbering(): array
    {
        $v = SettingsSchema::values('kennis-algemeen');
        $prefix = trim((string) ($v['number_prefix'] ?? 'KI'));

        return [
            'prefix' => $prefix === '' ? '' : $prefix.(($v['number_space'] ?? true) ? ' ' : ''),
            'length' => max(1, min(10, (int) ($v['number_length'] ?? 4))),
            'start' => max(1, (int) ($v['number_start'] ?? 1)),
        ];
    }

    /** Volgend nummer, bv. "KI 0001" (atomair). */
    public static function nextNumber(): string
    {
        ['prefix' => $prefix, 'length' => $len, 'start' => $start] = self::numbering();

        return DB::transaction(function () use ($prefix, $len, $start) {
            DB::statement('LOCK TABLE knowledge_items IN SHARE ROW EXCLUSIVE MODE');
            $max = (int) DB::table('knowledge_items')
                ->whereRaw('left(number, ?) = ?', [mb_strlen($prefix), $prefix])
                ->selectRaw("max(nullif(regexp_replace(substr(number, ?), '\\D', '', 'g'), '')::bigint) as m", [mb_strlen($prefix) + 1])
                ->value('m');

            return $prefix.str_pad((string) max($max + 1, $start), $len, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Bestaande nummers met het huidige voorvoegsel aanvullen tot het ingestelde aantal cijfers ("KI 0012" → "KI 000012"),
     * bv. nadat het aantal cijfers is verhoogd. Kortere nummers worden nooit ingekort. Geeft het aantal bijgewerkte items.
     */
    public static function padNumbers(): int
    {
        ['prefix' => $prefix, 'length' => $len] = self::numbering();
        $n = 0;
        DB::table('knowledge_items')->whereRaw('left(number, ?) = ?', [mb_strlen($prefix), $prefix])->orderBy('id')->get(['id', 'number'])
            ->each(function ($row) use ($prefix, $len, &$n) {
                $digits = mb_substr($row->number, mb_strlen($prefix));
                if (ctype_digit($digits) && strlen($digits) < $len) {
                    DB::table('knowledge_items')->where('id', $row->id)->update(['number' => $prefix.str_pad($digits, $len, '0', STR_PAD_LEFT)]);
                    $n++;
                }
            });

        return $n;
    }

    /** Regex (zonder delimiters) voor nummers in tekst: "KI 0012", "KI-12", "ki0012" en het ingestelde voorvoegsel. */
    public static function numberPattern(): string
    {
        $prefixes = array_unique(array_filter(['KI', trim(self::numbering()['prefix'])]));

        return '\\b(?:'.implode('|', array_map(fn ($p) => preg_quote($p, '/'), $prefixes)).')[\\s-]?\\d{1,10}\\b';
    }

    /** "ki12", "KI 0012", "KI-0012" → "KI 0012" (voor herkennen in tekst); werkt ook met het ingestelde voorvoegsel. */
    public static function normalizeNumber(string $raw): ?string
    {
        ['prefix' => $prefix, 'length' => $len] = self::numbering();
        $bare = trim($prefix);
        foreach (array_unique(array_filter([$bare, 'KI'])) as $p) {
            if (preg_match('/^\\s*'.preg_quote($p, '/').'[\\s-]?(\\d{1,10})\\s*$/i', $raw, $m)) {
                $digits = ltrim($m[1], '0') ?: '0';

                return ($p === $bare ? $prefix : 'KI ').str_pad($digits, $p === $bare ? $len : 4, '0', STR_PAD_LEFT);
            }
        }

        return null;
    }

    /** Losse woorden → veilige tsquery-termen. @return list<string> */
    public static function terms(string $text, int $max = 40): array
    {
        $text = mb_strtolower(html_entity_decode(strip_tags($text)));
        preg_match_all('/[\p{L}\p{N}]{3,}/u', $text, $m);

        return array_slice(array_values(array_unique($m[0])), 0, $max);
    }

    /** Zoekveld: alle woorden (met voorvoegsel), of een KI-nummer. */
    public function scopeSearch(Builder $q, string $term): Builder
    {
        if ($n = self::normalizeNumber($term)) {
            return $q->where('number', $n);
        }
        // Alleen cijfers, bv. "12" of "0012": het kennisitem met dat nummer (KI 0012), en titels waarin het staat
        if (preg_match('/^\s*(\d{1,10})\s*$/', $term, $m)) {
            return $q->where(fn ($w) => $w->whereRaw("nullif(regexp_replace(number, '\\D', '', 'g'), '')::bigint = ?", [(int) $m[1]])
                ->orWhere('title', 'ilike', '%'.$m[1].'%'))->orderBy('number');
        }
        $terms = self::terms($term, 10);
        if (! $terms) {
            return $q;
        }
        $tsq = implode(' & ', array_map(fn ($t) => $t.':*', $terms));

        return $q->where(fn ($w) => $w->whereRaw("search @@ to_tsquery('dutch', ?)", [$tsq])->orWhere('title', 'ilike', '%'.trim($term).'%'))
            ->orderByRaw("ts_rank_cd(search, to_tsquery('dutch', ?)) desc", [$tsq]);
    }

    /** Suggesties bij een melding: willekeurige woorden (OF), gerangschikt op relevantie. */
    public function scopeSuggest(Builder $q, string $text): Builder
    {
        $terms = self::terms($text);
        if (! $terms) {
            return $q->whereRaw('false');
        }
        $tsq = implode(' | ', $terms);

        return $q->whereRaw("search @@ to_tsquery('dutch', ?)", [$tsq])
            ->select('*')->selectRaw("ts_rank_cd(search, to_tsquery('dutch', ?), 32) as relevance", [$tsq])
            ->orderByDesc('relevance');
    }

    /** Nieuwsberichten die nu getoond worden (binnen de periode, niet gearchiveerd). */
    public function scopeCurrentNews(Builder $q): Builder
    {
        $today = now()->toDateString();

        // Concepten en verouderde berichten nooit als actueel nieuws (ook niet in de widget voor behandelaars)
        return $q->where('is_news', true)->whereNull('archived_at')->whereNotIn('status', ['concept', 'obsolete'])
            ->where(fn ($w) => $w->whereNull('news_from')->orWhere('news_from', '<=', $today))
            ->where(fn ($w) => $w->whereNull('news_until')->orWhere('news_until', '>=', $today));
    }

    /** Alleen bruikbare items (niet gearchiveerd, niet verouderd). */
    /**
     * Zichtbaar in de selfserviceportal (altijd, of binnen de ingestelde periode). Met een persoon ook alleen wat voor
     * die persoon bedoeld is ("Beschikbaar voor": organisatie, vestiging, persoonsgroep; leeg = iedereen).
     */
    public function scopeForPortal(Builder $q, ?Person $p = null): Builder
    {
        $today = now()->toDateString();
        if ($p) {
            $q->forAudience($p);
        }

        // Concepten nooit in het portaal, ook niet als ze al op "Beschikbaar" staan
        return $q->usable()->where('status', '!=', 'concept')->where(fn ($w) => $w->where('ssp', 'visible')->orWhere(fn ($p) => $p->where('ssp', 'period')
            ->where(fn ($x) => $x->whereNull('ssp_from')->orWhere('ssp_from', '<=', $today))
            ->where(fn ($x) => $x->whereNull('ssp_until')->orWhere('ssp_until', '>=', $today))));
    }

    public function scopeUsable(Builder $q): Builder
    {
        return $q->whereNull('archived_at')->where('status', '!=', 'obsolete');
    }

    /** Bijlagen (bv. een pdf-handleiding); in het portaal te downloaden als het kennisitem daar staat. */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderBy('name');
    }
}
