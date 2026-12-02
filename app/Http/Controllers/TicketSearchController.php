<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\KnowledgeItem;
use App\Resources\OperatorResource;
use App\Resources\Registry;
use App\Resources\SupplierResource;
use App\Resources\TicketResource;
use App\Support\AdvancedSearch;
use App\Support\Modules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Melding zoeken" (zoekbalk → stand Melding zoeken): volledige tekst in meldingen, ook gereedgemelde en afgemelde.
 * Zoekt in korte omschrijving, aanmelder, extern nummer en de tekst van alle acties (verzoek, acties, notities),
 * met Nederlandse woordstammen ("printers" vindt "printer"), woorden met voorvoegsel en "zinnen tussen aanhalingstekens".
 */
class TicketSearchController extends Controller
{
    public const TICKET_DOC = "to_tsvector('dutch', coalesce(t.subject, '') || ' ' || coalesce(t.caller_name, '') || ' ' || coalesce(t.external_number, ''))";

    public const ACTION_TEXT = "regexp_replace(coalesce(a.body, ''), '<[^>]+>', ' ', 'g')";

    /** Zoekvelden van Uitgebreid zoeken: sleutel → [label (Engelse brontekst, vertaald bij tonen), SQL-kolom]. */
    public const FIELDS = [
        'nummer' => ['Ticket number', "replace(t.number, ' ', '')"],
        'omschrijving' => ['Brief description', 't.subject'],
        'organisatie' => ['Organisation', 'o.name'],
        'soort' => ['Ticket type', 'tt.name'],
        'categorie' => ['Category', 'c.name'],
        'subcategorie' => ['Subcategory', 'sc.name'],
        'aanmelder' => ['Requester name', "coalesce(nullif(concat_ws(' ', p.first_name, p.name_prefix, p.last_name), ''), t.caller_name)"],
        'aanmeldernummer' => ['Requester employee number', 'p.number'],
        'behandelaar' => ['Operator', 'op.name'],
        'behandelaarsgroep' => ['Operator group', 'g.name'],
        'status' => ['Status', 'st.name'],
        'extern' => ['External number', 't.external_number'],
        'object' => ['Object ID', 'ast.number'],
    ];

    /**
     * Zoekopdracht: tekst (meldingnummer, omschrijving/aanmelder/extern nummer, acties) en/of zoekvelden, met
     * status, lijn en registratiedatum. Geeft tickets t met h.rank (overeenkomst) terug, of null als er niets te zoeken is.
     */
    protected function search(Request $request): ?Builder
    {
        $user = $request->user();
        $lines = array_values(array_filter([$user->permits('tickets.first_line') ? 1 : null, $user->permits('tickets.second_line') ? 2 : null]));
        $text = trim((string) $request->query('q', ''));
        // Fuzzy zoeken (standaard): woordstammen en voorvoegsels; uit: de tekst letterlijk
        $fuzzy = $request->query('fuzzy', '1') !== '0';
        $tsq = $fuzzy ? self::tsquery($text) : null;
        $digits = preg_replace('/[\s\-]+/', '', $text);
        $byNumber = (bool) preg_match('/^\d{3,}$/', $digits);
        $fields = collect((array) $request->query('velden', []))
            ->filter(fn ($f, $k) => isset(self::FIELDS[$k]) && is_array($f) && trim((string) ($f['waarde'] ?? '')) !== '');
        if (! $lines || ($text === '' && $fields->isEmpty() && ! $request->filled('datum'))) {
            return null;
        }

        // Treffers met overeenkomst: meldingnummer (exact = 100), de melding zelf, of de beste actie
        $parts = [];
        if ($byNumber) {
            $parts[] = DB::table('tickets as t')->whereRaw("replace(t.number, ' ', '') like ?", [$digits.'%'])
                ->selectRaw("t.id, case when replace(t.number, ' ', '') = ? then 100 else 50 end as rank, null::bigint as action_id", [$digits]);
        }
        if ($tsq !== null) {
            $parts[] = DB::table('tickets as t')->whereRaw(self::TICKET_DOC." @@ to_tsquery('dutch', ?)", [$tsq])
                ->selectRaw('t.id, ts_rank('.self::TICKET_DOC.", to_tsquery('dutch', ?)) * 2 as rank, null::bigint as action_id", [$tsq]);
            $parts[] = DB::table('ticket_actions as a')->whereRaw("to_tsvector('dutch', ".self::ACTION_TEXT.") @@ to_tsquery('dutch', ?)", [$tsq])
                ->selectRaw("a.ticket_id as id, ts_rank(to_tsvector('dutch', ".self::ACTION_TEXT."), to_tsquery('dutch', ?)) as rank, a.id as action_id", [$tsq]);
            // Aanmelder uit Personen (voor- en achternaam, nummer); namen zonder woordstammen
            $parts[] = DB::table('tickets as t')->join('persons as cp', 'cp.id', '=', 't.caller_id')
                ->whereRaw("to_tsvector('simple', concat_ws(' ', cp.first_name, cp.name_prefix, cp.last_name, cp.number)) @@ to_tsquery('simple', ?)", [$tsq])
                ->selectRaw('t.id, 1.5 as rank, null::bigint as action_id');
        } elseif ($text !== '' && ! $byNumber) {
            $like = '%'.self::escapeLike($text).'%';
            $parts[] = DB::table('tickets as t')->leftJoin('persons as cp', 'cp.id', '=', 't.caller_id')
                ->where(fn ($w) => $w->where('t.subject', 'ilike', $like)->orWhere('t.caller_name', 'ilike', $like)->orWhere('t.external_number', 'ilike', $like)
                    ->orWhereRaw("concat_ws(' ', cp.first_name, cp.name_prefix, cp.last_name) ilike ?", [$like]))
                ->selectRaw('t.id, 1 as rank, null::bigint as action_id');
            $parts[] = DB::table('ticket_actions as a')->whereRaw(self::ACTION_TEXT.' ilike ?', [$like])
                ->selectRaw('a.ticket_id as id, 0.5 as rank, a.id as action_id');
        }
        if ($text === '') {
            // Alleen zoekvelden/datum: alle meldingen, de velden filteren hieronder
            $parts[] = DB::table('tickets as t')->selectRaw('t.id, 0 as rank, null::bigint as action_id');
        }
        if (! $parts) {
            return null;
        }
        $union = array_shift($parts);
        foreach ($parts as $part) {
            $union->unionAll($part);
        }
        $hits = DB::query()->fromSub($union, 'h')
            ->selectRaw('h.id, max(h.rank) as rank, (array_agg(h.action_id order by h.rank desc) filter (where h.action_id is not null))[1] as action_id, count(h.action_id) as action_hits')
            ->groupBy('h.id');

        $status = $request->query('status', 'alle');
        $q = DB::table('tickets as t')->joinSub($hits, 'h', 'h.id', '=', 't.id')
            ->leftJoin('operator_groups as g', 'g.id', '=', 't.operator_group_id')
            ->leftJoin('lookup_values as st', 'st.id', '=', 't.status_id')
            ->leftJoin('lookup_values as tt', 'tt.id', '=', 't.ticket_type_id')
            ->leftJoin('users as op', 'op.id', '=', 't.operator_id')
            ->leftJoin('persons as p', 'p.id', '=', 't.caller_id')
            ->leftJoin('organisations as o', 'o.id', '=', 't.caller_organisation_id')
            ->leftJoin('categories as c', 'c.id', '=', 't.category_id')
            ->leftJoin('categories as sc', 'sc.id', '=', 't.subcategory_id')
            ->leftJoin('assets as ast', 'ast.id', '=', 't.asset_id')
            ->whereIn('t.line', $lines)
            ->when($status === 'open', fn ($w) => $w->whereNull('t.completed_at')->whereNull('t.closed_at')->whereNull('t.archived_at'))
            // Gereed = gereedgemeld of afgemeld (nog niet gearchiveerd); Gearchiveerd apart
            ->when($status === 'gereed', fn ($w) => $w->whereNull('t.archived_at')->where(fn ($x) => $x->whereNotNull('t.completed_at')->orWhereNotNull('t.closed_at')))
            ->when($status === 'gearchiveerd', fn ($w) => $w->whereNotNull('t.archived_at'))
            ->when(in_array($request->integer('lijn'), [1, 2], true), fn ($w) => $w->where('t.line', $request->integer('lijn')))
            ->when($request->integer('groep'), fn ($w, $g) => $w->where('t.operator_group_id', $g));

        // Zoekvelden: bevat (standaard), begint met, is gelijk aan
        foreach ($fields as $key => $f) {
            $value = trim((string) $f['waarde']);
            $col = self::FIELDS[$key][1];
            if ($key === 'nummer') {
                $value = preg_replace('/[\s\-]+/', '', $value);
            }
            match ($f['op'] ?? 'bevat') {
                'gelijk' => $q->whereRaw("lower({$col}) = lower(?)", [$value]),
                'begint' => $q->whereRaw("{$col} ilike ?", [self::escapeLike($value).'%']),
                default => $q->whereRaw("{$col} ilike ?", ['%'.self::escapeLike($value).'%']),
            };
        }

        // Filter registratiedatum: periode, jaar, kwartaal, maand of week
        if ($range = self::dateRange($request)) {
            $q->whereBetween('t.created_at', $range);
        }

        return $q;
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable}|null */
    public static function dateRange(Request $request): ?array
    {
        $y = $request->integer('jaar') ?: now()->year;
        try {
            return match ($request->query('datum')) {
                'periode' => [CarbonImmutable::parse((string) $request->query('van'))->startOfDay(), CarbonImmutable::parse((string) $request->query('tot'))->endOfDay()],
                'jaar' => [CarbonImmutable::create($y)->startOfYear(), CarbonImmutable::create($y)->endOfYear()],
                'kwartaal' => [($d = CarbonImmutable::create($y, max(1, min(4, $request->integer('kwartaal', 1))) * 3 - 2))->startOfQuarter(), $d->endOfQuarter()],
                'maand' => [($d = CarbonImmutable::create($y, max(1, min(12, $request->integer('maand', 1)))))->startOfMonth(), $d->endOfMonth()],
                'week' => [($d = CarbonImmutable::now()->setISODate($y, max(1, min(53, $request->integer('week', 1)))))->startOfWeek(), $d->endOfWeek()],
                default => null,
            };
        } catch (\Throwable) {
            return null;
        }
    }

    protected static function escapeLike(string $v): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $v);
    }

    /** Snelzoeken (zoekbalk → Melding zoeken): de beste 50 met fragment. */
    public function __invoke(Request $request): JsonResponse
    {
        $q = $this->search($request);
        if (! $q) {
            return response()->json(['total' => 0, 'items' => []]);
        }
        $total = (clone $q)->count();
        $tsq = self::tsquery((string) $request->query('q', '')) ?? 'zzzzzzzz';
        $rows = $q->leftJoin('ticket_actions as a', 'a.id', '=', 'h.action_id')
            ->selectRaw("t.id, t.number, t.subject, t.line, coalesce(nullif(concat_ws(' ', p.first_name, p.name_prefix, p.last_name), ''), t.caller_name) as caller_name, t.created_at, t.completed_at, t.closed_at, t.archived_at, g.name as operator_group, h.action_hits")
            ->selectRaw("ts_headline('dutch', ".self::ACTION_TEXT.", to_tsquery('dutch', ?), 'StartSel=[[, StopSel=]], MaxWords=28, MinWords=12, MaxFragments=1') as snippet", [$tsq])
            ->selectRaw("ts_headline('dutch', coalesce(t.subject, ''), to_tsquery('dutch', ?), 'StartSel=[[, StopSel=]], HighlightAll=true') as subject_hl", [$tsq])
            ->orderByDesc('h.rank')->orderByDesc('t.created_at')->limit(50)->get();

        return response()->json([
            'total' => $total,
            'items' => $rows->map(fn ($r) => [
                'id' => $r->id,
                'url' => '/meldingen/'.$r->id,
                'number' => $r->number,
                'subject' => self::mark($r->subject_hl ?: (string) $r->subject),
                'snippet' => $r->snippet && str_contains($r->snippet, '[[') ? self::mark(trim(preg_replace('/\s+/', ' ', $r->snippet))) : null,
                'action_hits' => (int) $r->action_hits,
                'line' => (int) $r->line,
                'caller' => $r->caller_name,
                'group' => $r->operator_group,
                'date' => substr((string) $r->created_at, 8, 2).'-'.substr((string) $r->created_at, 5, 2).'-'.substr((string) $r->created_at, 0, 4),
                'state' => $r->archived_at ? __('Archived') : ($r->closed_at ? __('Closed') : ($r->completed_at ? __('Resolved') : __('Open (status)'))),
            ])->all(),
        ]);
    }

    /** Uitgebreid zoeken: zoekvelden met bevat/begint met/is gelijk aan en filter registratiedatum. */
    public function advanced(Request $request): Response
    {
        $user = $request->user();
        $m = fn (string $module) => Modules::enabled($module);
        // Waar je in kunt zoeken: alleen kaartsoorten met leesrecht (en aanstaande module)
        $kinds = collect([
            ['key' => 'meldingen', 'label' => __('Tickets'), 'icon' => 'ticket1', 'url' => null, 'ok' => $user->permits('tickets.first_line', 'read') || $user->permits('tickets.second_line', 'read')],
            ['key' => 'wijzigingen', 'label' => __('Changes'), 'icon' => 'change', 'url' => '/wijzigingen', 'ok' => $m('changes') && $user->permits('changes.changes', 'read')],
            ['key' => 'problemen', 'label' => __('Problems'), 'icon' => 'problem', 'url' => '/problemen', 'ok' => $m('problems') && $user->permits('problems.problems', 'read')],
            ['key' => 'assets', 'label' => __('Assets'), 'icon' => 'asset', 'url' => '/assets', 'ok' => $m('assets') && $user->permitsAnyAsset('read')],
            ['key' => 'kennis', 'label' => __('Knowledge articles'), 'icon' => 'knowledge', 'url' => '/kennis', 'ok' => $m('knowledge') && $user->permits('knowledge.items', 'read')],
            ['key' => 'personen', 'label' => __('Persons'), 'icon' => 'users', 'url' => '/personen', 'ok' => $user->permits('relations.persons', 'read')],
            ['key' => 'organisaties', 'label' => __('Organisations'), 'icon' => 'organisation', 'url' => '/organisaties', 'ok' => $user->permits('relations.organisations', 'read')],
            ['key' => 'vestigingen', 'label' => __('Sites'), 'icon' => 'location', 'url' => '/vestigingen', 'ok' => $user->permits('relations.locations', 'read')],
            ['key' => 'behandelaars', 'label' => __('Operators'), 'icon' => 'operator', 'url' => '/behandelaars', 'ok' => OperatorResource::allows($user, 'read')],
            ['key' => 'leveranciers', 'label' => __('Suppliers'), 'icon' => 'supplier', 'url' => '/leveranciers', 'ok' => SupplierResource::allows($user, 'read')],
        ])->filter(fn ($k) => $k['ok'])->map(fn ($k) => Arr::except($k, 'ok'))->values();

        return Inertia::render('tickets/zoeken', [
            'q' => (string) $request->query('q', ''),
            'kind' => $kinds->contains('key', $request->query('soort')) ? (string) $request->query('soort') : ($kinds->first()['key'] ?? 'meldingen'),
            'kinds' => $kinds,
            'fields' => collect(self::FIELDS)->map(fn ($f, $k) => ['key' => $k, 'label' => __($f[0])])->values(),
            // Zoekvelden van de andere kaartsoorten
            'kindFields' => $kinds->pluck('key')->reject(fn ($k) => $k === 'meldingen')->mapWithKeys(fn ($k) => [$k => AdvancedSearch::fieldsFor($k)]),
        ]);
    }

    /**
     * Uitgebreid zoeken voor de andere kaartsoorten: zoekvelden, registratiedatum, gearchiveerd. De treffers openen in
     * het gewone overzicht van die soort (zelfde kolommen, sorteren en voorbeeld). Assets en kennisitems via hun eigen
     * overzicht (de treffers staan kort in de sessie).
     */
    public function advancedResults(Request $request, string $kind): Response|RedirectResponse
    {
        $user = $request->user();
        $text = trim((string) $request->query('q', ''));
        if ($kind === 'assets') {
            abort_unless(Modules::enabled('assets') && $user->permitsAnyAsset('read'), 403);
            $types = $user->assetTypesFor('read');
            $allowed = Asset::query()->when($types !== null, fn ($w) => $w->whereIn('asset_type_id', $types ?: [0]))
                ->when($text !== '', fn ($w) => $w->matching($text))->limit(5000)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $request->session()->put('search.assets', AdvancedSearch::ids('assets', $request, $allowed));

            return redirect('/assets?zoekresultaten=1&archief=alle');
        }
        if ($kind === 'kennis') {
            abort_unless(Modules::enabled('knowledge') && $user->permits('knowledge.items', 'read'), 403);
            $restrict = $text !== '' ? KnowledgeItem::query()->search($text)->limit(5000)->pluck('id')->map(fn ($id) => (int) $id)->all() : null;
            $request->session()->put('search.kennis', AdvancedSearch::ids('kennis', $request, $restrict));

            return redirect('/kennis?zoekresultaten=1&gearchiveerd='.($request->boolean('archief') ? '1' : '0'));
        }
        $class = Registry::all()[$kind] ?? abort(404);
        abort_unless($class::allows($user, 'read'), 403);
        $r = new $class;
        $restrict = null;
        if ($text !== '') {
            $base = $r->query();
            $r->search($base, $text);
            $restrict = $base->limit(5000)->pluck($base->getModel()->getQualifiedKeyName())->map(fn ($id) => (int) $id)->all();
        }
        $ids = AdvancedSearch::ids($kind, $request, $restrict);

        return app(ResourceController::class)->listOf($request, $r, $r->query()->whereKey($ids ?: [0]), $ids, [
            'title' => __('Search results'),
            'base' => $request->url(),
            'search' => ['q' => $text, 'advanced' => '/zoeken/uitgebreid?'.http_build_query(['soort' => $kind, 'q' => $text])],
        ]);
    }

    /**
     * Zoekresultaten: het gewone meldingenoverzicht (kolommen, sorteren, voorbeeld) met de gevonden meldingen,
     * standaard op overeenkomst. Tot 1000 treffers.
     */
    public function results(Request $request): Response
    {
        $r = new TicketResource;
        abort_unless($r::allows($request->user(), 'read'), 403);
        $q = $this->search($request);
        $ids = $q ? $q->orderByDesc('h.rank')->orderByDesc('t.created_at')->limit(1000)->pluck('t.id')->map(fn ($id) => (int) $id)->all() : [];

        return app(ResourceController::class)->listOf($request, $r, $r->query()->whereKey($ids ?: [0]), $ids, [
            'title' => __('Search results'),
            'base' => '/meldingen/zoekresultaten',
            'search' => ['q' => (string) $request->query('q', ''), 'advanced' => '/meldingen/zoeken?'.http_build_query(['q' => (string) $request->query('q', '')])],
        ]);
    }

    /**
     * Zoektekst → tsquery: alle woorden moeten voorkomen (met voorvoegsel), "woorden tussen aanhalingstekens" als zin.
     * Alleen letters/cijfers gaan door, zodat de gebruiker de query niet kan breken.
     */
    public static function tsquery(string $text): ?string
    {
        $parts = [];
        preg_match_all('/"([^"]+)"|(\S+)/u', mb_strtolower($text), $m, PREG_SET_ORDER);
        foreach ($m as $match) {
            preg_match_all('/[\p{L}\p{N}]+/u', $match[1] !== '' ? $match[1] : ($match[2] ?? ''), $w);
            $words = array_values(array_filter($w[0], fn ($x) => mb_strlen($x) >= 2));
            if (! $words) {
                continue;
            }
            $parts[] = $match[1] !== '' && count($words) > 1 ? '('.implode(' <-> ', $words).')' : implode(' & ', array_map(fn ($x) => $x.':*', $words));
        }

        return $parts ? implode(' & ', array_slice($parts, 0, 12)) : null;
    }

    /** [[…]] uit ts_headline → <mark>, de rest veilig ge-escaped. */
    protected static function mark(string $text): string
    {
        return str_replace(['[[', ']]'], ['<mark>', '</mark>'], e(html_entity_decode($text)));
    }
}
