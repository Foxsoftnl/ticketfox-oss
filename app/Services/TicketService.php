<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Ticket;
use App\Models\TicketAction;
use App\Models\User;
use App\Support\AutoCategorize;
use App\Support\BusinessTime;
use App\Support\Html;
use App\Support\Locales;
use App\Support\Mentions;
use App\Support\Modules;
use App\Support\TicketFields;
use App\Support\TicketNumber;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Alle bedrijfsregels rond meldingen op één plek (web, app, mailimport en API gebruiken dit).
 */
class TicketService
{
    /**
     * Velden die in de geschiedenis gelogd worden, met leesbaar label (Engelse brontekst; vertaald via trackedLabels()).
     * De sleutels zijn kolomnamen/vaste waarden in de database en blijven ongewijzigd.
     */
    public const TRACKED = [
        'line' => 'Line', 'caller_id' => 'Requester', 'subject' => 'Brief description', 'ticket_type_id' => 'Ticket type',
        'entry_type_id' => 'Entry type', 'category_id' => 'Category', 'subcategory_id' => 'Subcategory',
        'impact_id' => 'Impact', 'urgency_id' => 'Urgency', 'priority_id' => 'Priority', 'duration_id' => 'Duration',
        'deadline_at' => 'Target date', 'operator_group_id' => 'Operator group', 'operator_id' => 'Operator',
        'status_id' => 'Status', 'asset_id' => 'Object', 'object_value_id' => 'Object without asset card', 'location_id' => 'Site', 'supplier_id' => 'Supplier', 'completed_at' => 'Resolved', 'closed_at' => 'Closed', 'closure_code_id' => 'Closure code',
        'external_number' => 'External number', 'is_major' => 'Major incident', 'major_ticket_id' => 'Linked to major incident',
        'bijlage' => 'Attachment', 'koppeling' => 'Link (history)', 'actie zichtbaar voor aanmelder' => 'Action visible to requester',
    ];

    /**
     * Vertaalde labels van TRACKED (in de huidige taal).
     *
     * @return array<string, string>
     */
    public static function trackedLabels(): array
    {
        return array_map(fn (string $label) => __($label), self::TRACKED);
    }

    /** Vertaald label van een gelogd veld (of de kolomnaam als het geen bekend veld is). */
    public static function trackedLabel(string $field): string
    {
        return isset(self::TRACKED[$field]) ? __(self::TRACKED[$field]) : $field;
    }

    public function settings(): array
    {
        return array_merge([
            'deadline_from' => 'created', 'escalation_reason' => false, 'deescalation_reason' => false, 'use_on_hold' => true,
            'pause_sla_on_hold' => true, 'major_incidents' => true, 'show_external_number' => true, 'use_closure_code' => true,
            'time_registration' => false, 'auto_close_days' => 14,
            // Bestede tijd vragen bij (de-)escaleren, gereedmelden of statuswijziging; eventueel verplicht en met reden
            'time_ask_escalate' => false, 'time_ask_complete' => false, 'time_ask_status' => false, 'time_required' => false, 'time_reason' => false,
            // Afgemelde meldingen na X dagen archiveren (0 = nooit); aanmelddatum wijzigbaar; doorlooptijd bij escaleren
            'auto_archive_days' => 60, 'reported_at_editable' => false, 'escalation_duration' => 'keep', 'escalation_duration_id' => null,
            // Bewaakte periode: tweedelijns meldingen zonder actie na X dagen signaleren (0 = uit)
            'watch_days' => 0,
            // Objecten bij een melding: alle / alleen van de aanmelder / van zijn organisatie
            'object_filter' => 'none',
            // Automatisch categoriseren op steekwoorden (als er nog geen categorie is)
            'auto_categorize' => true, 'keywords_exact' => false,
            // Feedback (klanttevredenheid): mail via Actiebeheer (gebeurtenis "Feedback vragen"); toelichting verplicht t/m N sterren (0 = nooit)
            'feedback_enabled' => false, 'feedback_comment_required_max' => 3,
        ], Setting::get('tickets.general', []) ?? [], [
            // Deelmeldingen ook onder eerstelijns meldingen (standaard alleen tweedelijns)
            'partials_first_line' => (bool) (((array) Setting::get('tickets.partials', []))['allow_first_line'] ?? false),
        ]);
    }

    /** Prioriteit volgens de matrix (urgentie × impact). */
    public function priorityFor(?int $urgencyId, ?int $impactId): ?int
    {
        if (! $urgencyId || ! $impactId) {
            return null;
        }
        $matrix = Setting::get('tickets.priority_matrix', []);

        return isset($matrix[$urgencyId][$impactId]) ? (int) $matrix[$urgencyId][$impactId] : null;
    }

    /** Doorlooptijd bij een prioriteit; voor de 2e lijn de eigen doorlooptijd als die is ingesteld. */
    public function durationForPriority(?int $priorityId, int $line = 1): ?int
    {
        $meta = $priorityId ? (LookupValue::find($priorityId)?->meta ?? []) : [];

        return ($line === 2 && ! empty($meta['duration_id_2']) ? (int) $meta['duration_id_2'] : null) ?? ($meta['duration_id'] ?? null);
    }

    public function deadlineFor(?int $durationId, CarbonInterface $from): ?CarbonInterface
    {
        $minutes = $durationId ? (int) (LookupValue::find($durationId)?->meta['minutes'] ?? 0) : 0;

        return $minutes ? BusinessTime::addMinutes($from, $minutes) : null;
    }

    /** Standaardbak voor een (sub)categorie op deze lijn. */
    public function defaultGroupFor(?int $categoryId, ?int $subcategoryId, int $line): ?int
    {
        $col = $line === 2 ? 'second_line_group_id' : 'first_line_group_id';
        foreach (array_filter([$subcategoryId, $categoryId]) as $id) {
            if ($group = Category::find($id)?->{$col}) {
                return $group;
            }
        }

        return null;
    }

    /**
     * Melding aanmaken of bijwerken.
     *
     * @param  array<string, mixed>  $data  gevalideerde velden + optioneel: action (tekst), action_internal, time_spent, completed, closed, deadline_manual
     */
    /** @param User|null $user null = systeem (bv. mailimport) */
    public function save(Ticket $ticket, array $data, ?User $user): Ticket
    {
        return DB::transaction(function () use ($ticket, $data, $user) {
            $isNew = ! $ticket->exists;
            $before = $ticket->getAttributes();
            $settings = $this->settings();
            $now = now();

            // ---------- Lijn / escaleren ----------
            $line = (int) ($data['line'] ?? $ticket->line ?? 1);
            $escalating = ! $isNew && (int) $ticket->line !== $line;
            if ($escalating) {
                if ($user && ! $user->permits('tickets.escalate', 'write')) {
                    throw ValidationException::withMessages(['line' => __('You are not allowed to escalate or de-escalate tickets.')]);
                }
                if ($line === 2 && $settings['escalation_reason'] && blank($data['escalation_reason'] ?? null)) {
                    throw ValidationException::withMessages(['escalation_reason' => __('Enter a reason for the escalation.')]);
                }
                if ($line === 1 && $settings['deescalation_reason'] && blank($data['escalation_reason'] ?? null)) {
                    throw ValidationException::withMessages(['escalation_reason' => __('Enter a reason for the de-escalation.')]);
                }
            }

            // ---------- Standaardwaarden van de lijn voor lege velden bij aanmaken (werkplek, portaal, mail, app) ----------
            if ($isNew) {
                foreach (TicketFields::defaults($line) as $key => $id) {
                    if (blank($data[$key] ?? null) && blank($ticket->getAttribute($key))) {
                        $data[$key] = $id;
                    }
                }
            }

            // ---------- Deelmelding: altijd tweedelijns, onder een tweedelijns hoofdmelding ----------
            $parent = null;
            if ($isNew && ! empty($data['parent_ticket_id'])) {
                $parent = Ticket::find($data['parent_ticket_id']);
                if (! $parent || ($parent->line !== 2 && ! $settings['partials_first_line']) || $parent->parent_ticket_id) {
                    throw ValidationException::withMessages(['parent_ticket_id' => $settings['partials_first_line'] ? __('A sub-ticket cannot have sub-tickets of its own.') : __('A sub-ticket must belong to a second-line ticket.')]);
                }
                $line = 2;
                $ticket->parent_ticket_id = $parent->id;
                // Standaarddoorlooptijd voor deelmeldingen (Instellingen → Meldingenbeheer → Deelmeldingen)
                if (empty($data['duration_id']) && empty($data['deadline_at']) && ($d = (((array) Setting::get('tickets.partials', []))['duration_id'] ?? null))) {
                    $data['duration_id'] = (int) $d;
                }
            }
            if (! $isNew && $ticket->parent_ticket_id && $line !== 2) {
                throw ValidationException::withMessages(['line' => __('A sub-ticket always stays second-line.')]);
            }

            // Doorlooptijd bij (de-)escaleren (Instellingen → Meldingenbeheer → Algemeen)
            if ($escalating && in_array($settings['escalation_duration'], ['clear', 'default'], true) && empty($data['deadline_manual'])) {
                $data['duration_id'] = $settings['escalation_duration'] === 'default' ? ($settings['escalation_duration_id'] ?: null) : null;
                if ($settings['escalation_duration'] === 'clear') {
                    $data['deadline_at'] = null;
                    $data['deadline_manual'] = true;
                }
            }

            $fill = Arr::only($data, [
                'caller_id', 'caller_name', 'caller_email', 'caller_phone', 'caller_organisation_id', 'caller_location_id',
                'subject', 'ticket_type_id', 'entry_type_id', 'category_id', 'subcategory_id', 'external_number', 'location_id',
                'impact_id', 'urgency_id', 'priority_id', 'duration_id', 'operator_group_id', 'operator_id', 'status_id',
                'closure_code_id', 'is_major', 'escalation_reason', 'major_ticket_id', 'asset_id', 'object_value_id', 'major_published', 'major_organisation_ids',
                'supplier_id',
            ]);
            // Asset Management uit (Instellingen → Functies): object niet wijzigen
            if (! Modules::enabled('assets')) {
                unset($fill['asset_id'], $fill['object_value_id']);
            }
            // Eén van beide: een asset óf een object zonder assetkaart
            if (! empty($fill['asset_id'])) {
                $fill['object_value_id'] = null;
            } elseif (! empty($fill['object_value_id'])) {
                $fill['asset_id'] = null;
            }
            $ticket->fill($fill);
            $ticket->line = $line;

            // ---------- Major melding: een melding is óf major, óf gekoppeld aan een major ----------
            if ($ticket->is_major) {
                $ticket->major_ticket_id = null;
            } else {
                $ticket->major_published = false;
                $ticket->major_organisation_ids = null;
                if (! $isNew && ! empty($before['is_major']) && $ticket->linkedTickets()->exists()) {
                    throw ValidationException::withMessages(['is_major' => __('Unlink the linked tickets before this is no longer a major incident.')]);
                }
            }
            if ($ticket->major_ticket_id) {
                $major = Ticket::find($ticket->major_ticket_id);
                if (! $major?->is_major || ($ticket->exists && $major->is($ticket))) {
                    throw ValidationException::withMessages(['major_ticket_id' => __('Choose a major incident.')]);
                }
            }

            // ---------- Geregistreerde aanmelder: telefoon/e-mail direct bijwerken op de persoonskaart ----------
            if ($ticket->caller_id && (array_key_exists('caller_phone', $data) || array_key_exists('caller_email', $data))) {
                $person = Person::find($ticket->caller_id);
                $updates = [];
                if (array_key_exists('caller_phone', $data) && (string) $data['caller_phone'] !== (string) ($person->phone ?: $person->mobile)) {
                    $updates['phone'] = $data['caller_phone'] ?: null;
                }
                if (array_key_exists('caller_email', $data) && (string) $data['caller_email'] !== (string) $person->email) {
                    $updates['email'] = $data['caller_email'] ?: null;
                }
                if ($updates && $user?->permits('relations.persons', 'write')) {
                    $person->update($updates);
                }
                // Op de melding zelf alleen voor niet-geregistreerde aanmelders bewaren
                $ticket->caller_phone = null;
                $ticket->caller_email = null;
            }

            // ---------- Aanmelder: organisatie/vestiging overnemen ----------
            if ($ticket->isDirty('caller_id') && $ticket->caller_id) {
                $person = Person::find($ticket->caller_id);
                // Organisatie is een leesveld: altijd die van de gekozen aanmelder
                if (! array_key_exists('caller_organisation_id', $data)) {
                    $ticket->caller_organisation_id = $person?->organisation_id;
                }
                if (! array_key_exists('caller_location_id', $data)) {
                    $ticket->caller_location_id = $person?->location_id;
                }
            }

            // ---------- Standaardwaarden ----------
            if ($isNew) {
                $ticket->status_id ??= LookupValue::query()->list('statuses')->active()->value('id');
                $ticket->entry_type_id ??= LookupValue::query()->list('entry_types')->active()->value('id');
                $ticket->created_by = $user?->id;
            }
            $ticket->updated_by = $user?->id;

            // ---------- Behandelaar automatisch invullen (instelling per lijn) ----------
            if ($user && $isNew && ! $ticket->operator_id && TicketFields::config($line)['auto_operator'] === 'self') {
                $ticket->operator_id = $user?->id;
                if (! $ticket->operator_group_id) {
                    $task = $line === 2 ? 'second_line' : 'first_line';
                    $ticket->operator_group_id = $user->operatorGroups()->get()->first(fn ($g) => $g->hasTask($task))?->id;
                }
            }

            // ---------- Automatisch categoriseren op steekwoorden (alleen nieuw, zonder categorie) ----------
            if ($isNew && ! $ticket->category_id && $settings['auto_categorize']
                // Alleen het onderwerp: de tekst (handtekening, doorgestuurde mail) gaf vaak een verkeerde categorie
                && ($guess = AutoCategorize::guess((string) $ticket->subject, (bool) $settings['keywords_exact']))) {
                $ticket->category_id = $guess['category_id'];
                $ticket->subcategory_id = $guess['subcategory_id'];
            }

            // ---------- Categorie → standaardbak ----------
            if (($isNew || $ticket->isDirty(['category_id', 'subcategory_id']) || $escalating) && ! $ticket->operator_group_id) {
                $ticket->operator_group_id = $this->defaultGroupFor($ticket->category_id, $ticket->subcategory_id, $line);
            }

            // ---------- Automatisch toewijzen (instelling per behandelaarsgroep) ----------
            if (! $ticket->operator_id && $ticket->operator_group_id && ($isNew || $ticket->isDirty('operator_group_id'))
                && ($assignee = $this->autoAssignee(OperatorGroup::find($ticket->operator_group_id)))) {
                $ticket->operator_id = $assignee;
            }

            // ---------- Bak moet passen bij de lijn ----------
            if ($ticket->operator_group_id) {
                $group = OperatorGroup::find($ticket->operator_group_id);
                $task = $line === 2 ? 'second_line' : 'first_line';
                if (! $group?->hasTask($task)) {
                    throw ValidationException::withMessages(['operator_group_id' => $line === 2 ? __('This operator group does not handle second-line tickets.') : __('This operator group does not handle first-line tickets.')]);
                }
            } else {
                // Een melding moet altijd in een bak zitten (ook bij de-escaleren), anders is hij nergens
                throw ValidationException::withMessages(['operator_group_id' => __('Choose an operator group.')]);
            }

            // ---------- Prioriteit → doorlooptijd → streefdatum ----------
            if ($ticket->isDirty(['impact_id', 'urgency_id']) && ! array_key_exists('priority_id', $data)) {
                $ticket->priority_id = $this->priorityFor($ticket->urgency_id, $ticket->impact_id);
            }
            if (($ticket->isDirty('priority_id') || ($escalating && $settings['escalation_duration'] === 'priority')) && ! $ticket->isDirty('duration_id')) {
                $ticket->duration_id = $this->durationForPriority($ticket->priority_id, $line) ?? $ticket->duration_id;
            }
            if (! empty($data['deadline_manual']) && array_key_exists('deadline_at', $data)) {
                $ticket->deadline_at = $data['deadline_at'] ? Carbon::parse($data['deadline_at']) : null;
            } elseif ($isNew || $ticket->isDirty('duration_id')) {
                $from = ($settings['deadline_from'] === 'changed' && ! $isNew) ? $now : ($ticket->created_at ?? $now);
                $ticket->deadline_at = $this->deadlineFor($ticket->duration_id, Carbon::parse($from));
            }

            // ---------- On hold (status bepaalt) + SLA-pauze ----------
            if ($settings['use_on_hold'] && $ticket->isDirty('status_id')) {
                $onHold = (bool) (LookupValue::find($ticket->status_id)?->meta['on_hold'] ?? false);
                if ($onHold && ! $ticket->on_hold) {
                    $ticket->on_hold = true;
                    $ticket->on_hold_since = $now;
                } elseif (! $onHold && $ticket->on_hold) {
                    $paused = $ticket->on_hold_since ? (int) $ticket->on_hold_since->diffInMinutes($now) : 0;
                    $ticket->on_hold_minutes += $paused;
                    if ($settings['pause_sla_on_hold'] && $ticket->deadline_at && $ticket->on_hold_since) {
                        // Streefdatum schuift op met de werktijd die de melding on hold stond
                        $businessPaused = $this->businessMinutesBetween($ticket->on_hold_since, $now);
                        $ticket->deadline_at = BusinessTime::addMinutes($ticket->deadline_at, $businessPaused);
                    }
                    $ticket->on_hold = false;
                    $ticket->on_hold_since = null;
                }
            }

            // ---------- Gereed / afgemeld (vinkje en status lopen synchroon) ----------
            $completingStatus = fn () => LookupValue::query()->list('statuses')->active()->get()->first(fn ($s) => ($s->meta['completes'] ?? false) && ! ($s->meta['closes'] ?? false))?->id;
            $closingStatus = fn () => LookupValue::query()->list('statuses')->active()->get()->first(fn ($s) => $s->meta['closes'] ?? false)?->id;
            $statusMeta = LookupValue::find($ticket->status_id)?->meta ?? [];
            $statusCloses = (bool) ($statusMeta['closes'] ?? false);
            $statusCompletes = $statusCloses || (bool) ($statusMeta['completes'] ?? false);
            // Status "Afgemeld" kiezen = afmelden; van "Afgemeld" af = heropenen
            if ($ticket->isDirty('status_id') && ! array_key_exists('closed', $data)) {
                if ($statusCloses) {
                    $data['closed'] = true;
                } elseif ($ticket->closed_at) {
                    $data['closed'] = false;
                }
            }
            $wantCompleted = array_key_exists('completed', $data) ? (bool) $data['completed'] : (bool) $ticket->completed_at;
            if ($ticket->isDirty('status_id') && $statusCompletes) {
                $wantCompleted = true;                                   // status "Gereed" gekozen → gereed
            } elseif ($ticket->isDirty('status_id') && ! $statusCompletes && ! array_key_exists('completed', $data)) {
                $wantCompleted = false;
            }
            if ($wantCompleted && ! $statusCompletes && ($id = $completingStatus())) {
                $ticket->status_id = $id;                                // vinkje gereed → status "Gereed"
            }
            if (! $wantCompleted && $statusCompletes) {
                $ticket->status_id = LookupValue::query()->list('statuses')->active()->whereIn('name', array_unique(['In behandeling', __('Being handled', [], Locales::default())]))->value('id')
                    ?? LookupValue::query()->list('statuses')->active()->get()->first(fn ($s) => ! ($s->meta['completes'] ?? false))?->id;
            }
            // Heropenen: was gereed/afgemeld, status is nu niet meer gesloten (zie Opzoeklijsten → Status)
            $wasClosedState = ! $isNew && (! empty($before['completed_at']) || ! empty($before['closed_at']));
            $ticket->completed_at = $wantCompleted ? ($ticket->completed_at ?? $now) : null;
            if (array_key_exists('closed', $data)) {
                $closing = $data['closed'] && ! $ticket->closed_at;
                if ($closing && $user && ! $user->permits('tickets.close', 'write')) {
                    throw ValidationException::withMessages(['closed' => __('You are not allowed to close tickets.')]);
                }
                $ticket->closed_at = $data['closed'] ? ($ticket->closed_at ?? $now) : null;
                if ($ticket->closed_at) {
                    $ticket->completed_at ??= $now; // afgemeld = ook gereed
                    if (! $statusCloses && ($id = $closingStatus())) {
                        $ticket->status_id = $id;    // vinkje afgemeld → status "Afgemeld"
                    }
                } elseif ($statusCloses) {
                    $ticket->status_id = $ticket->completed_at ? ($completingStatus() ?? $ticket->status_id) : $ticket->status_id;
                }
            }

            // ---------- Escalatie registreren ----------
            if ($escalating) {
                $ticket->escalated_at = $line === 2 ? $now : $ticket->escalated_at;
                $ticket->escalated_by = $user?->id; // behandelaar (de-)escaleren
            }
            if ($isNew) {
                $ticket->reported_at ??= $now;
            }
            if (array_key_exists('reported_at', $data) && $data['reported_at'] && ($isNew || $settings['reported_at_editable'])) {
                $ticket->reported_at = Carbon::parse($data['reported_at']);
            }
            // Triage: eerste keer dat een behandelaar de melding oppakt (status uit "Nieuw" of behandelaar toegewezen)
            if (! $isNew && ! $ticket->triage_at && ($ticket->isDirty('operator_id') || $ticket->isDirty('status_id'))) {
                $ticket->triage_at = $now;
                $ticket->triage_by = $user?->id;
            }

            if ($isNew && $parent) {
                // Nummer hoofdmelding + volgnummer, bv. "26 11 24 003-1"
                Ticket::whereKey($parent->id)->lockForUpdate()->first(); // twee tegelijk aangemaakte deelmeldingen krijgen elk een eigen nummer
                $n = 1 + Ticket::where('parent_ticket_id', $parent->id)->count();
                while (Ticket::where('number', "{$parent->number}-{$n}")->exists()) {
                    $n++;
                }
                $ticket->number = "{$parent->number}-{$n}";
            } elseif ($isNew) {
                $reserved = $data['number'] ?? null;
                $ticket->number = $reserved && ! Ticket::where('number', $reserved)->exists() ? $reserved : TicketNumber::next($now);
            }
            $partialDone = $ticket->parent_ticket_id && $ticket->completed_at && ($isNew || empty($before['completed_at']));
            // Middelen opnieuw beoordelen (automatisch status bepalen) als object, soort of gereed verandert
            $assetsRelevant = $isNew || $ticket->isDirty(['asset_id', 'completed_at', 'ticket_type_id', 'archived_at']);
            $previousAssetId = $ticket->isDirty('asset_id') ? ($before['asset_id'] ?? null) : null;
            $ticket->save();
            if ($ticket->parent_ticket_id) {
                $this->partialChanged($ticket, $isNew, $partialDone, $user);
            }

            // ---------- Tijdlijn ----------
            if ($isNew && ! Html::isEmpty($data['request'] ?? null)) {
                $ticket->actions()->create(['type' => 'request', 'body' => Html::clean($data['request']), 'author_id' => $user?->id, 'author_person_id' => $ticket->caller_id, 'visible_to_caller' => true]);
            }
            if (! $settings['time_registration']) {
                $data['time_spent'] = 0; // tijdregistratie staat uit
            } elseif (! empty($data['time_spent'])) {
                // Minimaal X minuten en afronden naar boven op Y minuten (instelling per lijn)
                $cfg = TicketFields::config($line);
                $minutes = max((int) $data['time_spent'], $cfg['min_time']);
                if ($cfg['round_time'] > 0) {
                    $minutes = (int) (ceil($minutes / $cfg['round_time']) * $cfg['round_time']);
                }
                $data['time_spent'] = $minutes;
            }
            if (! Html::isEmpty($data['action'] ?? null) || ! empty($data['time_spent'])) {
                $ticket->actions()->create([
                    'type' => 'action',
                    'body' => Html::clean($data['action'] ?? ''),
                    'visible_to_caller' => empty($data['action_internal']),
                    // Direct gemarkeerd (geel) vanuit het vlaggetje in de werkbalk
                    'flagged' => ! empty($data['action_flagged']),
                    'author_id' => $user?->id,
                    'time_spent_minutes' => (int) ($data['time_spent'] ?? 0),
                    'time_reason' => ! empty($data['time_spent']) && filled($data['time_reason'] ?? null) ? Str::limit(trim((string) $data['time_reason']), 250, '') : null,
                    'time_reason_id' => ! empty($data['time_spent']) && ! empty($data['time_reason_id']) ? (int) $data['time_reason_id'] : null,
                ]);
                $ticket->increment('time_spent_minutes', (int) ($data['time_spent'] ?? 0));
            }
            // ---------- Object (asset): koppeling + geschiedenis op het middel ----------
            if ($ticket->wasChanged('asset_id') || ($isNew && $ticket->asset_id)) {
                if ($ticket->asset_id && ($asset = Asset::find($ticket->asset_id))) {
                    $ticket->assets()->syncWithoutDetaching([$asset->id]);
                    $asset->history()->create(['user_id' => $user?->id, 'event' => 'ticket', 'new' => __('Ticket :number :subject', ['number' => $ticket->number, 'subject' => $ticket->subject])]);
                }
            }

            // Automatisch status bepalen van de middelen van deze melding (storing open/opgelost)
            if ($assetsRelevant && Modules::enabled('assets')) {
                AssetStatus::refreshForTicket($ticket, $previousAssetId, $user?->id);
            }

            // Statusovergangen zichtbaar in de tijdlijn (subtiel lijntje)
            if (! $isNew && empty($before['completed_at']) && $ticket->completed_at && ! $ticket->closed_at) {
                $ticket->actions()->create(['type' => 'system', 'body' => __('Ticket resolved'), 'author_id' => $user?->id, 'visible_to_caller' => false]);
            }
            if (! $isNew && empty($before['closed_at']) && $ticket->closed_at) {
                $ticket->actions()->create(['type' => 'system', 'body' => __('Ticket closed'), 'author_id' => $user?->id, 'visible_to_caller' => false]);
            }
            if ($wasClosedState && ! $ticket->completed_at && ! $ticket->closed_at) {
                $ticket->actions()->create(['type' => 'system', 'body' => __('Ticket reopened'), 'author_id' => $user?->id, 'visible_to_caller' => false]);
            }
            if ($escalating) {
                $groupName = OperatorGroup::find($ticket->operator_group_id)?->name;
                $text = $line === 2 ? __('Escalated to second line (:group)', ['group' => $groupName]) : __('De-escalated to first line (:group)', ['group' => $groupName]);
                $ticket->actions()->create(['type' => 'system', 'body' => $text.(filled($data['escalation_reason'] ?? null) ? ': '.$data['escalation_reason'] : ''), 'author_id' => $user?->id, 'visible_to_caller' => false]);
            }

            // ---------- Geschiedenis ----------
            $changes = [];
            if (! $isNew) {
                foreach (self::trackedLabels() as $field => $label) {
                    $old = $before[$field] ?? null;
                    $new = $ticket->getAttributes()[$field] ?? null;
                    if ((string) $old !== (string) $new) {
                        $ticket->history()->create(['user_id' => $user?->id, 'field' => $field, 'old' => $this->describe($field, $old), 'new' => $this->describe($field, $new)]);
                        $changes[] = $label.': '.($this->describe($field, $new) ?? __('empty'));
                    }
                }
            }

            // ---------- Nieuwe major vanuit een melding: die melding direct koppelen ----------
            if ($isNew && $ticket->is_major && ($source = Ticket::find($data['link_ticket_id'] ?? null)) && ! $source->is_major) {
                $this->linkToMajor($ticket, collect([$source]), $user);
            }

            // ---------- @-vermeldingen: getagde behandelaars krijgen een notificatie ----------
            foreach (['request' => $isNew, 'action' => true] as $key => $applies) {
                if ($applies && ($ids = Mentions::operatorIds($data[$key] ?? null))) {
                    app(NotificationService::class)->mentioned($ticket, $user, $ids, (string) $data[$key]);
                }
            }

            // ---------- Notificaties ----------
            $actionText = Html::isEmpty($data['action'] ?? null) ? null : trim(html_entity_decode(strip_tags((string) $data['action'])));
            app(NotificationService::class)->ticketSaved($ticket, $isNew ? [] : $before, $user, $changes, $actionText, $isNew);

            // ---------- Actiebeheer: gebeurtenissen (pas na het vastleggen in de database) ----------
            $beforeSnapshot = $isNew ? [] : $before;
            DB::afterCommit(fn () => app(ActionService::class)->ticketSaved($ticket->fresh(), $isNew, $beforeSnapshot, $user));

            return $ticket->fresh();
        });
    }

    protected function businessMinutesBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        // Benadering per minuut-blokken van een kwartier (snel genoeg voor on-hold-periodes)
        $minutes = 0;
        for ($t = $from->copy(); $t->lt($to); $t = $t->copy()->addMinutes(15)) {
            $next = $t->copy()->addMinutes(15)->min($to);
            if (BusinessTime::addMinutes($t, 0)->eq($t)) {
                $minutes += (int) $t->diffInMinutes($next);
            }
        }

        return $minutes;
    }

    /** Leesbare waarde voor de geschiedenis. */
    public function describe(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match (true) {
            in_array($field, ['ticket_type_id', 'entry_type_id', 'impact_id', 'urgency_id', 'priority_id', 'duration_id', 'status_id', 'closure_code_id', 'object_value_id'], true) => LookupValue::find($value)?->name,
            in_array($field, ['category_id', 'subcategory_id'], true) => Category::find($value)?->name,
            $field === 'operator_group_id' => OperatorGroup::find($value)?->name,
            $field === 'operator_id' => User::find($value)?->name,
            $field === 'asset_id' => Asset::find($value)?->number,
            $field === 'supplier_id' => Supplier::find($value)?->name,
            $field === 'location_id' => Location::find($value)?->name,
            $field === 'major_ticket_id' => Ticket::find($value)?->number,
            $field === 'caller_id' => Person::find($value)?->display_name,
            $field === 'line' => $value == 2 ? __('Second-line') : __('First-line'),
            $field === 'is_major' => $value ? __('Yes') : __('No'),
            in_array($field, ['deadline_at', 'completed_at', 'closed_at'], true) => Carbon::parse($value)->format('d-m-Y H:i'),
            default => (string) $value,
        };
    }

    public function addAction(Ticket $ticket, User $user, string $body, bool $internal, int $timeSpent = 0): TicketAction
    {
        $action = $ticket->actions()->create([
            'type' => 'action', 'body' => Html::clean($body), 'visible_to_caller' => ! $internal,
            'author_id' => $user?->id, 'time_spent_minutes' => $timeSpent,
        ]);
        $ticket->increment('time_spent_minutes', $timeSpent);
        $ticket->forceFill(['updated_by' => $user?->id])->touch();
        if ($ids = Mentions::operatorIds($body)) {
            app(NotificationService::class)->mentioned($ticket, $user, $ids, $body);
        }

        return $action;
    }

    /**
     * Meldingen aan een major melding koppelen (Koppelmagiër / vanuit "Major melding aanmaken").
     * Majors zelf worden overgeslagen. Geeft het aantal gekoppelde meldingen terug.
     */
    public function linkToMajor(Ticket $major, Collection $tickets, User $user): int
    {
        $count = 0;
        foreach ($tickets as $t) {
            if ($t->is_major || $t->is($major) || (int) $t->major_ticket_id === $major->id) {
                continue;
            }
            $old = $t->major_ticket_id;
            $t->forceFill(['major_ticket_id' => $major->id])->save();
            $t->history()->create(['user_id' => $user?->id, 'field' => 'major_ticket_id', 'old' => $this->describe('major_ticket_id', $old), 'new' => $major->number]);
            $count++;
        }

        return $count;
    }

    /** Meldingen loskoppelen van hun major melding. */
    public function unlinkFromMajor(Ticket $major, Collection $tickets, User $user): int
    {
        $count = 0;
        foreach ($tickets->filter(fn ($t) => (int) $t->major_ticket_id === $major->id) as $t) {
            $t->forceFill(['major_ticket_id' => null])->save();
            $t->history()->create(['user_id' => $user?->id, 'field' => 'major_ticket_id', 'old' => $major->number, 'new' => null]);
            $count++;
        }

        return $count;
    }

    /**
     * Afmeldmagiër: gekoppelde meldingen in één keer een (afrondende) status geven, met optionele actietekst.
     * Meldingen die al afgemeld zijn worden overgeslagen.
     *
     * @return array{changed: int, first: int, second: int, skipped: int}
     */
    public function closeLinked(Ticket $major, Collection $tickets, int $statusId, ?string $actionHtml, User $user): array
    {
        return $this->closeTickets($tickets->filter(fn (Ticket $t) => (int) $t->major_ticket_id === $major->id), $statusId, $actionHtml, $user, $tickets->count());
    }

    /**
     * Meldingen in één keer gereed-/afmelden (Afmeldmagiër van een major of van een probleem/bekende fout).
     * Al afgemelde meldingen of meldingen die die status al hebben worden overgeslagen.
     */
    public function closeTickets(Collection $tickets, int $statusId, ?string $actionHtml, User $user, ?int $total = null): array
    {
        $result = ['changed' => 0, 'first' => 0, 'second' => 0, 'skipped' => max(0, ($total ?? $tickets->count()) - $tickets->count()), 'ids' => []];
        foreach ($tickets as $t) {
            if ($t->closed_at || (int) $t->status_id === $statusId) {
                $result['skipped']++;

                continue;
            }
            $this->save($t, array_filter(['status_id' => $statusId, 'action' => Html::isEmpty($actionHtml) ? null : $actionHtml], fn ($v) => $v !== null), $user);
            $result['changed']++;
            $result['ids'][] = $t->id;
            $result[$t->line === 2 ? 'second' : 'first']++;
        }

        return $result;
    }

    /**
     * Deelmelding aangemaakt of gereed: regel op de hoofdmelding; zijn alle deelmeldingen gereed, dan krijgt de
     * behandelaar (of de groep) van de hoofdmelding een notificatie.
     */
    protected function partialChanged(Ticket $partial, bool $created, bool $done, ?User $user): void
    {
        $parent = Ticket::find($partial->parent_ticket_id);
        if (! $parent || (! $created && ! $done)) {
            return;
        }
        $params = ['number' => $partial->number, 'subject' => $partial->subject];
        $parent->actions()->create(['type' => 'system', 'visible_to_caller' => false, 'author_id' => $user?->id,
            'body' => e($created ? __('Sub-ticket :number created: :subject', $params) : __('Sub-ticket :number resolved: :subject', $params))]);
        if ($done && ! $parent->partials()->whereNull('completed_at')->exists()) {
            $parent->actions()->create(['type' => 'system', 'visible_to_caller' => false, 'author_id' => $user?->id,
                'body' => e(__('All sub-tickets are resolved'))]);
            app(NotificationService::class)->notify($parent->operator_id, $parent->operator_id ? null : $parent->operator_group_id, 'updated', $user,
                fn () => __('All sub-tickets of :number are resolved', ['number' => $parent->number]), $parent->subject, "/meldingen/{$parent->id}");
        }
    }

    /** Behandelaar voor automatische toewijzing: om de beurt of de minst drukke (alleen leden die kunnen inloggen). */
    public function autoAssignee(?OperatorGroup $group): ?int
    {
        if (! $group || ($group->auto_assign ?? 'off') === 'off') {
            return null;
        }
        $ids = $group->operators()->where('users.can_login', true)->whereNull('users.archived_at')->orderBy('users.id')->pluck('users.id')->all();
        if (! $ids) {
            return null;
        }
        if ($group->auto_assign === 'round_robin') {
            $pos = array_search($group->last_assigned_user_id, $ids, true);
            $next = $ids[$pos === false ? 0 : ($pos + 1) % count($ids)];
        } else {
            $open = Ticket::query()->whereIn('operator_id', $ids)->whereNull('completed_at')->whereNull('archived_at')
                ->selectRaw('operator_id, count(*) as n')->groupBy('operator_id')->pluck('n', 'operator_id');
            $next = collect($ids)->sortBy(fn ($id) => [(int) ($open[$id] ?? 0), $id])->first();
        }
        $group->forceFill(['last_assigned_user_id' => $next])->saveQuietly();

        return $next;
    }
}
