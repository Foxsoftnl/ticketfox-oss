<?php

namespace App\Services;

use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\ChangeActivityApprover;
use App\Models\ChangeTemplate;
use App\Models\LookupValue;
use App\Models\PortalApproval;
use App\Models\Problem;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Audit;
use App\Support\ChangeFields;
use App\Support\Html;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Wijzigingsbeheer: opslaan, fasen goedkeuren/afwijzen (traject) en activiteiten met hun spelregels. */
class ChangeService
{
    public const FIELDS = [
        'subject', 'request', 'caller_id', 'change_type_id', 'change_reason_id', 'category_id', 'subcategory_id', 'evaluation', 'acceptance', 'external_number',
        'regarding', 'asset_id', 'location_id', 'emergency', 'impact_id', 'urgency_id', 'priority_id', 'coordinator_id', 'status_id',
        'operator_group_id', 'operator_id', 'supplier_id', 'approver_group_id', 'approver_id',
        'submitted_at', 'planned_authorization_at', 'planned_start_at', 'planned_implementation_at', 'planned_end_at',
        'time_spent_minutes', 'costs', 'budget_minutes', 'budget_costs', 'remarks',
        'involved_internal', 'involved_external', 'new_application', 'risks', 'communication', 'fallback',
        'test_method', 'tested_by', 'test_notes', 'acceptance_method', 'acceptant', 'known_errors', 'asap',
    ];

    public const HTML = ['request', 'remarks', 'risks', 'communication', 'fallback', 'test_notes'];

    public const PHASE_ORDER = ['request' => 1, 'acceptance' => 2, 'acc_eval' => 3, 'progress' => 4, 'evaluation' => 5, 'closed' => 6, 'rejected' => 6];

    /** @param array<string, mixed> $data */
    public function save(Change $c, array $data, ?User $user): Change
    {
        return DB::transaction(function () use ($c, $data, $user) {
            $isNew = ! $c->exists;
            foreach (self::HTML as $f) {
                if (array_key_exists($f, $data)) {
                    $data[$f] = Html::isEmpty($data[$f]) ? null : Html::clean($data[$f]);
                }
            }
            // Acceptatie-/evaluatiefase niet uitzetten als de wijziging er al in zit of voorbij is (fasebalk en traject kloppen dan niet meer)
            if (! $isNew) {
                foreach (['acceptance' => 'acceptance', 'evaluation' => 'evaluation'] as $flag => $phase) {
                    if (array_key_exists($flag, $data) && ! $data[$flag] && $c->{$flag}
                        && (self::PHASE_ORDER[$c->phase] ?? 0) >= self::PHASE_ORDER[$phase] && $c->phase !== 'rejected') {
                        unset($data[$flag]);
                    }
                }
            }
            $this->priorityFromMatrix($c, $data, $isNew);
            $c->fill(collect($data)->only(self::FIELDS)->all());
            if ($c->asap) {
                $c->planned_start_at = $c->planned_implementation_at = $c->planned_end_at = null; // zo snel mogelijk
            }
            if ($isNew) {
                $c->kind = ($data['kind'] ?? 'simple') === 'extended' ? 'extended' : 'simple';
                if ($c->kind === 'extended' && ! array_key_exists('evaluation', $data)) {
                    $c->evaluation = (bool) (ChangeFields::general()['evaluation_default'] ?? true);
                }
                $c->template_id = $data['template_id'] ?? null;
                $c->created_by = $user?->id;
                $c->submitted_at ??= now();
                $c->status_id ??= self::phaseStatus('request') ?? LookupValue::query()->list('change_statuses')->active()->value('id');
            }
            // Eenvoudige wijziging: Gestart / Geïmplementeerd (vinkjes)
            foreach (['started' => 'started_at', 'implemented' => 'implemented_at'] as $flag => $col) {
                if (array_key_exists($flag, $data)) {
                    $c->{$col} = $data[$flag] ? ($c->{$col} ?? now()) : null;
                }
            }
            $lines = $isNew ? [$c->kind === 'extended' ? __('Extended change created') : __('Simple change created')] : $this->describe($c);
            $c->save();

            foreach ($lines as $l) {
                $c->logSystem($l, $user?->id);
            }
            if (! Html::isEmpty($data['action'] ?? null)) {
                $c->logAction(Html::clean($data['action']), $user?->id);
            }
            if ($isNew) {
                if ($c->template_id && ($tpl = ChangeTemplate::find($c->template_id))) {
                    $this->applyTemplateActivities($c, $tpl, $user);
                }
                if (! empty($data['_ticket']) && ($t = Ticket::find($data['_ticket']))) {
                    $this->linkTicket($c, $t, 'solves', $user);
                }
                if (! empty($data['_problem']) && ($p = Problem::find($data['_problem']))) {
                    $this->linkProblem($c, $p, 'solves', $user);
                }
            }
            // Eenvoudige wijziging: "Gesloten" uitvinken = heropenen
            if (! $isNew && array_key_exists('closed', $data) && ! $data['closed'] && ! $c->isOpen() && $c->kind === 'simple') {
                $this->reopen($c, $user);
            }
            // Eenvoudige wijziging: "Gesloten" aanvinken = afsluiten; uitgebreid sluit via de fasen
            if (! $isNew && ! empty($data['closed']) && $c->isOpen() && $c->kind === 'simple') {
                if ($c->phase === 'request') {
                    $this->advance($c, $user);
                }
                $this->advance($c, $user);
            }

            return $c;
        });
    }

    protected function priorityFromMatrix(Change $c, array &$data, bool $isNew): void
    {
        $impact = $data['impact_id'] ?? null;
        $urgency = $data['urgency_id'] ?? null;
        $changed = (int) $impact !== (int) $c->impact_id || (int) $urgency !== (int) $c->urgency_id;
        $manual = $isNew ? ! empty($data['priority_id']) : (int) ($data['priority_id'] ?? 0) !== (int) $c->priority_id;
        if ($impact && $urgency && $changed && ! $manual) {
            $data['priority_id'] = Setting::get('tickets.priority_matrix', [])[$urgency][$impact] ?? ($data['priority_id'] ?? null);
        }
    }

    /** @return list<string> */
    protected function describe(Change $c): array
    {
        $out = [];
        if ($c->isDirty('status_id')) {
            $out[] = __('Status changed to :status', ['status' => LookupValue::find($c->status_id)?->name ?? __('empty')]);
        }
        if ($c->isDirty('operator_group_id') || $c->isDirty('operator_id')) {
            $c->load(['operatorGroup', 'operator']);
            $out[] = __('Assigned to :name', ['name' => trim(($c->operatorGroup?->name ?? '').($c->operator ? ' / '.$c->operator->name : ''), ' /') ?: __('nobody')]);
        }
        if ($c->isDirty('coordinator_id')) {
            $c->load('coordinator');
            $out[] = __('Coordinator: :name', ['name' => $c->coordinator?->name ?? __('none')]);
        }
        if ($c->isDirty('implemented_at') && $c->implemented_at) {
            $out[] = __('Implemented');
        }

        return $out;
    }

    /* ------------------------------------------------------------------ Fasen */

    /** Mag deze gebruiker de huidige fase goedkeuren? */
    public function canApprove(Change $c, ?User $user): bool
    {
        if (! $user) {
            return false;
        }

        // Wie naast de wijzigingscoördinatoren mag goedkeuren: Wijzigingsbeheer → Algemeen
        $g = ChangeFields::general();

        return $user->permits('changes.coordinator', 'write')
            || (($g['approve_coordinator'] ?? true) && (int) $c->coordinator_id === $user->id)
            || (($g['approve_approver'] ?? true) && (int) $c->approver_id === $user->id)
            || (($g['approve_group'] ?? true) && $c->approver_group_id && $user->operatorGroups()->whereKey($c->approver_group_id)->exists());
    }

    /** Wat houdt de goedkeuring van de huidige fase nog tegen? @return list<string> */
    public function blockers(Change $c): array
    {
        return array_column($this->blockerItems($c), 'text');
    }

    /** Zelfde, met de activiteit erbij (klikbaar op de wijzigingskaart). @return list<array{id: int, text: string}> */
    public function blockerItems(Change $c): array
    {
        if (! (ChangeFields::general()['require_activities_done'] ?? true)) {
            return [];
        }
        $open = $c->activities()->where('phase', $c->phase)->get()->reject(fn (ChangeActivity $a) => $a->isDone());
        $out = [];
        foreach ($open as $a) {
            $out[] = ['id' => $a->id, 'text' => $a->kind === 'authorization'
                ? ($a->approval === 'rejected' ? __(':number :subject: not approved', ['number' => $a->number, 'subject' => $a->subject]) : __(':number :subject: awaiting approval', ['number' => $a->number, 'subject' => $a->subject]))
                : __(':number :subject: not completed yet', ['number' => $a->number, 'subject' => $a->subject])];
        }

        return $out;
    }

    /** Huidige fase goedkeuren → volgende fase (traject + data). */
    public function advance(Change $c, ?User $user, ?string $note = null, bool $force = false): void
    {
        $next = $c->nextPhase();
        if (! $next) {
            throw ValidationException::withMessages(['phase' => __('This change has already been closed.')]);
        }
        if (! $force && ($b = $this->blockers($c))) {
            throw ValidationException::withMessages(['phase' => __('Not all activities of this phase are finished yet: :list', ['list' => implode('; ', $b)])]);
        }
        $from = $c->phase;
        $c->phase = $next;
        match ($next) {
            'acceptance', 'progress' => $c->authorized_at ??= now(),
            'evaluation' => $c->implemented_at ??= now(),
            'closed' => [$c->implemented_at ??= now(), $c->closed_at = now(), $c->status_id = self::closingStatus() ?? $c->status_id],
            default => null,
        };
        if ($next !== 'closed') {
            $c->status_id = self::phaseStatus($next) ?? $c->status_id;
        }
        $c->save();
        $c->phaseLogs()->create(['from_phase' => $from, 'to_phase' => $next, 'decision' => 'approved', 'user_id' => $user?->id,
            'approved_as' => $this->roleOf($c, $user), 'note' => $note]);
        $c->logSystem(__(':kind: :from approved → :to', ['kind' => __(Change::KINDS[$c->kind]), 'from' => __(Change::PHASES[$from]), 'to' => __(Change::PHASES[$next])]), $user?->id);
        // Autorisaties van de nieuwe fase: nu de goedkeurders vragen (behandelaars notificatie, personen via de SSP)
        foreach ($c->activities()->where('phase', $next)->where('kind', 'authorization')->whereNull('approval')->get() as $a) {
            $this->requestApprovals($a, $user);
        }
        if ($note) {
            $c->logAction('<p>'.e($note).'</p>', $user?->id);
        }
    }

    /** Gesloten of afgewezen wijziging heropenen: terug naar de fase waarin hij zat (traject + tijdlijn). */
    public function reopen(Change $c, ?User $user, ?string $note = null, ?string $to = null): void
    {
        if ($c->isOpen()) {
            return;
        }
        $from = $c->phase;
        $last = $c->phaseLogs()->whereIn('to_phase', ['closed', 'rejected'])->first();
        // Naar een gekozen fase (bv. "In uitvoering" om terug te draaien en opnieuw te implementeren), anders de fase van vóór het sluiten
        $c->phase = $to && $c->hasPhase($to)
            ? $to
            : ($last?->from_phase && $c->hasPhase($last->from_phase) ? $last->from_phase : 'progress');
        if ($c->phase !== 'evaluation') {
            $c->implemented_at = null; // opnieuw implementeren
        }
        $c->closed_at = null;
        if ($status = self::phaseStatus($c->phase)) {
            $c->status_id = $status;
        } elseif ($c->status_id && (LookupValue::find($c->status_id)?->meta['closes'] ?? false)) {
            $c->status_id = LookupValue::query()->list('change_statuses')->active()->get()->first(fn ($v) => ! ($v->meta['closes'] ?? false))?->id;
        }
        $c->save();
        $c->phaseLogs()->create(['from_phase' => $from, 'to_phase' => $c->phase, 'decision' => 'reopened', 'user_id' => $user?->id,
            'approved_as' => $this->roleOf($c, $user), 'note' => $note]);
        $c->logSystem(__(':kind reopened → :phase', ['kind' => __(Change::KINDS[$c->kind]), 'phase' => __(Change::PHASES[$c->phase])]), $user?->id);
    }

    /** Status bij het ingaan van een fase (Instellingen → Wijzigingenbeheer → Status per fase); null = niet wijzigen. */
    public static function phaseStatus(string $phase): ?int
    {
        $name = ChangeFields::general()['status_'.$phase] ?? '';

        return $name === '' ? null : LookupValue::query()->list('change_statuses')->active()->where('name', $name)->value('id');
    }

    public static function closingStatus(): ?int
    {
        return LookupValue::query()->list('change_statuses')->active()->get()->first(fn ($v) => $v->meta['closes'] ?? false)?->id;
    }

    public function reject(Change $c, ?User $user, string $note): void
    {
        $from = $c->phase;
        $c->phase = 'rejected';
        $c->closed_at = now();
        $c->status_id = self::closingStatus() ?? $c->status_id;
        $c->save();
        $c->phaseLogs()->create(['from_phase' => $from, 'to_phase' => 'rejected', 'decision' => 'rejected', 'user_id' => $user?->id,
            'approved_as' => $this->roleOf($c, $user), 'note' => $note]);
        $c->logSystem(__(':kind rejected in phase :phase', ['kind' => __(Change::KINDS[$c->kind]), 'phase' => __(Change::PHASES[$from])]), $user?->id);
        $c->logAction('<p>'.e($note).'</p>', $user?->id);
    }

    /** Rol van wie besloot; wordt als tekst opgeslagen in het traject (vertaald op het moment van schrijven). */
    protected function roleOf(Change $c, ?User $user): string
    {
        return match (true) {
            ! $user => __('Manager (self-service portal)'),
            (int) $c->approver_id === $user?->id => __('Operator'),
            (int) $c->coordinator_id === $user?->id => __('Coordinator'),
            (bool) $c->approver_group_id && $user->operatorGroups()->whereKey($c->approver_group_id)->exists() => __('Operator group'),
            default => __('Change coordinator'),
        };
    }

    /* ------------------------------------------------------------------ Activiteiten */

    public const ACTIVITY_FIELDS = ['subject', 'description', 'kind', 'phase', 'position', 'depends_on_id', 'planned_start_at', 'planned_end_at',
        'fixed_planning', 'operator_group_id', 'operator_id', 'status_id', 'skip_reason', 'time_spent_minutes', 'approver_person_id', 'asap', 'approval_mode'];

    /** @param array<string, mixed> $data (+ started, completed, skipped, approval, action) */
    public function saveActivity(ChangeActivity $a, array $data, ?User $user): ChangeActivity
    {
        return DB::transaction(function () use ($a, $data, $user) {
            $isNew = ! $a->exists;
            if (array_key_exists('description', $data)) {
                $data['description'] = Html::isEmpty($data['description']) ? null : Html::clean($data['description']);
            }
            $a->fill(collect($data)->only(self::ACTIVITY_FIELDS)->all());
            if ($a->asap) {
                $a->planned_start_at = $a->planned_end_at = null; // zo snel mogelijk
            }
            if ($isNew) {
                $a->created_by = $user?->id;
                $a->position ??= (int) ChangeActivity::where('change_id', $a->change_id)->where('phase', $a->phase)->max('position') + 1;
                $a->status_id ??= self::defaultActivityStatus();
            }
            $change = $a->change ?? Change::find($a->change_id);
            if ($a->isDirty('status_id') && (LookupValue::find($a->status_id)?->meta['completes'] ?? false)) {
                $data['completed'] = true;
            }

            $finishing = (! empty($data['completed']) && ! $a->completed_at) || (! empty($data['approval']) && $data['approval'] !== $a->approval)
                || (! empty($data['skipped']) && ! $a->skipped);
            if ($finishing) {
                if (self::PHASE_ORDER[$a->phase] > self::PHASE_ORDER[$change->phase]) {
                    throw ValidationException::withMessages(['phase' => __('This activity is planned for the phase ":phase", which has not started yet.', ['phase' => __(Change::PHASES[$a->phase])])]);
                }
                if ($a->depends_on_id && ($dep = ChangeActivity::find($a->depends_on_id)) && ! $dep->isDone() && empty($data['skipped'])) {
                    throw ValidationException::withMessages(['depends_on_id' => __('Waiting for :number :subject.', ['number' => $dep->number, 'subject' => $dep->subject])]);
                }
            }
            if (array_key_exists('started', $data)) {
                $a->started_at = $data['started'] ? ($a->started_at ?? now()) : null;
            }
            if (array_key_exists('completed', $data)) {
                $a->completed_at = $data['completed'] ? ($a->completed_at ?? now()) : null;
                if ($a->completed_at) {
                    $a->started_at ??= $a->completed_at;
                }
            }
            if (array_key_exists('skipped', $data)) {
                $a->skipped = (bool) $data['skipped'];
            }
            if (array_key_exists('approval', $data) && $data['approval'] !== $a->approval) {
                $a->approval = $data['approval'] ?: null;
                $a->approval_at = $a->approval ? now() : null;
            }
            $lines = $isNew ? [] : $this->describeActivity($a);
            $assignedTo = ($isNew || $a->isDirty(['operator_id', 'operator_group_id'])) ? [$a->operator_id, $a->operator_group_id] : null;
            $a->save();

            if ($isNew) {
                $a->logSystem($a->kind === 'authorization' ? __('Authorisation activity created') : __('Activity created'), $user?->id);
                $change->logSystem(__('Activity :number :subject added (:phase)', ['number' => $a->number, 'subject' => $a->subject, 'phase' => __(Change::PHASES[$a->phase])]), $user?->id);
            }
            foreach ($lines as $l) {
                $a->logSystem($l, $user?->id);
                $change->logSystem("{$a->number}: {$l}", $user?->id);
            }
            // Besluit: één nette regel met wie (behandelaar of persoon via portaal) en de toelichting, ook op de wijziging
            if ($a->wasChanged('approval') && $a->approval && ! empty($data['aggregate'])) {
                // Uitkomst van meerdere goedkeurders (de besluiten per persoon staan al in de tijdlijn)
                $line = $a->approval === 'approved' ? __('All required approvals have been received') : __('Rejected: the authorisation was not given');
                $a->logSystem($line);
                $change->logSystem("{$a->number}: {$line}");
            } elseif ($a->wasChanged('approval') && $a->approval) {
                $note = $data['decision_note'] ?? (Html::isEmpty($data['action'] ?? null) ? null : trim(html_entity_decode(strip_tags((string) $data['action']))));
                $person = $data['decision_person_id'] ?? null;
                $a->logDecision($a->approval === 'approved', $note, $user?->id, $person);
                $change->logDecision($a->approval === 'approved', $note, $user?->id, $person, "{$a->number} {$a->subject}");
                unset($data['action']); // toelichting staat al in het besluit
            }
            if (! Html::isEmpty($data['action'] ?? null)) {
                $a->logAction(Html::clean($data['action']), $user?->id);
            }
            $this->notifyActivity($a, $change, $user, $assignedTo, $finishing);
            // Goedkeurders (behandelaars en/of personen via de SSP) bijwerken en zo nodig vragen
            if ($a->kind === 'authorization' && array_key_exists('approvers', $data) && ! $a->approval) {
                $this->syncApprovers($a, (array) $data['approvers'], $user);
            }

            return $a;
        });
    }

    /**
     * Goedkeurders van een autorisatie-activiteit vastleggen: nieuwe erbij (en vragen als de fase loopt), weggehaalde
     * openstaande eraf. Al genomen besluiten blijven staan.
     *
     * @param  list<array{user_id?: int|null, person_id?: int|null}>  $list
     */
    public function syncApprovers(ChangeActivity $a, array $list, ?User $user): void
    {
        $want = collect($list)->map(fn ($r) => ['user_id' => ! empty($r['user_id']) ? (int) $r['user_id'] : null, 'person_id' => ! empty($r['person_id']) ? (int) $r['person_id'] : null])
            ->filter(fn ($r) => $r['user_id'] || $r['person_id'])->unique(fn ($r) => $r['user_id'] ? "u{$r['user_id']}" : "p{$r['person_id']}")->values();
        $key = fn ($r) => $r->user_id ? "u{$r->user_id}" : "p{$r->person_id}";
        $current = $a->approvers()->get()->keyBy($key);
        $wantKeys = $want->map(fn ($r) => $r['user_id'] ? "u{$r['user_id']}" : "p{$r['person_id']}")->all();
        foreach ($current as $k => $row) {
            if (! in_array($k, $wantKeys, true) && $row->status === 'pending') {
                if ($row->person_id) {
                    PortalApproval::query()->where('subject_type', ChangeActivity::class)->where('subject_id', $a->id)->where('approver_id', $row->person_id)
                        ->where('status', 'pending')->update(['status' => 'cancelled', 'decided_at' => now()]);
                }
                $row->delete();
            }
        }
        $new = [];
        foreach ($want as $r) {
            $k = $r['user_id'] ? "u{$r['user_id']}" : "p{$r['person_id']}";
            if (! $current->has($k)) {
                $new[] = $a->approvers()->create($r)->id;
            }
        }
        if ($new) {
            $names = $a->approvers()->whereKey($new)->with(['user', 'person'])->get()->map->name()->join(', ');
            $a->logSystem(__('Approval requested from :names', ['names' => $names]), $user?->id);
            $this->requestApprovals($a, $user, $new);
        }
    }

    /** Goedkeurders vragen (alleen als de fase van de activiteit loopt): behandelaars notificatie, personen akkoordverzoek in de SSP. */
    public function requestApprovals(ChangeActivity $a, ?User $user, ?array $only = null): void
    {
        $change = $a->change;
        if (self::PHASE_ORDER[$a->phase] > self::PHASE_ORDER[$change->phase] || $a->approval) {
            return;
        }
        $rows = $a->approvers()->where('status', 'pending')->when($only, fn ($q) => $q->whereKey($only))->get();
        foreach ($rows as $r) {
            if ($r->user_id) {
                app(NotificationService::class)->notify($r->user_id, null, 'assigned', $user, fn () => __('Your approval is needed: :number', ['number' => $a->number]),
                    "{$a->subject}\n{$change->number} {$change->subject}", "/activiteiten/{$a->id}");
            } elseif ($r->person_id) {
                app(PortalRequestService::class)->requestPersonApproval($a, $r->person_id, $user);
            }
        }
    }

    /** Besluit van één goedkeurder; daarna de uitkomst van de activiteit bepalen (iedereen akkoord, of één). */
    public function decideApprover(ChangeActivityApprover $r, bool $approve, ?string $note, ?User $user, ?int $personId = null): void
    {
        abort_unless($r->status === 'pending', 422, __('A decision has already been made on this.'));
        $a = $r->activity;
        abort_if((bool) $a->approval, 422, __('The authorisation has already been completed.'));
        if (self::PHASE_ORDER[$a->phase] > self::PHASE_ORDER[$a->change->phase]) {
            throw ValidationException::withMessages(['approval' => __('This authorisation belongs to the phase ":phase", which has not started yet.', ['phase' => __(Change::PHASES[$a->phase])])]);
        }
        $r->update(['status' => $approve ? 'approved' : 'rejected', 'note' => $note ?: null, 'decided_at' => now()]);
        $a->logDecision($approve, $note, $user?->id, $personId);
        $a->change->logDecision($approve, $note, $user?->id, $personId, "{$a->number} {$a->subject}");

        $all = $a->approvers()->get();
        $outcome = match (true) {
            $all->contains('status', 'rejected') => 'rejected',
            $a->approval_mode === 'any' && $all->contains('status', 'approved') => 'approved',
            $all->every(fn ($x) => $x->status === 'approved') => 'approved',
            default => null,
        };
        if ($outcome) {
            // Overige openstaande verzoeken in de SSP vervallen
            PortalApproval::query()->where('subject_type', ChangeActivity::class)->where('subject_id', $a->id)->where('status', 'pending')
                ->update(['status' => 'cancelled', 'decided_at' => now()]);
            $this->saveActivity($a->fresh(), ['approval' => $outcome, 'aggregate' => true], $user);
        }
    }

    /**
     * Notificaties: toegewezen activiteit → behandelaar (of de groep); activiteit klaar/akkoord/niet akkoord → behandelaar
     * en coördinator van de wijziging, zodat de eigenaar weet dat hij verder kan.
     */
    protected function notifyActivity(ChangeActivity $a, Change $change, ?User $user, ?array $assignedTo, bool $finishing): void
    {
        $n = app(NotificationService::class);
        $url = "/activiteiten/{$a->id}";
        $label = "{$a->number} {$a->subject}\n{$change->number} {$change->subject}";
        if ($assignedTo && ($assignedTo[0] || $assignedTo[1])) {
            $n->notify($assignedTo[0], $assignedTo[0] ? null : $assignedTo[1], 'assigned', $user,
                fn () => $assignedTo[0] ? __(':name assigned an activity to you', ['name' => $user?->name ?? __('Someone')]) : __('New activity in your group'), $label, $url);
        }
        if ($finishing) {
            $title = fn () => match (true) {
                (bool) $a->skipped => __('Activity :number skipped', ['number' => $a->number]),
                $a->approval === 'approved' => __('Activity :number approved', ['number' => $a->number]),
                $a->approval === 'rejected' => __('Activity :number not approved', ['number' => $a->number]),
                default => __('Activity :number completed', ['number' => $a->number]),
            };
            $owners = array_values(array_unique(array_filter([$change->operator_id, $change->coordinator_id])));
            $sent = [];
            foreach ($owners as $id) {
                $sent = [...$sent, ...$n->notify($id, null, 'updated', $user, $title, $label, "/wijzigingen/{$change->id}", $sent)];
            }
            if (! $owners && $change->operator_group_id) {
                $n->notify(null, $change->operator_group_id, 'updated', $user, $title, $label, "/wijzigingen/{$change->id}");
            }
        }
    }

    /** Eerste status die niet "afgerond" betekent. */
    public static function defaultActivityStatus(): ?int
    {
        return LookupValue::query()->list('activity_statuses')->active()->get()->first(fn ($v) => ! ($v->meta['completes'] ?? false))?->id;
    }

    /** @return list<string> */
    protected function describeActivity(ChangeActivity $a): array
    {
        $out = [];
        if ($a->isDirty('completed_at')) {
            $out[] = $a->completed_at ? __('Completed') : __('Completion withdrawn');
        }
        if ($a->isDirty('skipped') && $a->skipped) {
            $out[] = $a->skip_reason ? __('Skipped: :reason', ['reason' => $a->skip_reason]) : __('Skipped');
        }
        // Besluit akkoord/afgewezen: eigen tijdlijnregel (logDecision), geen systeemregel; intrekken wel
        if ($a->isDirty('approval') && ! $a->approval) {
            $out[] = __('Decision withdrawn');
        }
        if ($a->isDirty('operator_group_id') || $a->isDirty('operator_id')) {
            $a->load(['operatorGroup', 'operator']);
            $out[] = __('Assigned to :name', ['name' => trim(($a->operatorGroup?->name ?? '').($a->operator ? ' / '.$a->operator->name : ''), ' /') ?: __('nobody')]);
        }

        return $out;
    }

    /** Sjabloon: vaste activiteiten aanmaken, gepland vanaf nu (offset/duur in dagen), achter elkaar per fase. */
    public function applyTemplateActivities(Change $c, ChangeTemplate $tpl, ?User $user): void
    {
        $prev = [];
        foreach ($tpl->activities ?? [] as $i => $row) {
            if (blank($row['subject'] ?? null)) {
                continue;
            }
            $phase = in_array($row['phase'] ?? '', Change::OPEN_PHASES, true) ? $row['phase'] : 'progress';
            // Fase die deze wijziging niet doet (eenvoudig, of zonder acceptatie-/evaluatiefase): in uitvoering
            if ($c->kind === 'simple' || ! $c->hasPhase($phase)) {
                $phase = 'progress';
            }
            $start = now()->addDays((int) ($row['offset_days'] ?? 0))->startOfHour();
            $a = new ChangeActivity(['change_id' => $c->id]);
            $this->saveActivity($a, [
                'subject' => $row['subject'], 'description' => $row['description'] ?? null,
                'kind' => ($row['kind'] ?? 'normal') === 'authorization' ? 'authorization' : 'normal', 'phase' => $phase, 'position' => $i + 1,
                'depends_on_id' => ! empty($row['after_previous']) ? ($prev[$phase] ?? null) : null,
                'planned_start_at' => $start, 'planned_end_at' => $start->copy()->addDays(max(0, (int) ($row['duration_days'] ?? 1))),
                'operator_group_id' => $row['operator_group_id'] ?? null, 'operator_id' => $row['operator_id'] ?? null,
            ], $user);
            $prev[$phase] = $a->id;
        }
    }

    /* ------------------------------------------------------------------ Koppelingen */

    public function linkTicket(Change $c, Ticket $t, string $relation, ?User $user): void
    {
        $c->tickets()->syncWithoutDetaching([$t->id => ['relation' => $relation]]);
        Audit::linked($c, $t);
        $t->actions()->create(['type' => 'system', 'visible_to_caller' => false, 'author_id' => $user?->id,
            'body' => $this->relationLine($c, $relation)]);
        $c->logSystem($relation === 'caused' ? __('Ticket :number linked (caused)', ['number' => $t->number]) : __('Ticket :number linked (resolved)', ['number' => $t->number]), $user?->id);
    }

    public function linkProblem(Change $c, Problem $p, string $relation, ?User $user): void
    {
        $c->problems()->syncWithoutDetaching([$p->id => ['relation' => $relation]]);
        Audit::linked($c, $p);
        $p->logSystem($this->relationLine($c, $relation), $user?->id);
        $c->logSystem(__('Problem :number linked', ['number' => $p->number]), $user?->id);
    }

    protected function relationLine(Change $c, string $relation): string
    {
        $params = ['number' => $c->number, 'subject' => $c->subject];

        return $relation === 'caused' ? __('Caused by change :number: :subject', $params) : __('Being resolved by change :number: :subject', $params);
    }
}
