<?php

namespace App\Support;

use App\Models\Asset;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\KnowledgeItem;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Setting;
use App\Models\Ticket;

/**
 * @-vermeldingen en automatische koppelingen in rijke tekst (verzoek/acties).
 * Vermelding: <span data-type="mention" data-id="u:5"> (behandelaar) of data-id="p:12" (persoon).
 */
class Mentions
{
    /** @return list<int> behandelaars die in de tekst getagd zijn */
    public static function operatorIds(?string $html): array
    {
        if (! $html || ! str_contains($html, 'data-type="mention"')) {
            return [];
        }
        preg_match_all('/data-id="u:(\d+)"/', $html, $m);

        return array_values(array_unique(array_map('intval', $m[1])));
    }

    /**
     * Bekende nummers in de teksten klikbaar maken: personeels-/klantnummers en meldingnummers.
     * Ook middel-ID's van assets (pc-123456, hoofdletterongevoelig, met of zonder streepje).
     *
     * @param  iterable<string|null>  $htmls
     * @return array<string, string> letterlijke tekst => interne URL
     */
    public static function autoLinks(iterable $htmls, ?int $exceptTicketId = null): array
    {
        $text = '';
        foreach ($htmls as $h) {
            $text .= ' '.html_entity_decode(strip_tags((string) $h));
        }
        if (trim($text) === '') {
            return [];
        }

        // Kennisitems: "KI 0012", "KI-12", "ki0012"
        $links = [];
        if (preg_match_all('/'.KnowledgeItem::numberPattern().'/i', $text, $ki)) {
            $byNumber = collect($ki[0])->unique()->groupBy(fn ($raw) => KnowledgeItem::normalizeNumber($raw));
            KnowledgeItem::query()->whereIn('number', $byNumber->keys()->filter()->all())->get(['id', 'number'])
                ->each(function (KnowledgeItem $k) use (&$links, $byNumber) {
                    foreach ($byNumber[$k->number] ?? [] as $raw) {
                        $links[$raw] = '/kennis/'.$k->id;
                    }
                });
        }

        // Wijzigingen, activiteiten en problemen: alleen volgens de ingestelde nummering (bv. "W2611 003" of
        // "CHG-2026-0001"); na het wijzigen van de nummering zijn oude nummers niet meer klikbaar
        foreach (['changes' => [Change::class, '/wijzigingen/'], 'activities' => [ChangeActivity::class, '/activiteiten/'], 'problems' => [Problem::class, '/problemen/']] as $type => [$model, $url]) {
            $found = [];
            foreach (CardNumber::patterns($type) as $re) {
                if (preg_match_all($re, $text, $m)) {
                    array_push($found, ...$m[1]);
                }
            }
            $byCompact = collect($found)->unique()->groupBy(fn ($raw) => mb_strtolower(preg_replace('/\s+/', '', $raw)));
            if ($byCompact->isNotEmpty()) {
                $model::query()->whereIn(\DB::raw("lower(replace(number, ' ', ''))"), $byCompact->keys()->all())->get(['id', 'number'])
                    ->each(function ($c) use (&$links, $url, $byCompact) {
                        foreach ($byCompact[mb_strtolower(str_replace(' ', '', $c->number))] ?? [] as $raw) {
                            $links[$raw] = $url.$c->id;
                        }
                    });
            }
        }

        // Meldingen: alleen volgens het ingestelde formaat
        $ticketFormat = (string) (Setting::get('tickets.numbering', [])['format'] ?? '{YY} {MM} {DD} {###}');
        $ticketFound = [];
        foreach ([TicketNumber::pattern($ticketFormat)] as $re) {
            if (preg_match_all($re, $text, $m)) {
                array_push($ticketFound, ...$m[1]);
            }
        }
        $ticketByCompact = collect($ticketFound)->unique()->groupBy(fn ($raw) => mb_strtolower(preg_replace('/\s+/', '', $raw)));
        if ($ticketByCompact->isNotEmpty()) {
            Ticket::query()->whereIn(\DB::raw("lower(replace(number, ' ', ''))"), $ticketByCompact->keys()->all())
                ->when($exceptTicketId, fn ($q) => $q->whereKeyNot($exceptTicketId))->get(['id', 'number'])
                ->each(function (Ticket $t) use (&$links, $ticketByCompact) {
                    foreach ($ticketByCompact[mb_strtolower(str_replace(' ', '', $t->number))] ?? [] as $raw) {
                        $links[$raw] = '/meldingen/'.$t->id;
                    }
                });
        }

        // Kandidaten: woorden met minstens 4 cijfers (evt. met letters/streepje), en meldingnummers met spaties
        preg_match_all('/\b[A-Za-z]{0,6}-?\d{4,}\b/u', $text, $words);
        preg_match_all('/\b\d{2}(?: \d{2,3}){2,4}\b/', $text, $spaced);
        $candidates = array_values(array_unique(array_merge($words[0], $spaced[0], array_map(fn ($w) => str_replace(' ', '', $w), $spaced[0]))));
        if (! $candidates) {
            return $links;
        }

        $lower = array_map('mb_strtolower', $candidates);
        Person::query()->active()->whereIn(\DB::raw('lower(number)'), $lower)->get(['id', 'number'])
            ->each(function (Person $p) use (&$links, $candidates) {
                foreach ($candidates as $c) {
                    if (mb_strtolower($c) === mb_strtolower((string) $p->number)) {
                        $links[$c] = '/personen/'.$p->id;
                    }
                }
            });
        // Assets: middel-ID ongeacht hoofdletters/streepje (pc-260001 = PC-260001 = PC260001)
        $norm = fn ($v) => mb_strtolower(str_replace(['-', ' '], '', (string) $v));
        $byNorm = collect($candidates)->groupBy($norm);
        Asset::query()->whereNull('archived_at')
            ->whereIn(\DB::raw("lower(replace(replace(number, '-', ''), ' ', ''))"), $byNorm->keys()->all())
            ->get(['id', 'number'])
            ->each(function ($a) use (&$links, $byNorm, $norm) {
                foreach ($byNorm[$norm($a->number)] ?? [] as $c) {
                    $links[$c] = '/assets/'.$a->id;
                }
            });
        Ticket::query()->whereIn('number', $candidates)->when($exceptTicketId, fn ($q) => $q->whereKeyNot($exceptTicketId))->get(['id', 'number'])
            ->each(function (Ticket $t) use (&$links) {
                $links[$t->number] = '/meldingen/'.$t->id;
            });

        return $links;
    }
}
