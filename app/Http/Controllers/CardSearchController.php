<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\Problem;
use App\Support\Modules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * "Wijziging zoeken" en "Probleem zoeken" in de zoekbalk (zoals Melding zoeken): nummer (exact bovenaan), en de volledige
 * tekst van onderwerp, aanvraag/omschrijving (bij problemen ook oorzaak, workaround en oplossing) en de acties,
 * met Nederlandse woordstammen. Ook gesloten/afgemelde kaarten.
 */
class CardSearchController extends Controller
{
    protected const KINDS = [
        'wijzigingen' => ['table' => 'changes', 'model' => Change::class, 'module' => 'changes', 'permission' => 'changes.changes',
            'text' => "coalesce(c.subject, '') || ' ' || coalesce(c.request, '')"],
        'problemen' => ['table' => 'problems', 'model' => Problem::class, 'module' => 'problems', 'permission' => 'problems.problems',
            'text' => "coalesce(c.subject, '') || ' ' || coalesce(c.description, '') || ' ' || coalesce(c.cause, '') || ' ' || coalesce(c.workaround, '') || ' ' || coalesce(c.solution, '')"],
    ];

    public function __invoke(Request $request, string $kind): JsonResponse
    {
        $cfg = self::KINDS[$kind] ?? abort(404);
        abort_unless(Modules::enabled($cfg['module']) && $request->user()->permits($cfg['permission'], 'read'), 403);
        $text = trim((string) $request->query('q', ''));
        $tsq = TicketSearchController::tsquery($text);
        $digits = preg_replace('/[\s\-]+/', '', $text);
        $byNumber = (bool) preg_match('/^[A-Za-z]{0,3}\d{2,}$/', $digits);
        if ($tsq === null && ! $byNumber) {
            return response()->json(['total' => 0, 'items' => []]);
        }
        $table = $cfg['table'];
        $morph = (new $cfg['model'])->getMorphClass();
        $doc = "to_tsvector('dutch', {$cfg['text']})";
        $actionText = "regexp_replace(coalesce(a.body, ''), '<[^>]+>', ' ', 'g')";

        $parts = [];
        // Wijzigingen: activiteitnummer (A2611 057) → de activiteit én de wijziging waar hij bij hoort
        $activity = $kind === 'wijzigingen' && $byNumber
            ? ChangeActivity::query()->whereRaw("upper(replace(number, ' ', '')) = ?", [mb_strtoupper($digits)])->first() : null;
        if ($activity) {
            $parts[] = DB::table("{$table} as c")->where('c.id', $activity->change_id)->selectRaw('c.id, 99 as rank, null::bigint as action_id');
        }
        if ($byNumber) {
            $parts[] = DB::table("{$table} as c")->whereRaw("lower(replace(c.number, ' ', '')) like ?", [mb_strtolower($digits).'%'])
                ->selectRaw("c.id, case when lower(replace(c.number, ' ', '')) = ? then 100 else 50 end as rank, null::bigint as action_id", [mb_strtolower($digits)]);
        }
        if ($tsq !== null) {
            $parts[] = DB::table("{$table} as c")->whereRaw("{$doc} @@ to_tsquery('dutch', ?)", [$tsq])
                ->selectRaw("c.id, ts_rank({$doc}, to_tsquery('dutch', ?)) * 2 as rank, null::bigint as action_id", [$tsq]);
            $parts[] = DB::table('card_actions as a')->where('a.subject_type', $morph)
                ->whereRaw("to_tsvector('dutch', {$actionText}) @@ to_tsquery('dutch', ?)", [$tsq])
                ->selectRaw("a.subject_id as id, ts_rank(to_tsvector('dutch', {$actionText}), to_tsquery('dutch', ?)) as rank, a.id as action_id", [$tsq]);
        }
        $union = array_shift($parts);
        foreach ($parts as $p) {
            $union->unionAll($p);
        }
        $hits = DB::query()->fromSub($union, 'h')
            ->selectRaw('h.id, max(h.rank) as rank, (array_agg(h.action_id order by h.rank desc) filter (where h.action_id is not null))[1] as action_id')
            ->groupBy('h.id');
        // Alle / Open / Gereed (gesloten, afgemeld, gereed) / Gearchiveerd
        $status = (string) $request->query('status', 'alle');
        $done = fn ($w) => $kind === 'wijzigingen' ? $w->whereIn('c.phase', ['closed', 'rejected'])
            : $w->where(fn ($x) => $x->whereNotNull('c.completed_at')->orWhereNotNull('c.closed_at'));
        $q = DB::table("{$table} as c")->joinSub($hits, 'h', 'h.id', '=', 'c.id')
            ->when($status === 'open', fn ($w) => $w->whereNull('c.archived_at')->where(fn ($x) => $kind === 'wijzigingen'
                ? $x->whereNotIn('c.phase', ['closed', 'rejected']) : $x->whereNull('c.completed_at')->whereNull('c.closed_at')))
            ->when($status === 'gereed', fn ($w) => $done($w->whereNull('c.archived_at')))
            ->when($status === 'gearchiveerd', fn ($w) => $w->whereNotNull('c.archived_at'));
        $total = (clone $q)->count();
        $hl = $tsq ?? 'zzzzzzzz';
        $rows = $q->leftJoin('card_actions as a', 'a.id', '=', 'h.action_id')
            ->when($kind === 'problemen', fn ($w) => $w->leftJoin('lookup_values as st', 'st.id', '=', 'c.status_id')->addSelect(DB::raw('st.name as status_name')))
            ->addSelect(DB::raw('c.*'))
            ->selectRaw("ts_headline('dutch', coalesce(a.body, ".($kind === 'wijzigingen' ? 'c.request' : 'c.description').", ''), to_tsquery('dutch', ?), 'StartSel=[[, StopSel=]], MaxWords=28, MinWords=12, MaxFragments=1') as snippet", [$hl])
            ->selectRaw("ts_headline('dutch', coalesce(c.subject, ''), to_tsquery('dutch', ?), 'StartSel=[[, StopSel=]], HighlightAll=true') as subject_hl", [$hl])
            ->orderByDesc('h.rank')->orderByDesc('c.created_at')->limit(50)->get();

        $items = $rows->map(fn ($r) => [
            'id' => $r->id,
            'url' => "/{$kind}/{$r->id}",
            'number' => $r->number,
            'subject' => self::mark($r->subject_hl ?: (string) $r->subject),
            'snippet' => $r->snippet && str_contains($r->snippet, '[[') ? self::mark(trim(preg_replace('/\s+/', ' ', strip_tags($r->snippet)))) : null,
            'date' => substr((string) $r->created_at, 8, 2).'-'.substr((string) $r->created_at, 5, 2).'-'.substr((string) $r->created_at, 0, 4),
            'state' => $kind === 'wijzigingen'
                ? (isset(Change::PHASES[$r->phase]) ? __(Change::PHASES[$r->phase]) : $r->phase)
                : ($r->closed_at ? __('Closed') : ($r->completed_at ? __('Resolved') : ($r->status_name ?? __('Open (status)')))),
            'archived' => (bool) $r->archived_at,
        ])->all();
        if ($activity) {
            $parent = $rows->firstWhere('id', $activity->change_id);
            array_unshift($items, [
                'id' => $activity->id, 'url' => "/activiteiten/{$activity->id}", 'number' => $activity->number,
                'subject' => e($activity->subject), 'snippet' => $parent ? e(__('Activity of change :number: :subject', ['number' => $parent->number, 'subject' => $parent->subject])) : null,
                'date' => $activity->created_at?->format('d-m-Y'),
                'state' => $activity->completed_at ? __('Activity (resolved)') : __('Activity'), 'archived' => false,
            ]);
            $total++;
        }

        return response()->json(['total' => $total, 'items' => $items]);
    }

    protected static function mark(string $text): string
    {
        return str_replace(['[[', ']]'], ['<mark>', '</mark>'], e(html_entity_decode($text)));
    }
}
