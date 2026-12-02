<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\Problem;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Mijn bladwijzers: meldingen, wijzigingen en problemen waaraan je een ster hebt gegeven. */
class BookmarkController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $since = DB::table('ticket_bookmarks')->where('user_id', $user->id)->pluck('created_at', 'ticket_id');

        $rows = Ticket::query()->whereIn('id', $since->keys())
            ->with(['caller', 'status', 'operator', 'operatorGroup'])->get()
            ->filter(fn (Ticket $t) => $user->permits($t->line === 2 ? 'tickets.second_line' : 'tickets.first_line', 'read'))
            ->sortByDesc(fn (Ticket $t) => $since[$t->id])
            ->map(fn (Ticket $t) => [
                'id' => $t->id, 'url' => '/meldingen/'.$t->id, 'line' => $t->line, 'number' => $t->number, 'subject' => $t->subject,
                'caller' => $t->callerDisplayName(), 'status' => $t->status?->name, 'operator' => $t->operator?->name ?? $t->operatorGroup?->name,
                'deadline' => $t->deadline_at?->format('d-m-Y H:i'), 'overdue' => $t->isOverdue(), 'done' => (bool) $t->completed_at,
                'archived' => $t->isArchived(), 'major' => (bool) $t->is_major,
                'since' => Carbon::parse($since[$t->id])->format('d-m-Y H:i'), 'sort' => (string) $since[$t->id],
                'kind' => 'ticket', 'toggle' => '/meldingen/'.$t->id.'/bladwijzer',
            ])->values();

        // Wijzigingen en problemen met een ster
        $other = DB::table('bookmarks')->where('user_id', $user->id)->get(['bookmarkable_type', 'bookmarkable_id', 'created_at']);
        $rowsFor = function (string $class, string $kind, string $slug, string $permission) use ($other, $user) {
            $since = $other->where('bookmarkable_type', (new $class)->getMorphClass())->pluck('created_at', 'bookmarkable_id');
            if ($since->isEmpty() || ! $user->permits($permission, 'read')) {
                return collect();
            }

            return $class::query()->whereIn('id', $since->keys())->with(['operator', 'operatorGroup'])->get()->map(fn ($c) => [
                'id' => $c->id, 'url' => "/{$slug}/{$c->id}", 'line' => 0, 'number' => $c->number, 'subject' => $c->subject,
                'caller' => $kind === 'change' ? $c->caller?->display_name : null,
                'status' => $kind === 'change' ? (isset(Change::PHASES[$c->phase]) ? __(Change::PHASES[$c->phase]) : $c->phase) : $c->status?->name,
                'operator' => $c->operator?->name ?? $c->operatorGroup?->name, 'deadline' => null, 'overdue' => false,
                'done' => (bool) ($c->closed_at ?? $c->completed_at ?? false), 'archived' => (bool) $c->archived_at, 'major' => false,
                'since' => Carbon::parse($since[$c->id])->format('d-m-Y H:i'), 'sort' => (string) $since[$c->id],
                'kind' => $kind, 'toggle' => "/{$slug}/{$c->id}/bladwijzer",
            ]);
        };
        $rows = $rows->concat($rowsFor(Change::class, 'change', 'wijzigingen', 'changes.changes'))
            ->concat($rowsFor(Problem::class, 'problem', 'problemen', 'problems.problems'))
            ->sortByDesc('sort')->values();

        return Inertia::render('bladwijzers/index', ['rows' => $rows]);
    }
}
