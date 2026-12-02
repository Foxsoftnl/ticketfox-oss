<?php

namespace App\Http\Controllers;

use App\Models\Change;
use App\Models\ChangeActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** Wijzigingsagenda (wijzigingsplanner): wijzigingen en activiteiten per maand op hun geplande data. */
class ChangeCalendarController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->permits('changes.changes', 'read'), 403);
        $view = in_array($request->query('weergave'), ['dag', 'week', 'maand', 'lijst'], true) ? $request->query('weergave') : 'maand';
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('datum')) ? Carbon::parse($request->query('datum'))
            : (preg_match('/^\d{4}-\d{2}$/', (string) $request->query('maand')) ? Carbon::parse($request->query('maand').'-01') : now());
        $month = $date->copy();
        [$from, $to] = match ($view) {
            'dag' => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            default => [$date->copy()->startOfMonth()->startOfWeek(), $date->copy()->endOfMonth()->endOfWeek()],
        };
        $closed = $request->boolean('gesloten');

        $changes = Change::query()->whereNull('archived_at')->with(['priority', 'coordinator', 'operatorGroup'])
            ->when(! $closed, fn ($q) => $q->whereNotIn('phase', ['rejected']))
            ->where(fn ($q) => $q->whereBetween('planned_implementation_at', [$from, $to])
                ->orWhereBetween('planned_start_at', [$from, $to])
                ->orWhereBetween('planned_end_at', [$from, $to])
                ->orWhereBetween('implemented_at', [$from, $to])
                ->orWhere(fn ($x) => $x->where('planned_start_at', '<', $from)->where('planned_implementation_at', '>', $to)))
            ->orderBy('planned_implementation_at')->limit(500)->get()
            ->map(fn (Change $c) => [
                'id' => $c->id, 'number' => $c->number, 'subject' => $c->subject, 'kind' => $c->kind, 'phase' => $c->phase,
                'phase_label' => isset(Change::PHASES[$c->phase]) ? __(Change::PHASES[$c->phase]) : $c->phase, 'emergency' => $c->emergency,
                'start' => ($c->planned_start_at ?? $c->planned_implementation_at ?? $c->implemented_at)?->toIso8601String(),
                'end' => ($c->planned_implementation_at ?? $c->planned_end_at ?? $c->implemented_at ?? $c->planned_start_at)?->toIso8601String(),
                'priority' => $c->priority?->name, 'coordinator' => $c->coordinator?->name, 'group' => $c->operatorGroup?->name,
            ])->filter(fn ($c) => $c['start'])->values();

        $activities = $request->boolean('activiteiten') ? ChangeActivity::query()->with(['change:id,number,subject,phase,archived_at', 'operator:id,name', 'operatorGroup:id,name'])
            ->whereHas('change', fn ($q) => $q->whereNull('archived_at')->whereNotIn('phase', ['rejected']))
            ->whereNotNull('planned_start_at')
            ->where(fn ($q) => $q->whereBetween('planned_start_at', [$from, $to])->orWhereBetween('planned_end_at', [$from, $to]))
            ->orderBy('planned_start_at')->limit(1000)->get()
            ->map(fn (ChangeActivity $a) => [
                'id' => $a->id, 'number' => $a->number, 'subject' => $a->subject, 'kind' => $a->kind, 'done' => $a->isDone(),
                'change' => $a->change?->number, 'start' => $a->planned_start_at->toIso8601String(), 'end' => ($a->planned_end_at ?? $a->planned_start_at)->toIso8601String(),
                'operator' => $a->operator?->name ?? $a->operatorGroup?->name,
            ]) : [];

        return Inertia::render('wijzigingen/agenda', [
            'month' => $month->format('Y-m'),
            'date' => $date->toDateString(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'changes' => $changes,
            'activities' => $activities,
            'filters' => ['activiteiten' => $request->boolean('activiteiten'), 'gesloten' => $closed, 'weergave' => $view],
            'canCreate' => $request->user()->permits('changes.changes', 'create'),
        ]);
    }
}
