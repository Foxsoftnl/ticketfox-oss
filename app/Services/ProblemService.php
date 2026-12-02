<?php

namespace App\Services;

use App\Models\LookupValue;
use App\Models\Problem;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Html;
use Illuminate\Support\Facades\DB;

/** Opslaan van problemen (Probleembeheer), inclusief de fase "Bekende fout". */
class ProblemService
{
    /** Velden die rechtstreeks op het probleem staan. */
    public const FIELDS = [
        'subject', 'problem_type_id', 'category_id', 'subcategory_id', 'asset_id', 'location_id',
        'impact_id', 'urgency_id', 'priority_id', 'manager_id', 'duration_id', 'deadline_at',
        'operator_group_id', 'operator_id', 'status_id', 'time_spent_minutes', 'costs', 'supplier_id',
        'budget_minutes', 'budget_costs', 'expected_minutes', 'expected_costs', 'time_notes', 'cost_notes',
        'closure_code_id', 'external_number', 'description', 'cause', 'workaround', 'solution', 'notes',
        'ke_subject', 'ke_category_id', 'ke_subcategory_id', 'ke_cause_id', 'ke_impact_id', 'ke_manager_id',
        'ke_duration_id', 'ke_deadline_at', 'ke_operator_group_id', 'ke_operator_id', 'ke_status_id',
        'ke_solution', 'ke_time_spent_minutes', 'ke_costs',
    ];

    public const HTML = ['description', 'cause', 'workaround', 'solution', 'notes', 'time_notes', 'cost_notes', 'ke_solution'];

    /**
     * @param  array<string, mixed>  $data  gevalideerde invoer (+ completed, closed, ke_completed, ke_closed, known_error, action, _ticket)
     */
    public function save(Problem $p, array $data, User $user): Problem
    {
        return DB::transaction(function () use ($p, $data, $user) {
            $isNew = ! $p->exists;
            foreach (self::HTML as $f) {
                if (array_key_exists($f, $data)) {
                    $data[$f] = Html::isEmpty($data[$f]) ? null : Html::clean($data[$f]);
                }
            }
            $this->priorityFromMatrix($p, $data, $isNew);

            $p->fill(collect($data)->only(self::FIELDS)->all());
            if ($isNew) {
                $p->created_by = $user->id;
            }

            // Status met de betekenis "gereed"/"afgemeld" zet de vinkjes (zoals op de melding)
            foreach (['' => 'status_id', 'ke_' => 'ke_status_id'] as $prefix => $field) {
                if ($p->isDirty($field) && ($s = LookupValue::find($p->{$field}))) {
                    if ($s->meta['completes'] ?? false) {
                        $data[$prefix.'completed'] = true;
                    }
                    if ($s->meta['closes'] ?? false) {
                        $data[$prefix.'completed'] = $data[$prefix.'closed'] = true;
                    }
                }
                foreach (['completed', 'closed'] as $flag) {
                    if (array_key_exists($prefix.$flag, $data)) {
                        $col = $prefix.$flag.'_at';
                        $p->{$col} = $data[$prefix.$flag] ? ($p->{$col} ?? now()) : null;
                    }
                }
                if ($p->{$prefix.'closed_at'} && ! $p->{$prefix.'completed_at'}) {
                    $p->{$prefix.'completed_at'} = $p->{$prefix.'closed_at'};
                }
            }

            if (array_key_exists('known_error', $data) && (bool) $data['known_error'] !== (bool) $p->known_error) {
                $p->known_error = (bool) $data['known_error'];
                $p->known_error_at = $p->known_error ? now() : null;
                if ($p->known_error) {
                    $this->startKnownError($p);
                }
            }

            $lines = $isNew ? [__('Problem created')] : $this->describe($p);
            $p->save();

            foreach ($lines as $line) {
                $p->logSystem($line, $user->id);
            }
            if (! Html::isEmpty($data['action'] ?? null)) {
                $p->logAction(Html::clean($data['action']), $user->id);
            }
            if ($isNew && ! empty($data['_ticket']) && ($t = Ticket::find($data['_ticket']))) {
                $this->linkTicket($p, $t, $user);
            }

            return $p;
        });
    }

    /** Bekende fout registreren: gegevens van het probleem overnemen waar de bekende fout nog leeg is. */
    protected function startKnownError(Problem $p): void
    {
        foreach (['subject', 'category_id', 'subcategory_id', 'impact_id', 'operator_group_id', 'operator_id'] as $f) {
            $p->{'ke_'.$f} ??= $p->{$f};
        }
        $p->ke_manager_id ??= $p->manager_id;
        $p->ke_status_id ??= LookupValue::query()->list('known_error_statuses')->active()->value('id');
    }

    protected function priorityFromMatrix(Problem $p, array &$data, bool $isNew): void
    {
        $impact = $data['impact_id'] ?? null;
        $urgency = $data['urgency_id'] ?? null;
        $changed = (int) $impact !== (int) $p->impact_id || (int) $urgency !== (int) $p->urgency_id;
        $manual = $isNew ? ! empty($data['priority_id']) : (int) ($data['priority_id'] ?? 0) !== (int) $p->priority_id;
        if ($impact && $urgency && $changed && ! $manual) {
            $data['priority_id'] = Setting::get('tickets.priority_matrix', [])[$urgency][$impact] ?? ($data['priority_id'] ?? null);
        }
    }

    /** Systeemregels voor de tijdlijn. @return list<string> */
    protected function describe(Problem $p): array
    {
        $out = [];
        $name = fn ($id) => $id ? LookupValue::find($id)?->name : null;
        if ($p->isDirty('status_id')) {
            $out[] = __('Status changed to :status', ['status' => $name($p->status_id) ?? __('empty')]);
        }
        if ($p->isDirty('operator_group_id') || $p->isDirty('operator_id')) {
            $p->load(['operatorGroup', 'operator']);
            $who = trim(($p->operatorGroup?->name ?? '').($p->operator ? ' / '.$p->operator->name : ''), ' /');
            $out[] = __('Assigned to :name', ['name' => $who ?: __('nobody')]);
        }
        if ($p->isDirty('known_error')) {
            $out[] = $p->known_error ? __('Known error registered') : __('Known error withdrawn');
        }
        if ($p->isDirty('ke_status_id') && $p->getOriginal('ke_status_id')) {
            $out[] = __('Known error status changed to :status', ['status' => $name($p->ke_status_id) ?? __('empty')]);
        }
        if ($p->isDirty('completed_at')) {
            $out[] = $p->completed_at ? __('Problem resolved') : __('Problem resolution withdrawn');
        }
        if ($p->isDirty('closed_at') && $p->closed_at) {
            $out[] = __('Problem closed');
        }
        if ($p->isDirty('ke_completed_at') && $p->ke_completed_at) {
            $out[] = __('Known error resolved');
        }

        return $out;
    }

    public function linkTicket(Problem $p, Ticket $t, User $user): void
    {
        if ((int) $t->problem_id === $p->id) {
            return;
        }
        $t->forceFill(['problem_id' => $p->id, 'updated_by' => $user->id])->save();
        $t->actions()->create(['type' => 'system', 'visible_to_caller' => false, 'author_id' => $user->id, 'body' => __('Linked to problem :number: :subject', ['number' => $p->number, 'subject' => $p->subject])]);
        $p->logSystem(__('Ticket :number linked', ['number' => $t->number]), $user->id);
    }

    public function unlinkTicket(Ticket $t, User $user): void
    {
        if (! $t->problem_id || ! ($p = Problem::find($t->problem_id))) {
            return;
        }
        $t->forceFill(['problem_id' => null, 'updated_by' => $user->id])->save();
        $t->actions()->create(['type' => 'system', 'visible_to_caller' => false, 'author_id' => $user->id, 'body' => __('Unlinked from problem :number', ['number' => $p->number])]);
        $p->logSystem(__('Ticket :number unlinked', ['number' => $t->number]), $user->id);
    }
}
