<?php

namespace App\Services;

use App\Mail\UnconfiguredTransport;
use App\Models\ActionEvent;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\MailAction;
use App\Models\OperatorGroup;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\TicketEmail;
use App\Models\User;
use App\Support\Html;
use App\Support\Locales;
use App\Support\MailDarkMode;
use App\Support\MailHtml;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use TijsVerkoyen\CssToInlineStyles\CssToInlineStyles;

/**
 * Actiebeheer: gebeurtenissen (aanmaken/wijzigen/kaartdatum + voorwaarden) voeren e-mailacties uit.
 * Sjablonen gebruiken velden tussen blokhaken: [Meldingnummer], [Naam_aanmelder], …
 */
class ActionService
{
    /** Velden voor in sjablonen (naam → omschrijving, Engelse brontekst; vertaald via placeholders()). */
    public const PLACEHOLDERS = [
        'Meldingnummer' => 'Number of the ticket',
        'Korte_omschrijving' => 'Brief description',
        'Naam_aanmelder' => 'Name of the requester',
        'Voornaam_aanmelder' => 'First name of the requester',
        'Volledige_naam_aanmelder' => 'Name of the requester in normal order, e.g. Jos Alblas (for the salutation)',
        'E-mail_aanmelder' => 'Email address of the requester',
        'Organisatie_aanmelder' => 'Organisation of the requester',
        'Status' => 'Status',
        'Prioriteit' => 'Priority',
        'Streefdatum' => 'Target date',
        'Behandelaarsgroep' => 'Operator group',
        'Behandelaar' => 'Operator name',
        'Voornaam_behandelaar' => 'Operator first name (without an operator: whoever sends the email)',
        'E-mail_behandelaar' => 'Operator email address',
        'Categorie' => 'Category',
        'Subcategorie' => 'Subcategory',
        'Telefoon_aanmelder' => 'Phone number of the requester',
        'Vestiging_aanmelder' => 'Site of the requester',
        'Urgentie' => 'Urgency',
        'Impact' => 'Impact',
        'Soort_melding' => 'Ticket type',
        'Soort_binnenkomst' => 'Entry type (portal, email, phone, …)',
        'Object' => 'Object (asset) on the ticket: ID and name',
        'Aangemaakt_door' => 'Who created the ticket (operator, or the requester via portal/email)',
        'Gewijzigd_door' => 'Who last changed the ticket',
        'Aanmelddatum' => 'Date and time the ticket was logged',
        'Verzoek' => 'Request (text from the requester)',
        'Laatste_actie' => 'Last action visible to the requester',
        'Laatste_actie_intern' => 'Last action or reply, even if only visible to operators',
        'Link_melding' => 'Link to the ticket (operators)',
        'Link_portaal' => 'Link to the ticket in the self-service portal (requesters)',
        'Omgeving' => 'Name of the environment',
        'Datum_gereed' => 'Date the ticket was resolved',
        'Feedback_sterren' => 'Feedback: 5 clickable stars (opens the feedback page, no login needed)',
        'Feedback_link' => 'Feedback: link to the feedback page',
    ];

    /**
     * PLACEHOLDERS met vertaalde omschrijving (de veldnamen zelf blijven zoals ze in sjablonen staan).
     *
     * @return array<string, string>
     */
    public static function placeholders(): array
    {
        return array_map(fn (string $label) => __($label), self::PLACEHOLDERS);
    }

    /** Kenmerken voor voorwaarden: sleutel → [label, kolom, soort, opzoeklijst]. */
    public static function conditionFields(): array
    {
        return [
            'status' => ['label' => __('Status'), 'column' => 'status_id', 'type' => 'lookup', 'list' => 'statuses'],
            'priority' => ['label' => __('Priority'), 'column' => 'priority_id', 'type' => 'lookup', 'list' => 'priorities'],
            'urgency' => ['label' => __('Urgency'), 'column' => 'urgency_id', 'type' => 'lookup', 'list' => 'urgencies'],
            'impact' => ['label' => __('Impact'), 'column' => 'impact_id', 'type' => 'lookup', 'list' => 'impacts'],
            'ticket_type' => ['label' => __('Ticket type'), 'column' => 'ticket_type_id', 'type' => 'lookup', 'list' => 'ticket_types'],
            'entry_type' => ['label' => __('Entry type'), 'column' => 'entry_type_id', 'type' => 'lookup', 'list' => 'entry_types'],
            'category' => ['label' => __('Category'), 'column' => 'category_id', 'type' => 'category'],
            'operator_group' => ['label' => __('Operator group'), 'column' => 'operator_group_id', 'type' => 'group'],
            'operator' => ['label' => __('Operator'), 'column' => 'operator_id', 'type' => 'user'],
            'completed' => ['label' => __('Resolved'), 'column' => 'completed_at', 'type' => 'bool'],
            'closed' => ['label' => __('Closed'), 'column' => 'closed_at', 'type' => 'bool'],
            'major' => ['label' => __('Major incident'), 'column' => 'is_major', 'type' => 'bool'],
            'linked_major' => ['label' => __('Linked to major incident'), 'column' => 'major_ticket_id', 'type' => 'bool'],
            'line' => ['label' => __('Line'), 'column' => 'line', 'type' => 'line'],
        ];
    }

    /** Vergelijkingen in voorwaarden (Engelse brontekst; vertaald via operators()). */
    public const OPERATORS = [
        'is' => 'is equal to', 'is_not' => 'is not equal to', 'changed' => 'has changed', 'changed_to' => 'has changed to', 'not_changed_to' => 'has not changed to',
        'set' => 'is filled in', 'empty' => 'is empty',
    ];

    /** @return array<string, string> OPERATORS vertaald */
    public static function operators(): array
    {
        return array_map(fn (string $label) => __($label), self::OPERATORS);
    }

    /** Opties per kenmerk (voor de voorwaarden-editor). */
    public static function conditionOptions(): array
    {
        $out = [];
        foreach (self::conditionFields() as $key => $f) {
            $out[$key] = match ($f['type']) {
                'lookup' => LookupValue::query()->list($f['list'])->get(['id', 'name'])->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->all(),
                'category' => Category::query()->whereNull('parent_id')->orderBy('name')->get(['id', 'name'])->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->all(),
                'group' => OperatorGroup::query()->active()->orderBy('name')->get(['id', 'name'])->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->all(),
                'bool' => [['value' => '1', 'label' => __('True')], ['value' => '0', 'label' => __('False')]],
                'line' => [['value' => '1', 'label' => __('First-line')], ['value' => '2', 'label' => __('Second-line')]],
                default => [],
            };
        }

        return $out;
    }

    /* ------------------------------------------------------------------ Gebeurtenissen */

    /** Na opslaan van een melding: passende gebeurtenissen uitvoeren. */
    public function ticketSaved(Ticket $ticket, bool $isNew, array $before, ?User $user): void
    {
        // Nieuwe melding die meteen gereed of afgemeld is (bv. telefonisch opgelost): ook Gereedmelden/Afmelden
        $triggers = $isNew ? ['created', ...$this->milestones($ticket, [])] : ['updated', ...$this->milestones($ticket, $before)];
        $events = ActionEvent::query()->whereNull('archived_at')->where('active', true)->where('subject', 'ticket')->whereIn('trigger', $triggers)->with('actions')->get()
            ->filter(fn (ActionEvent $e) => in_array($ticket->line, array_map('intval', $e->lines ?? [1, 2]), true));
        foreach ($events as $event) {
            if ($this->matches($event, $ticket, $isNew ? [] : $before, $isNew)) {
                $this->run($event, $ticket, $user, $isNew ? [] : $before, $isNew);
            }
        }
    }

    /** Reactie van de aanmelder (portaal of e-mail) zonder andere wijziging: gebeurtenissen "Wijzigen melding" (direct, geen behandelaar). */
    public function callerReacted(Ticket $ticket): void
    {
        $this->ticketSaved($ticket, false, $ticket->getAttributes(), null);
    }

    /**
     * Mijlpalen bij een wijziging: escaleren (1e → 2e lijn), gereedmelden, afmelden, heropenen (gereed → weer open).
     *
     * @return list<string>
     */
    protected function milestones(Ticket $t, array $before): array
    {
        $was = fn (string $k) => filled($before[$k] ?? null);
        $is = fn (string $k) => filled($t->getAttributes()[$k] ?? null);

        return array_values(array_filter([
            (int) ($before['line'] ?? $t->line) === 1 && (int) $t->line === 2 ? 'escalated' : null,
            ! $was('completed_at') && $is('completed_at') ? 'completed' : null,
            ! $was('closed_at') && $is('closed_at') ? 'closed' : null,
            ($was('completed_at') && ! $is('completed_at')) || ($was('closed_at') && ! $is('closed_at')) ? 'reopened' : null,
        ]));
    }

    /** Voorwaarden (EN/OF) op een melding: van een gebeurtenis of van één gekoppelde mailactie. */
    public function conditionsMatch(array $conditions, string $match, Ticket $ticket, array $before, bool $isNew): bool
    {
        $conds = collect($conditions)->filter(fn ($c) => isset(self::conditionFields()[$c['field'] ?? '']));
        if ($conds->isEmpty()) {
            return true;
        }
        $results = $conds->map(fn ($c) => $this->check($c, $ticket, $before, $isNew));

        return $match === 'any' ? $results->contains(true) : ! $results->contains(false);
    }

    /** Leesbare samenvatting van voorwaarden, bv. "Prioriteit is gelijk aan P1 Kritiek of Prioriteit is gelijk aan P2 Hoog". */
    public static function conditionSummary(array $conditions, string $match): string
    {
        $fields = self::conditionFields();
        $options = self::conditionOptions();
        $operators = self::operators();

        return collect($conditions)->filter(fn ($c) => isset($fields[$c['field'] ?? '']))->map(function ($c) use ($fields, $options, $operators) {
            $value = collect($options[$c['field']] ?? [])->firstWhere('value', (string) ($c['value'] ?? ''))['label'] ?? ($c['value'] ?? '');

            return trim($fields[$c['field']]['label'].' '.($operators[$c['op'] ?? 'is'] ?? '').' '.(in_array($c['op'] ?? 'is', ['changed', 'set', 'empty'], true) ? '' : $value));
        })->implode(' '.($match === 'any' ? __('or') : __('and')).' ');
    }

    /** Kaartdatum-gebeurtenissen (elke 5 minuten via de planner): bv. "7 dagen na gereed". */
    public function runDateEvents(): int
    {
        $count = 0;
        $events = ActionEvent::query()->whereNull('archived_at')->where('active', true)->where('trigger', 'date')->whereNotNull('date_field')->with('actions')->get();
        foreach ($events as $event) {
            if (! array_key_exists($event->date_field, ActionEvent::DATE_FIELDS)) {
                continue;
            }
            $due = now()->subDays($event->date_offset);
            $tickets = Ticket::query()->whereNull('archived_at')
                ->whereIn('line', array_map('intval', $event->lines ?? [1, 2]))
                ->whereNotNull($event->date_field)->where($event->date_field, '<=', $due)
                ->where($event->date_field, '>=', $due->copy()->subDays(30)) // niet met terugwerkende kracht de hele historie
                // en niet voor kaarten die al "aan de beurt" waren voordat de gebeurtenis werd aangemaakt of (opnieuw) aangezet
                ->where($event->date_field, '>=', $event->updated_at->copy()->subDays($event->date_offset)->subMinutes(10))
                ->whereNotExists(fn ($q) => $q->from('action_event_runs')->whereColumn('action_event_runs.ticket_id', 'tickets.id')->where('action_event_id', $event->id))
                ->limit(500)->get();
            foreach ($tickets as $t) {
                DB::table('action_event_runs')->insertOrIgnore(['action_event_id' => $event->id, 'ticket_id' => $t->id, 'ran_at' => now()]);
                if ($this->matches($event, $t, [], false)) {
                    $this->run($event, $t, null);
                    $count++;
                }
            }
        }

        return $count;
    }

    public function matches(ActionEvent $event, Ticket $ticket, array $before, bool $isNew): bool
    {
        return $this->conditionsMatch($event->conditions ?? [], (string) $event->match, $ticket, $before, $isNew);
    }

    protected function check(array $c, Ticket $ticket, array $before, bool $isNew): bool
    {
        $f = self::conditionFields()[$c['field']];
        $now = $this->norm($f, $ticket->getAttributes()[$f['column']] ?? null);
        $was = $this->norm($f, $before[$f['column']] ?? null);
        $value = (string) ($c['value'] ?? '');
        $changed = ! $isNew && $now !== $was;

        return match ($c['op'] ?? 'is') {
            'is' => $now === $value,
            'is_not' => $now !== $value,
            'changed' => $changed,
            'changed_to' => ($changed || $isNew) && $now === $value,
            // Tegenhanger: bv. "Melding bijgewerkt" niet als een andere gebeurtenis al mailt bij de overgang naar die status
            'not_changed_to' => ! (($changed || $isNew) && $now === $value),
            'set' => $now !== '' && $now !== '0',
            'empty' => $now === '' || $now === '0',
            default => false,
        };
    }

    protected function norm(array $f, mixed $v): string
    {
        if ($f['type'] === 'bool') {
            return filled($v) && $v !== false && $v !== '0' && $v !== 0 ? '1' : '0';
        }

        return $v === null ? '' : (string) $v;
    }

    /** Tijdelijk geen gebeurtenismails (bv. afmeldmagiër met één zelf opgestelde gereedmelding voor iedereen). */
    public static bool $muted = false;

    /** Tijdelijk niet eerst tonen maar direct versturen (bv. veel meldingen tegelijk). */
    public static bool $noReview = false;

    /** Tijdelijk geen mail aan de aanmelder (bv. melding uit een automatische mail: geen bevestiging, voorkomt mail-lussen). */
    public static bool $skipCaller = false;

    protected function run(ActionEvent $event, Ticket $ticket, ?User $user, array $before = [], bool $isNew = false): void
    {
        if (self::$muted) {
            return;
        }
        $values = null;
        foreach ($event->actions as $action) {
            // ALS-voorwaarde van deze koppeling (bv. alleen bij prioriteit P1/P2)
            $linkConds = $action->pivot?->conditions;
            $linkConds = is_string($linkConds) ? (json_decode($linkConds, true) ?: []) : ($linkConds ?? []);
            if (! $this->conditionsMatch($linkConds, (string) ($action->pivot?->match ?? 'all'), $ticket, $before, $isNew)) {
                continue;
            }
            if (self::$skipCaller && $action->forCaller()) {
                continue;
            }
            if ($action->active && ! $action->archived_at && in_array($ticket->line, array_map('intval', $action->lines ?? [1, 2]), true)) {
                $values ??= $this->values($ticket);
                $recipients = $this->recipients($action, $ticket, $values);
                // Interne mail (sjabloon zonder [E-mail_aanmelder], bv. melding aan de servicedesk): niet aan degene die het zelf deed.
                // Op het sjabloon, niet op het adres: is de behandelaar zelf de aanmelder, dan blijft de mail aan hem toch intern.
                $internal = $recipients !== [] && ! $action->forCaller();
                if ($internal && $user && array_diff($recipients, [mb_strtolower((string) $user->email)]) === []) {
                    continue;
                }
                // Per koppeling instelbaar: door een behandelaar (tabblad / eerst vragen / direct / niet) en automatisch
                // (portaal, mailimport, planner: direct / niet). Bewust in bulk (afmeldmagiër) gaat altijd direct.
                $defaults = $action->defaultLinkModes();
                $mode = $user ? ($action->pivot?->operator_mode ?: $defaults['operator_mode']) : ($action->pivot?->auto_mode ?: $defaults['auto_mode']);
                if ($mode === 'skip') {
                    continue;
                }
                if ($user && in_array($mode, ['review', 'ask'], true) && ! self::$noReview && request()->hasSession()) {
                    request()->session()->push('mail_review', ['ticket_id' => $ticket->id, 'action_id' => $action->id, 'event' => $event->name,
                        'ask' => $mode === 'ask', 'name' => $action->name, 'number' => $ticket->number]);

                    continue;
                }
                $this->send($ticket, [
                    'to' => $action->to, 'cc' => $action->cc, 'subject' => $action->subject, 'body' => $action->body, 'format' => $action->format, 'from' => $action->from_address,
                ], $user, $action, __('Trigger: :name', ['name' => $event->name]));
            }
        }
    }

    /** E-mailactie "meldingsbevestiging": gekoppeld aan een gebeurtenis Aanmaken melding en gericht aan de aanmelder. */
    public static function confirmationAction(int $line): ?MailAction
    {
        return MailAction::query()->whereNull('archived_at')->where('active', true)->where('to', 'like', '%[E-mail_aanmelder]%')
            ->whereHas('events', fn ($q) => $q->whereNull('archived_at')->where('subject', 'ticket')->where('trigger', 'created'))
            ->orderBy('id')->get()->first(fn (MailAction $a) => in_array($line, array_map('intval', $a->lines ?? [1, 2]), true));
    }

    /** Voornaam van een behandelaar: van de persoonskaart, anders uit de naam. */
    public static function firstName(mixed $u): string
    {
        // Alleen behandelaars: in de selfserviceportal is de ingelogde gebruiker een persoon (de aanmelder)
        if (! $u instanceof User) {
            return '';
        }

        return trim((string) $u->person?->first_name) ?: self::firstNameOf((string) $u->name);
    }

    /** "Jos Alblas" / "Jan van Dijk": voornaam, tussenvoegsel, achternaam; zonder persoonskaart "Achternaam, Voornaam" omgedraaid. */
    public static function fullName(Ticket $t): string
    {
        if ($p = $t->caller) {
            $full = trim(preg_replace('/\s+/', ' ', "{$p->first_name} {$p->name_prefix} {$p->last_name}"));
            if ($full !== '') {
                return $full;
            }
        }
        $name = trim((string) $t->callerDisplayName());
        // Alleen een mailadres bekend (onbekende afzender): geen naam in de aanhef ("Beste," in plaats van "Beste info@…,")
        if (str_contains($name, '@')) {
            return '';
        }
        if (str_contains($name, ',')) {
            [$last, $first] = array_map('trim', explode(',', $name, 2));

            return trim("{$first} {$last}");
        }

        return $name;
    }

    /** Voornaam uit een naam: "Achternaam, Voornaam" → Voornaam, anders het eerste woord (e-mailadres: leeg). */
    public static function firstNameOf(string $name): string
    {
        $name = trim($name);
        if ($name === '' || str_contains($name, '@')) {
            return '';
        }

        return str_contains($name, ',') ? trim(explode(' ', trim(explode(',', $name, 2)[1]))[0]) : (string) strtok($name, ' ');
    }

    /** @return list<string> ontvangers (aan + cc), kleine letters */
    protected function recipients(MailAction $action, Ticket $ticket, array $values): array
    {
        return collect(preg_split('/[,;\s]+/', $this->render($action->to.' '.$action->cc, $ticket, false, $values)))
            ->map(fn ($a) => mb_strtolower(trim($a)))->filter(fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL))->unique()->values()->all();
    }

    /* ------------------------------------------------------------------ Versturen */

    /** @return array<string, string> veld → waarde (tekst) */
    public function values(Ticket $t): array
    {
        $t->loadMissing(['caller.organisation', 'caller.location', 'callerOrganisation', 'callerLocation', 'status', 'priority', 'urgency', 'impact', 'ticketType', 'entryType',
            'operatorGroup', 'operator.person', 'category', 'subcategory', 'asset', 'objectValue', 'createdBy', 'updatedBy']);
        $request = $t->actions()->where('type', 'request')->oldest('id')->value('body');
        $last = $t->actions()->reorder()->where('type', 'action')->where('visible_to_caller', true)->latest('id')->value('body');
        $lastAny = $t->actions()->reorder()->where('type', 'action')->latest('id')->first();
        $lastAnyBody = $lastAny ? ($lastAny->visible_to_caller ? '' : '<p><em>'.e(__('(only visible to operators)')).'</em></p>').$lastAny->body : '';
        $object = $t->asset ? trim($t->asset->number.' '.($t->asset->data['naam'] ?? $t->asset->summary ?? '')) : (string) $t->objectValue?->name;
        // Zonder behandelaar als maker: de aanmelder zelf (portaal of e-mail)
        $createdBy = $t->createdBy?->name ?? trim($t->callerDisplayName().($t->entryType?->name ? ' (via '.mb_strtolower($t->entryType->name).')' : ''));

        return [
            'Meldingnummer' => (string) $t->number,
            'Korte_omschrijving' => (string) $t->subject,
            'Naam_aanmelder' => (string) $t->callerDisplayName(),
            'Voornaam_aanmelder' => trim((string) $t->caller?->first_name) ?: self::firstNameOf((string) $t->callerDisplayName()),
            'Volledige_naam_aanmelder' => self::fullName($t),
            'E-mail_aanmelder' => (string) ($t->caller?->email ?? $t->caller_email),
            'Organisatie_aanmelder' => (string) ($t->caller?->organisation?->name ?? $t->callerOrganisation?->name),
            'Status' => (string) $t->status?->name,
            'Prioriteit' => (string) $t->priority?->name,
            'Streefdatum' => (string) $t->deadline_at?->format('d-m-Y H:i'),
            'Behandelaarsgroep' => (string) $t->operatorGroup?->name,
            'Behandelaar' => (string) $t->operator?->name,
            'E-mail_behandelaar' => (string) $t->operator?->email,
            'Voornaam_behandelaar' => self::firstName($t->operator ?? auth()->user()),
            'Categorie' => (string) $t->category?->name,
            'Subcategorie' => (string) $t->subcategory?->name,
            'Telefoon_aanmelder' => (string) ($t->caller_phone ?: ($t->caller?->phone ?: $t->caller?->mobile)),
            'Vestiging_aanmelder' => (string) ($t->callerLocation?->name ?? $t->caller?->location?->name),
            'Urgentie' => (string) $t->urgency?->name,
            'Impact' => (string) $t->impact?->name,
            'Soort_melding' => (string) $t->ticketType?->name,
            'Soort_binnenkomst' => (string) $t->entryType?->name,
            'Object' => $object,
            'Aangemaakt_door' => (string) $createdBy,
            'Gewijzigd_door' => (string) ($t->updatedBy?->name ?? $t->callerDisplayName()),
            'Aanmelddatum' => (string) $t->created_at?->format('d-m-Y H:i'),
            '__Verzoek' => (string) $request,
            '__Laatste_actie' => (string) $last,
            '__Laatste_actie_intern' => (string) $lastAnyBody,
            'Link_melding' => tenant() ? tenant()->url('/meldingen/'.$t->id) : url('/meldingen/'.$t->id),
            'Link_portaal' => tenant() ? tenant()->url('/portaal/meldingen/'.$t->id) : url('/portaal/meldingen/'.$t->id),
            'Omgeving' => (string) (tenant('name') ?? config('app.name')),
            'Datum_gereed' => $t->completed_at?->format('d-m-Y') ?? '',
        ];
    }

    /** Sjabloon invullen. $html = tekst ontsnappen (behalve verzoek/actie, die al veilige HTML zijn). */
    public function render(string $template, Ticket $t, bool $html, ?array $values = null): string
    {
        $values ??= $this->values($t);

        return preg_replace_callback('/\[([A-Za-z_\-]+)\]/u', function ($m) use ($values, $html) {
            $key = $m[1];
            if ($key === 'Feedback_sterren' && isset($values['__Feedback_sterren'])) {
                return $html ? FeedbackService::MARKER : __('Give your rating via: :link', ['link' => $values['Feedback_link'] ?? '']);
            }
            if (in_array($key, ['Verzoek', 'Laatste_actie', 'Laatste_actie_intern'], true)) {
                $raw = $values['__'.$key] ?? '';
                // Naar de aanmelder: @-vermelding alleen als voornaam, zonder link
                if ($key !== 'Laatste_actie_intern') {
                    $raw = Html::plainMentions((string) $raw);
                }
                // Lege regels uit de mail van de aanmelder (Outlook zet er veel) niet overnemen: alinea's hebben al ruimte
                $raw = preg_replace('#<p[^>]*>(?:\s|&nbsp;|&\#160;|\x{00A0}|<br\s*/?>)*</p>#iu', '', (string) $raw) ?? (string) $raw;

                return $html ? $raw : trim(html_entity_decode(strip_tags($raw)));
            }
            if (! array_key_exists($key, $values)) {
                return $m[0];
            }

            return $html ? e($values[$key]) : $values[$key];
        }, $template) ?? $template;
    }

    /**
     * Mail versturen bij een melding en vastleggen (Bijlagen → E-mailberichten + regel in de tijdlijn).
     *
     * @param  array{to: string, cc?: ?string, subject: string, body: string, format?: ?string, from?: ?string}  $mail
     */
    public function send(Ticket $ticket, array $mail, ?User $user, ?MailAction $action = null, ?string $reason = null): TicketEmail
    {
        // Taal van de mail: van de aanmelder als de mail aan hem gaat, anders de hoofdtaal van de organisatie.
        // Geldt voor de vaste teksten (opmaak, "alleen zichtbaar voor behandelaars"); het sjabloon zelf is gegevens.
        $callerEmail = mb_strtolower((string) ($ticket->caller?->email ?? $ticket->caller_email));
        $forCaller = str_contains((string) $mail['to'], '[E-mail_aanmelder]') || ($callerEmail !== '' && str_contains(mb_strtolower((string) $mail['to']), $callerEmail));
        $mailLocale = $forCaller ? Locales::forPerson($ticket->caller) : Locales::default();

        [$to, $cc, $subject, $format, $body, $document] = App::withLocale($mailLocale, function () use ($ticket, $mail) {
            $values = $this->values($ticket);
            if (str_contains($mail['body'].' '.$mail['subject'], '[Feedback_')) {
                $values = FeedbackService::addValues($ticket, $values);
            }
            $addresses = fn (?string $s) => collect(preg_split('/[,;\s]+/', $this->render((string) $s, $ticket, false, $values)))
                ->map(fn ($a) => trim($a))->filter(fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL))->unique()->values()->all();
            $subject = Str::limit(trim(preg_replace('/\s+/', ' ', $this->render($mail['subject'], $ticket, false, $values))), 250, '');
            $format = ($mail['format'] ?? 'editor') === 'html' ? 'html' : 'editor';
            $body = $this->body($format, $mail['body'], $ticket, $values);
            $document = self::finalize($format === 'html' ? $body : $this->layout($body, $ticket, $values));

            return [$addresses($mail['to']), $addresses($mail['cc'] ?? null), $subject, $format, $body, $document];
        });

        $record = $ticket->emails()->create([
            'direction' => 'out', 'from' => ($mail['from'] ?? null) ?: null, 'to' => implode(', ', $to), 'cc' => $cc ? implode(', ', $cc) : null,
            'subject' => $subject, 'format' => $format, 'body' => $body, 'mail_action_id' => $action?->id, 'sent_by' => $user?->id, 'status' => 'sent',
        ]);

        if (! $to) {
            $record->update(['status' => 'failed', 'error' => __('No (valid) email address for the recipient.')]);
        } else {
            try {
                $sent = Mail::html($document, function ($m) use ($to, $cc, $subject, $mail) {
                    $m->to($to)->subject($subject);
                    foreach ($mail['attachments'] ?? [] as $a) {
                        if ($a->path && Storage::disk('local')->exists($a->path)) {
                            $m->attach(Storage::disk('local')->path($a->path), ['as' => $a->name, 'mime' => $a->mime]);
                        }
                    }
                    if ($cc) {
                        $m->cc($cc);
                    }
                    if (! empty($mail['from'])) {
                        $m->from($mail['from']);
                    }
                });
                if ($sent === null) {
                    $record->update(['status' => 'blocked', 'error' => __('Not sent because of the email restrictions of this environment.')]);
                }
            } catch (Throwable $e) {
                Log::warning('Mail bij melding niet verstuurd: '.$e->getMessage());
                $record->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 500)]);
                // Direct in beeld bij de behandelaar (na opslaan)
                if (app()->bound('request') && request()->hasSession()) {
                    session()->flash('notice', ['title' => __('Email not sent'), 'message' => self::failureHelp($e->getMessage(), implode(', ', $to), $action?->name)]);
                }
            }
        }

        // Korte regel in de tijdlijn ("'Gereedmelding → Aanmelder' verzonden naar aanmelder"); de mail zelf staat onder E-mailberichten
        // (opgeslagen tekst: in de taal van wie de mail verstuurt, zoals de rest van de tijdlijn)
        $what = $action ? "'{$action->name}'" : __("Email ':subject'", ['subject' => Str::limit($subject, 60)]);
        $to = $record->to ?: __('unknown');
        $who = $callerEmail !== '' && mb_strtolower($to) === $callerEmail ? __('requester (:email)', ['email' => $to]) : $to;
        $params = ['what' => $what, 'who' => $who];
        $ticket->actions()->create([
            'type' => 'system', 'visible_to_caller' => false, 'author_id' => $user?->id,
            'body' => match ($record->status) {
                'sent' => __(':what sent to :who', $params), 'blocked' => __(':what blocked for :who', $params), default => __(':what not sent to :who', $params),
            },
        ]);

        return $record;
    }

    /** Uitleg bij een mislukte mail: wat er misging en wat je kunt doen. */
    public static function failureHelp(string $error, string $to, ?string $what = null): string
    {
        $params = ['what' => (string) $what, 'to' => $to, 'reason' => Str::limit($error, 300)];
        if (in_array($error, [UnconfiguredTransport::MESSAGE, __(UnconfiguredTransport::MESSAGE)], true)) {
            return $what
                ? __("':what' to :to was not sent: no mail server has been set up yet.\n\nSet one up under Settings → Email settings and send the email again (via Mail to customer, Ctrl+M).", $params)
                : __("The email to :to was not sent: no mail server has been set up yet.\n\nSet one up under Settings → Email settings and send the email again (via Mail to customer, Ctrl+M).", $params);
        }

        return $what
            ? __("':what' to :to was not sent.\n\nReason: :reason\n\nCheck the email address and the mail settings and send the email again. The email is listed as not sent under Attachments → Email messages.", $params)
            : __("The email to :to was not sent.\n\nReason: :reason\n\nCheck the email address and the mail settings and send the email again. The email is listed as not sent under Attachments → Email messages.", $params);
    }

    /** Inhoud invullen en veilig maken: opgemaakte tekst (fragment) of volledig eigen HTML-document. */
    public function body(string $format, string $template, Ticket $t, ?array $values = null): string
    {
        $rendered = $this->render($template, $t, true, $values);
        $clean = $format === 'html' ? MailHtml::clean($rendered) : Html::clean($rendered);

        // Feedbacksterren na het opschonen invoegen (tabel met opmaak voor mailprogramma's)
        return isset($values['__Feedback_sterren']) ? str_replace(FeedbackService::MARKER, $values['__Feedback_sterren'], $clean) : $clean;
    }

    /** Het document zoals de ontvanger het krijgt (voor het voorbeeld). */
    public function document(string $format, string $template, Ticket $t, ?array $values = null): string
    {
        $values ??= $this->values($t);
        // Voorbeeld: sterren tonen zonder een echte feedbacklink aan te maken
        if (str_contains($template, '[Feedback_')) {
            $values = FeedbackService::addValues($t, $values, preview: true);
        }
        $body = $this->body($format, $template, $t, $values);

        return self::finalize($format === 'html' ? $body : $this->layout($body, $t, $values));
    }

    /**
     * Klaar voor verzending: CSS uit <style> ook inline zetten (Outlook classic/Word-engine en Gmail negeren veel
     * van <style>); de <style>-blokken blijven staan voor clients die ze wel lezen (bv. @media).
     */
    public static function finalize(string $html): string
    {
        // Aanhef zonder naam: "Beste ," → "Beste,"
        $html = preg_replace('/\b(Beste|Hallo|Hoi|Dag|Geachte|Dear|Hello|Hi)\s+,/u', '$1,', $html) ?? $html;
        // Lege regel uit de editor (<p></p>) is in mailprogramma's 0 hoog: één regel hoog maken, zoals in TicketFox
        $html = preg_replace('#<p([^>]*)>\s*(<br\s*/?>)?\s*</p>#i', '<p$1>&nbsp;</p>', $html) ?? $html;
        try {
            $out = (new CssToInlineStyles)->convert($html);
        } catch (Throwable) {
            return $html;
        }

        // Donkere modus: eigen donkere kleuren i.p.v. omdraaien door het mailprogramma (na het inlinen, zodat de stijl blijft)
        $out = MailDarkMode::apply($out);

        // Outlook-conditionele commentaren en doctype behouden
        return str_starts_with(ltrim($out), '<!') ? $out : "<!doctype html>\n".$out;
    }

    /** Standaard huisstijl: eigen HTML-opmaak van de omgeving met [Inhoud], anders de eenvoudige TicketFox-opmaak. */
    public const LAYOUT_SETTING = 'mail.layout';

    public function layout(string $body, ?Ticket $t = null, ?array $values = null, ?string $layout = null): string
    {
        $layout ??= (string) Setting::get(self::LAYOUT_SETTING, '');
        $template = trim($layout) !== '' && str_contains($layout, '[Inhoud]') ? $layout : self::defaultLayout();
        $html = $t ? $this->render($template, $t, true, $values) : $template;

        return str_replace('[Inhoud]', $body, MailHtml::clean($html));
    }

    /** Het sjabloon voor mails (eigen huisstijl van de omgeving, anders de standaard) met [Inhoud]. */
    public static function template(): string
    {
        $layout = (string) Setting::get(self::LAYOUT_SETTING, '');

        return trim($layout) !== '' && str_contains($layout, '[Inhoud]') ? $layout : self::defaultLayout();
    }

    /**
     * Standaard mailtemplate van TicketFox: e-mailvriendelijk (tabellen + inline stijlen), huisstijlkleur van de
     * omgeving (gaat automatisch mee als die wijzigt), [Omgeving] bovenin en "Verstuurd met TicketFox" onderin.
     */
    public static function defaultLayout(string $content = '[Inhoud]'): string
    {
        $color = (string) (tenant('primary_color') ?: '#f26514');
        $color = preg_match('/^#[0-9a-f]{3,8}$/i', $color) ? $color : '#f26514';
        $logo = e(tenant() ? tenant()->url('/images/mail/ticketfox.png') : url('/images/mail/ticketfox.png'));
        // Segoe UI voorop: Outlook (Word-engine) valt anders terug op Times New Roman
        $font = "'Segoe UI',Helvetica,Arial,sans-serif";
        // Vaste teksten in de huidige taal (bij versturen: die van de ontvanger)
        $lang = e(app()->getLocale());
        $ticketLine = __('Ticket <strong style="color:#374151;">[Meldingnummer]</strong> &middot; [Korte_omschrijving]');
        $sentWith = e(__('Sent with'));

        return <<<HTML
<!doctype html>
<html lang="{$lang}" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="x-apple-disable-message-reformatting">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title>[Korte_omschrijving]</title>
  <!--[if mso]>
  <noscript><xml><o:OfficeDocumentSettings><o:AllowPNG/><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript>
  <style>table, td, p, li, h2, h3, a, span { font-family: 'Segoe UI', Arial, sans-serif !important; }</style>
  <![endif]-->
  <style>
    table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; border-collapse: collapse; }
    img { -ms-interpolation-mode: bicubic; border: 0; outline: none; text-decoration: none; }
    a { color: {$color}; }
    .tf-content p, .tf-content li { font-family: {$font}; font-size: 15px; line-height: 1.6; color: #1f2937; }
    .tf-content p { margin: 0; }
    .tf-content p:last-child { margin-bottom: 0; }
    .tf-content h2 { margin: 0 0 14px; font-size: 19px; line-height: 1.35; color: #0b1f2e; }
    .tf-content h3 { margin: 0 0 10px; font-size: 16px; color: #0b1f2e; }
    .tf-content blockquote { margin: 0 0 14px; padding: 2px 0 2px 14px; border-left: 3px solid #e5e7eb; color: #4b5563; }
    .tf-content img { max-width: 100%; height: auto; }
    @media (max-width: 620px) { .tf-container { width: 100% !important; } .tf-pad { padding-left: 20px !important; padding-right: 20px !important; } }
  </style>
</head>
<body style="margin:0;padding:0;background:#f1f3f5;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;" bgcolor="#f1f3f5">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f1f3f5" style="background:#f1f3f5;">
    <tr>
      <td align="center" style="padding:32px 12px 24px;">
        <table role="presentation" class="tf-container" width="600" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="width:600px;max-width:600px;background:#ffffff;border:1px solid #e3e6ea;border-radius:8px;overflow:hidden;font-family:{$font};">
          <tr>
            <td height="5" bgcolor="{$color}" style="height:5px;line-height:5px;font-size:5px;mso-line-height-rule:exactly;background:{$color};">&nbsp;</td>
          </tr>
          <tr>
            <td class="tf-pad" style="padding:22px 36px 18px;border-bottom:1px solid #eef0f2;font-family:{$font};font-size:17px;font-weight:700;color:#0b1f2e;">
              [Omgeving]
            </td>
          </tr>
          <tr>
            <td class="tf-pad tf-content" data-tf-content style="padding:28px 36px 30px;font-family:{$font};font-size:15px;line-height:1.6;color:#1f2937;">
              {$content}
            </td>
          </tr>
          <tr>
            <td class="tf-pad" bgcolor="#f8f9fa" style="padding:14px 36px;font-family:{$font};background:#f8f9fa;border-top:1px solid #eef0f2;font-size:12px;line-height:1.5;color:#6b7280;">
              {$ticketLine}
            </td>
          </tr>
        </table>
        <table role="presentation" class="tf-container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;font-family:{$font};">
          <tr>
            <td align="center" style="padding:20px 12px 4px;font-size:11px;line-height:1.5;color:#9ca3af;">
              {$sentWith}<br>
              <img src="{$logo}" width="124" height="28" alt="TicketFox" style="display:inline-block;margin-top:6px;border:0;width:124px;height:28px;">
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }
}
