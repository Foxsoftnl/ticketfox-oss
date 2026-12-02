<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\KnowledgeItem;
use App\Models\OperatorGroup;
use App\Models\Problem;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('dashboard', [
            'myTasks' => $this->tasksPerGroup($user),
            'layout' => $user->preference('dashboard'),
            // Laatste nieuws = kennisitems die als nieuwsbericht getoond worden
            'news' => $user->permits('knowledge.items', 'read') ? KnowledgeItem::query()->currentNews()->latest('updated_at')->limit(10)->get()
                ->map(fn ($k) => ['id' => $k->id, 'number' => $k->number, 'title' => $k->title, 'date' => ($k->news_from ?? $k->created_at)->format('d-m-Y'),
                    // Regels/blokken eerst door een spatie vervangen, anders plakken ze aan elkaar ("…86470434Financieel…")
                    'snippet' => Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('#<(br|/p|/h\d|/li|/div|/blockquote)[^>]*>#i', ' ', (string) ($k->description ?: $k->content)))))), 160),
                    // Volledige opgemaakte tekst: het nieuwste bericht staat helemaal op het dashboard
                    'html' => trim(($k->description ?? '').($k->content ?? '')) ?: null])->values() : [],
            'canEditNews' => $user->permits('knowledge.items', 'create'),
            // Aankomende wijzigingen (lopend, gesorteerd op geplande implementatie)
            'upcomingChanges' => $user->permits('changes.changes', 'read') ? Change::query()->whereNull('archived_at')
                ->whereNotIn('phase', ['closed', 'rejected'])->with(['coordinator', 'priority'])
                ->orderByRaw('case when emergency then 0 when asap then 1 else 2 end')->orderByRaw('coalesce(planned_implementation_at, planned_start_at, created_at)')->limit(15)->get()
                ->map(fn ($c) => ['id' => $c->id, 'number' => $c->number, 'subject' => $c->subject, 'kind' => $c->kind, 'emergency' => $c->emergency,
                    'phase' => isset(Change::PHASES[$c->phase]) ? __(Change::PHASES[$c->phase]) : $c->phase, 'coordinator' => $c->coordinator?->name, 'priority' => $c->priority?->name,
                    'planned' => $c->asap ? __('As soon as possible') : ($c->planned_implementation_at ?? $c->planned_start_at)?->format('d-m-Y H:i')])->values() : [],
            // Huidige problemen (niet gereed), met aantal gekoppelde meldingen
            'openProblems' => $user->permits('problems.problems', 'read') ? Problem::query()->whereNull('archived_at')->whereNull('completed_at')
                ->with(['status', 'priority'])->withCount('tickets')->orderByDesc('tickets_count')->orderByDesc('id')->limit(15)->get()
                ->map(fn ($p) => ['id' => $p->id, 'number' => $p->number, 'subject' => $p->subject, 'known_error' => $p->known_error,
                    'status' => $p->status?->name, 'priority' => $p->priority?->name, 'tickets' => $p->tickets_count])->values() : [],
            // Melding bij een probleem (eerste-/tweedelijns): vooraf ingevuld en gekoppeld
            'canTicketFromProblem' => [1 => $user->permits('tickets.first_line', 'create'), 2 => $user->permits('tickets.second_line', 'create')],
            // Huidige major meldingen (niet afgerond), alleen van lijnen die je mag lezen
            'majors' => Ticket::query()->active()->where('is_major', true)->whereNull('completed_at')
                ->with(['priority', 'status', 'category'])->withCount('linkedTickets')->orderBy('created_at')->limit(50)->get()
                ->filter(fn ($t) => $user->permits($t->line === 2 ? 'tickets.second_line' : 'tickets.first_line', 'read'))
                ->map(fn ($t) => [
                    'id' => $t->id, 'number' => $t->number, 'line' => $t->line,
                    'subject' => $t->subject ?: $t->category?->name, 'deadline' => $t->deadline_at?->format('d-m-Y H:i'),
                    'priority' => $t->priority?->name, 'status' => $t->status?->name, 'linked' => $t->linked_tickets_count,
                    'published' => (bool) $t->major_published,
                ])->values(),
        ]);
    }

    /**
     * "Mijn taken" (taken per groep): alle behandelaarsgroepen waarvan je een bak mag lezen, eigen groepen
     * eerst. Per groep alleen de bakken die de groep als groepstaak heeft (eerstelijns, tweedelijns, wijzigingen,
     * wijzigingsactiviteiten, problemen, taken) en waarvan de functie aan staat, met aan mij toegewezen en niet toegewezen.
     * Activiteiten en taken tellen pas als ze aan de beurt zijn (fase gestart / begindatum bereikt).
     *
     * @return list<array{id: int, name: string, mine: bool, rows: list<array<string, mixed>>}>
     */
    protected function tasksPerGroup(User $user): array
    {
        $count = fn (Builder $q, int $group) => [
            'mine' => (clone $q)->where('operator_group_id', $group)->where('operator_id', $user->id)->count(),
            'group' => (clone $q)->where('operator_group_id', $group)->whereNull('operator_id')->count(),
        ];
        $activities = ChangeActivity::query()->whereNull('completed_at')->where('skipped', false)
            ->where(fn ($x) => $x->where('kind', 'normal')->orWhereNull('approval')->orWhere('approval', '!=', 'approved'))
            ->whereHas('change', fn ($c) => $c->whereNull('archived_at')->whereNotIn('phase', ['closed', 'rejected']))
            ->whereRaw(Change::phaseOrderSql('change_activities.phase').' <= (select '.Change::phaseOrderSql('phase').' from changes where changes.id = change_activities.change_id)');
        $hasTasks = Schema::hasTable('tasks');
        // [groepstaak, label (Engelse brontekst), icoon, functie, recht, query, overzicht, extra filter]
        $bins = [
            ['first_line', 'First-line tickets', 'ticket1', null, 'tickets.first_line', fn () => Ticket::query()->open()->where('line', 1), '/meldingen/eerstelijns', ''],
            ['second_line', 'Second-line tickets', 'ticket2', null, 'tickets.second_line', fn () => Ticket::query()->open()->where('line', 2), '/meldingen/tweedelijns', ''],
            ['changes', 'Changes', 'change', 'changes', 'changes.changes', fn () => Change::query()->whereNull('archived_at')->whereNotIn('phase', ['closed', 'rejected']), '/wijzigingen', '&fase=open'],
            ['changes', 'Change activities', 'change_activity', 'changes', 'changes.activities', fn () => clone $activities, '/activiteiten', '&status=te-doen'],
            ['problems', 'Problems', 'problem', 'problems', 'problems.problems', fn () => Problem::query()->whereNull('archived_at')->whereNull('completed_at'), '/problemen', '&status=open'],
            ['tasks', 'Tasks', 'task', 'tasks', 'tasks.tasks', fn () => Task::query()->due(), '/taken', '&status=te-doen'],
        ];
        $bins = array_values(array_filter($bins, fn ($b) => (! $b[3] || Modules::enabled($b[3])) && $user->permits($b[4], 'read') && ($b[0] !== 'tasks' || $hasTasks)));
        $mine = $user->operatorGroups()->pluck('operator_groups.id')->all();

        return OperatorGroup::query()->active()->orderBy('name')->get()->map(function (OperatorGroup $g) use ($bins, $count, $mine) {
            $rows = [];
            foreach ($bins as [$task, $label, $icon, , , $query, $url, $extra]) {
                if ($g->hasTask($task)) {
                    $label = __($label);
                    // Noodwijzigingen apart noemen, zodat spoed niet ondersneeuwt
                    if ($url === '/wijzigingen' && ($n = $query()->where('operator_group_id', $g->id)->where('emergency', true)->count())) {
                        $label = trans_choice(':label (:count emergency change)|:label (:count emergency changes)', $n, ['label' => $label]);
                    }
                    $rows[] = ['key' => $url, 'label' => $label, 'icon' => $icon, 'counts' => $count($query(), $g->id),
                        'mineUrl' => "{$url}?bak={$g->id}&van=mij{$extra}",
                        'groupUrl' => "{$url}?bak={$g->id}&van=".(str_starts_with($url, '/meldingen') ? 'zonder-behandelaar' : 'niet-toegewezen').$extra];
                }
            }

            return ['id' => $g->id, 'name' => $g->name, 'mine' => in_array($g->id, $mine, true), 'rows' => $rows];
        })->filter(fn ($g) => $g['rows'])->sortBy(fn ($g) => ($g['mine'] ? '0' : '1').mb_strtolower($g['name']))->values()->all();
    }
}
