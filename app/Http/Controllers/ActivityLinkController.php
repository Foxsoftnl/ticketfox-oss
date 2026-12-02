<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\KnowledgeItem;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Koppelingen van een wijzigingsactiviteit met meldingen, problemen, wijzigingen, kennisitems en personen. */
class ActivityLinkController extends Controller
{
    /** soort (in het adres) => [model, tabel, label enkelvoud (Engelse brontekst, vertaald bij gebruik), url-voorvoegsel] */
    public const TYPES = [
        'meldingen' => [Ticket::class, 'tickets', 'Ticket', '/meldingen/'],
        'problemen' => [Problem::class, 'problems', 'Problem', '/problemen/'],
        'wijzigingen' => [Change::class, 'changes', 'Change', '/wijzigingen/'],
        'kennis' => [KnowledgeItem::class, 'knowledge_items', 'Knowledge article', '/kennis/'],
        'personen' => [Person::class, 'persons', 'Person', '/personen/'],
    ];

    /** Voor de activiteitkaart: gekoppelde kaarten per soort. @return array<string, list<array<string, mixed>>> */
    public static function rows(ChangeActivity $a): array
    {
        $out = array_fill_keys(array_keys(self::TYPES), []);
        $links = DB::table('activity_links')->where('change_activity_id', $a->id)->get(['linkable_type', 'linkable_id']);
        foreach (self::TYPES as $key => [$class]) {
            $ids = $links->where('linkable_type', (new $class)->getMorphClass())->pluck('linkable_id');
            if ($ids->isEmpty()) {
                continue;
            }
            $out[$key] = $class::query()->whereKey($ids)->get()->map(fn (Model $m) => [
                'id' => $m->getKey(),
                'number' => $m->number ?? null,
                'title' => $m instanceof Person ? $m->display_name : ($m->subject ?? $m->title ?? ''),
                'url' => self::TYPES[$key][3].$m->getKey(),
            ])->sortBy('number')->values()->all();
        }

        return $out;
    }

    public function store(Request $request, ChangeActivity $activity, string $type): RedirectResponse
    {
        abort_unless($request->user()->permits('changes.activities', 'write'), 403);
        [$class, $table, $label] = self::TYPES[$type] ?? abort(404);
        $ids = $request->validate(['ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer', "exists:{$table},id"]])['ids'];
        $morph = (new $class)->getMorphClass();
        $existing = DB::table('activity_links')->where('change_activity_id', $activity->id)->where('linkable_type', $morph)->whereIn('linkable_id', $ids)->pluck('linkable_id')->all();
        $new = array_values(array_diff(array_map('intval', $ids), array_map('intval', $existing)));
        foreach ($new as $id) {
            DB::table('activity_links')->insert(['change_activity_id' => $activity->id, 'linkable_type' => $morph, 'linkable_id' => $id, 'created_at' => now()]);
        }
        if ($new) {
            $names = $class::query()->whereKey($new)->get()->map(fn ($m) => $m->number ?? ($m instanceof Person ? $m->display_name : $m->getKey()))->implode(', ');
            $activity->logSystem(__(':type linked: :names', ['type' => __($label), 'names' => $names]));
        }

        return back();
    }

    public function destroy(Request $request, ChangeActivity $activity, string $type, int $id): RedirectResponse
    {
        abort_unless($request->user()->permits('changes.activities', 'write'), 403);
        [$class, , $label] = self::TYPES[$type] ?? abort(404);
        $deleted = DB::table('activity_links')->where('change_activity_id', $activity->id)->where('linkable_type', (new $class)->getMorphClass())->where('linkable_id', $id)->delete();
        if ($deleted && ($m = $class::query()->find($id))) {
            $activity->logSystem(__(':type unlinked: :names', ['type' => __($label), 'names' => $m->number ?? ($m instanceof Person ? $m->display_name : $id)]));
        }

        return back();
    }

    /** Omgekeerd: activiteiten die aan deze kaart gekoppeld zijn (melding, probleem, wijziging, kennisitem, persoon). @return list<array<string, mixed>> */
    public static function activitiesFor(Model $m): array
    {
        $ids = DB::table('activity_links')->where('linkable_type', $m->getMorphClass())->where('linkable_id', $m->getKey())->pluck('change_activity_id');
        if ($ids->isEmpty()) {
            return [];
        }

        return ChangeActivity::query()->whereKey($ids)->with('change:id,number,subject')->get()->map(fn (ChangeActivity $a) => [
            'id' => $a->id, 'number' => $a->number, 'subject' => $a->subject, 'done' => $a->isDone(),
            'change' => $a->change ? ['id' => $a->change->id, 'number' => $a->change->number, 'subject' => $a->change->subject] : null,
            'url' => '/activiteiten/'.$a->id,
        ])->sortBy('number')->values()->all();
    }
}
