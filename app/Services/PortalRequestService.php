<?php

namespace App\Services;

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\PortalController;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\PortalApproval;
use App\Models\PortalForm;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Locales;
use App\Support\OriginalRequestPdf;
use App\Support\Terminology;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Aanvragen uit de selfserviceportal: formulieren indienen (melding of eenvoudige wijziging), wie een manager mag zien
 * (zijn mensen, per vestiging en nooit buiten de eigen organisatie) en akkoordverzoeken (Goedkeuringen).
 */
class PortalRequestService
{
    public function __construct(protected TicketService $tickets, protected ChangeService $changes) {}

    /* ------------------------------------------------------------------ Wie ziet wie */

    /**
     * Personen waarvan deze persoon de aanvragen ziet als manager: zijn directe medewerkers (manager = hij) en, als hij
     * manager is, iedereen van zijn vestiging. Altijd binnen dezelfde organisatie.
     */
    public function teamQuery(Person $p): Builder
    {
        return Person::query()->active()->whereKeyNot($p->id)
            ->where(fn ($q) => $p->organisation_id ? $q->where('organisation_id', $p->organisation_id) : $q->whereNull('organisation_id'))
            ->where(fn ($q) => $q->where('manager_id', $p->id)
                ->when($p->is_manager && $p->location_id, fn ($x) => $x->orWhere('location_id', $p->location_id)));
    }

    public function isManager(Person $p): bool
    {
        return (bool) (PortalController::settings()['managers_see_team'] ?? true) && $this->teamQuery($p)->exists();
    }

    /**
     * Personen wiens aanvragen deze persoon ziet (inclusief zichzelf), volgens "'Mijn aanvragen' toont" op de persoonskaart
     * (eigen, afdeling, kostenplaats, organisatie, organisatie + dochters, alle), plus zijn team als manager.
     *
     * @return list<int>|null null = alle organisaties
     */
    public function visibleCallerIds(Person $p, bool $onlyMine = false): ?array
    {
        if ($onlyMine) {
            return [$p->id];
        }
        $s = PortalController::settings();
        $scope = $p->ssp_visibility_requests ?: 'own';
        if (($s['show_organisation_tickets'] ?? false) && $scope === 'own') {
            $scope = 'organisation';
        }
        if ($scope === 'all') {
            return null;
        }
        $org = fn ($q) => $p->organisation_id ? $q->where('organisation_id', $p->organisation_id) : $q->whereKey($p->id);
        $ids = collect([$p->id])->merge(match ($scope) {
            'department' => filled($p->department) ? $org(Person::query())->where('department', $p->department)->pluck('id') : [],
            'cost_centre' => filled($p->cost_centre) ? $org(Person::query())->where('cost_centre', $p->cost_centre)->pluck('id') : [],
            'organisation' => $org(Person::query())->pluck('id'),
            'organisation_tree' => $p->organisation_id ? Person::query()->whereIn('organisation_id', $this->organisationTree((int) $p->organisation_id))->pluck('id') : [],
            default => [],
        });
        if ($s['managers_see_team'] ?? true) {
            $ids = $ids->merge($this->teamQuery($p)->pluck('id'));
        }

        return $ids->map(fn ($i) => (int) $i)->unique()->values()->all();
    }

    /** Ziet deze persoon meer dan alleen zijn eigen aanvragen? (Schakelaar "Alleen mijn aanvragen tonen") */
    public function canWiden(Person $p): bool
    {
        $ids = $this->visibleCallerIds($p);

        return $ids === null || count($ids) > 1;
    }

    /** Organisatie met alle dochterorganisaties (onbeperkt diep, zonder lussen). @return list<int> */
    public function organisationTree(int $root): array
    {
        $all = [$root];
        $level = [$root];
        for ($i = 0; $i < 10 && $level; $i++) {
            $level = Organisation::query()->whereIn('parent_id', $level)->whereNotIn('id', $all)->pluck('id')->map(fn ($x) => (int) $x)->all();
            $all = [...$all, ...$level];
        }

        return $all;
    }

    /**
     * Akkoord nodig voor deze aanvraag? Niet als het formulier het niet vraagt, niet als de aanvrager zelf manager is
     * (instelling, standaard aan) en niet als er geen manager te vinden is.
     *
     * @return array{needed: bool, approver: ?Person, reason: ?string}
     */
    public function approvalPlan(Person $p, PortalForm $f): array
    {
        if (! $f->needs_approval) {
            return ['needed' => false, 'approver' => null, 'reason' => null];
        }
        if ((PortalController::settings()['managers_self_approve'] ?? true) && ($p->is_manager || $this->teamQuery($p)->exists())) {
            return ['needed' => false, 'approver' => null, 'reason' => 'manager'];
        }
        $approver = $this->approverFor($p);

        return ['needed' => (bool) $approver, 'approver' => $approver, 'reason' => $approver ? null : 'none'];
    }

    /** Wie geeft akkoord: de eigen manager, anders een manager van dezelfde vestiging (zelfde organisatie). */
    public function approverFor(Person $p): ?Person
    {
        $m = $p->manager_id ? Person::query()->active()->find($p->manager_id) : null;
        if ($m && $m->id !== $p->id && (int) $m->organisation_id === (int) $p->organisation_id && filled($m->email)) {
            return $m;
        }
        if (! $p->location_id) {
            return null;
        }

        return Person::query()->active()->whereKeyNot($p->id)->where('is_manager', true)->where('location_id', $p->location_id)
            ->where(fn ($q) => $p->organisation_id ? $q->where('organisation_id', $p->organisation_id) : $q->whereNull('organisation_id'))
            ->whereNotNull('email')->orderBy('last_name')->first();
    }

    /**
     * Objecten van deze persoon: aan hem of zijn vestiging toegewezen; met "'Mijn objecten' toont" Organisatie (+ dochters)
     * ook alles wat aan de organisatie, haar vestigingen of haar mensen is toegewezen.
     */
    public function assetsQuery(Person $p): Builder
    {
        $scope = $p->ssp_visibility_assets ?: 'own';
        $orgs = ! $p->organisation_id || $scope === 'own' ? [] : ($scope === 'organisation_tree' ? $this->organisationTree((int) $p->organisation_id) : [(int) $p->organisation_id]);

        return Asset::query()->whereNull('archived_at')->whereHas('assignments', fn ($a) => $a
            ->where(fn ($w) => $w->where('assignable_type', Person::class)->where('assignable_id', $p->id))
            ->when($p->location_id, fn ($q) => $q->orWhere(fn ($w) => $w->where('assignable_type', Location::class)->where('assignable_id', $p->location_id)))
            ->when($orgs, fn ($q) => $q
                ->orWhere(fn ($w) => $w->where('assignable_type', Organisation::class)->whereIn('assignable_id', $orgs))
                ->orWhere(fn ($w) => $w->where('assignable_type', Location::class)->whereIn('assignable_id', Location::query()->whereIn('organisation_id', $orgs)->select('id')))
                ->orWhere(fn ($w) => $w->where('assignable_type', Person::class)->whereIn('assignable_id', Person::query()->whereIn('organisation_id', $orgs)->select('id')))));
    }

    /**
     * Keuzes voor een objectveld in een formulier: eigen objecten (volgens 'Mijn objecten' van de persoon) of alle objecten
     * van de eigen organisatie (toegewezen aan de organisatie, een vestiging of een persoon ervan), eventueel alleen bepaalde middelsoorten.
     *
     * @param  array<string, mixed>  $field
     */
    public function fieldAssetsQuery(Person $p, array $field): Builder
    {
        $q = ($field['asset_scope'] ?? 'own') === 'organisation' && $p->organisation_id
            ? Asset::query()->whereNull('archived_at')->whereHas('assignments', fn ($a) => $a
                ->where(fn ($w) => $w->where('assignable_type', Person::class)->where('assignable_id', $p->id))
                ->orWhere(fn ($w) => $w->where('assignable_type', Organisation::class)->where('assignable_id', $p->organisation_id))
                ->orWhere(fn ($w) => $w->where('assignable_type', Location::class)->whereIn('assignable_id', Location::query()->where('organisation_id', $p->organisation_id)->select('id')))
                ->orWhere(fn ($w) => $w->where('assignable_type', Person::class)->whereIn('assignable_id', Person::query()->where('organisation_id', $p->organisation_id)->select('id'))))
            : $this->assetsQuery($p);

        return $q->when($field['asset_types'] ?? [], fn ($q, $types) => $q->whereIn('asset_type_id', $types))
            ->whereDoesntHave('type', fn ($t) => $t->where('portal_hidden', true));
    }

    /* ------------------------------------------------------------------ Formulier indienen */

    /** Validatieregels voor de antwoorden op dit formulier. */
    public function rules(PortalForm $f, array $answers = []): array
    {
        $rules = [];
        foreach ($f->fields ?? [] as $field) {
            if (in_array($field['type'], PortalForm::DISPLAY_TYPES, true) || ! PortalForm::fieldVisible($field, $answers)) {
                continue;
            }
            $key = 'answers.'.$field['key'];
            $req = ! empty($field['required']) ? 'required' : 'nullable';
            $rules[$key] = match ($field['type']) {
                'text' => [$req, 'string', 'max:255'],
                'textarea' => [$req, 'string', 'max:20000'],
                'date' => [$req, 'date'],
                // Rule::in zet keuzes tussen aanhalingstekens: een komma in een keuze ("Ja, maar …") mag
                'select', 'radio' => [$req, 'string', Rule::in($field['options'] ?? [])],
                'checkbox' => ! empty($field['required']) ? ['accepted'] : ['nullable', 'boolean'],
                'asset', 'person' => [$req, 'integer'],
                'file' => [$req, 'array', 'max:10'],
                'category' => [$req, 'string', 'regex:/^\d+(:\d+)?$/'],
                'ticket_type' => [$req, 'integer', Rule::exists('lookup_values', 'id')->where('list', 'ticket_types')->whereNull('archived_at')],
                'phone' => [$req, 'string', 'max:40'],
                default => ['nullable'],
            };
            if ($field['type'] === 'file') {
                $rules[$key.'.*'] = ['file', 'max:25600'];
            }
        }

        return $rules;
    }

    /** @return array<string, string> foutmeldingen in gewone taal */
    public function messages(PortalForm $f): array
    {
        $out = [];
        foreach ($f->fields ?? [] as $field) {
            $label = $field['label'] ?? __('This field');
            $out['answers.'.$field['key'].'.required'] = __('Fill in ":field".', ['field' => $label]);
            $out['answers.'.$field['key'].'.accepted'] = __('Tick ":field".', ['field' => $label]);
            $out['answers.'.$field['key'].'.in'] = __('Choose a valid value for ":field".', ['field' => $label]);
        }

        return $out;
    }

    /**
     * Formulier indienen → melding of eenvoudige wijziging (met eventueel eerst akkoord van de manager).
     *
     * @param  array<string, mixed>  $answers
     */
    public function submit(Person $p, PortalForm $f, array $answers): Ticket|Change
    {
        abort_if($f->result === 'link', 422);

        return DB::transaction(function () use ($p, $f, $answers) {
            $d = $f->defaults ?? [];
            [$html, $subject, $assetId, $emergency, $pairs, $set] = $this->render($p, $f, $answers);
            // Velden die de aanmelder koos (categorie, soort melding) gaan voor de vaste waarden van het formulier
            $d = array_merge($d, array_intersect_key($set, array_flip(['category_id', 'subcategory_id', 'ticket_type_id', 'urgency_id', 'impact_id'])));
            // Terugbelnummer: op de melding en bijgewerkt op de persoonskaart
            if (filled($set['phone'] ?? null) && $set['phone'] !== $p->phone) {
                $p->forceFill(['phone' => $set['phone']])->save();
            }
            $plan = $this->approvalPlan($p, $f);
            $approver = $plan['approver'];
            $waiting = $approver ? $this->waitingStatus($f->result === 'change' ? 'change_statuses' : 'statuses') : null;

            if ($f->result === 'change') {
                $card = $this->changes->save(new Change, array_filter([
                    'kind' => 'simple', 'subject' => Str::limit($subject, 250, ''), 'request' => $html, 'caller_id' => $p->id,
                    'change_type_id' => $d['change_type_id'] ?? null, 'category_id' => $d['category_id'] ?? null, 'subcategory_id' => $d['subcategory_id'] ?? null,
                    'operator_group_id' => $d['operator_group_id'] ?? null, 'coordinator_id' => $d['coordinator_id'] ?? null,
                    'template_id' => $d['change_template_id'] ?? null, 'asset_id' => $assetId, 'status_id' => $waiting,
                    'emergency' => $emergency ?: null,
                ], fn ($v) => $v !== null && $v !== ''), null);
            } else {
                $line = $f->result === 'ticket2' ? 2 : 1;
                $group = ($d['operator_group_id'] ?? null) ?: null;
                if (! $group && ! $this->tickets->defaultGroupFor($d['category_id'] ?? null, $d['subcategory_id'] ?? null, $line)) {
                    $s = PortalController::settings();
                    $group = ($s['operator_group_id'] ?? null) ?: OperatorGroup::query()->active()->get()->first(fn ($g) => $g->hasTask($line === 2 ? 'second_line' : 'first_line'))?->id;
                }
                $card = $this->tickets->save(new Ticket, array_filter([
                    'line' => $line, 'caller_id' => $p->id, 'subject' => Str::limit($subject, 250, ''), 'request' => $html,
                    'ticket_type_id' => $d['ticket_type_id'] ?? null, 'category_id' => $d['category_id'] ?? null, 'subcategory_id' => $d['subcategory_id'] ?? null,
                    'operator_group_id' => $group, 'impact_id' => $d['impact_id'] ?? null,
                    // Spoed aangevinkt → de urgentie die de hoogste prioriteit geeft (niet afhankelijk van de volgorde van de lijst)
                    'urgency_id' => $emergency ? (self::emergencyUrgency($d['impact_id'] ?? null) ?? ($d['urgency_id'] ?? null)) : ($d['urgency_id'] ?? null),
                    'asset_id' => $assetId, 'status_id' => $waiting, 'entry_type_id' => $this->entryType(),
                    'caller_phone' => $set['phone'] ?? null,
                ], fn ($v) => $v !== null && $v !== ''), null);
                $files = $this->storeFiles($card, $f, $answers);
                // Originele aanvraag als pdf (onderaan het verzoek)
                OriginalRequestPdf::attach($card, $p, $f->service?->name ? $f->service->name.' – '.$f->name : $f->name, $pairs, $files);
            }
            $card->forceFill(['portal_form_id' => $f->id])->save();

            if ($f->needs_approval) {
                // Regels in de tijdlijn en de autorisatie zijn voor behandelaars: in de hoofdtaal
                $locale = Locales::default();
                if ($plan['reason'] === 'manager') {
                    $this->log($card, __('Requested by a manager: no additional approval needed.', [], $locale));
                } elseif ($card instanceof Change && $approver) {
                    // Wijziging: akkoord als autorisatie-activiteit in de aanvraagfase, beslist door de leidinggevende in het portaal
                    $this->changes->saveActivity(new ChangeActivity(['change_id' => $card->id]), [
                        'subject' => __('Approval by line manager', [], $locale), 'kind' => 'authorization', 'phase' => 'request', 'approvers' => [['person_id' => $approver->id]],
                        'description' => '<p>'.e(__('Approval from :name via the self-service portal.', ['name' => $approver->display_name], $locale)).'</p>',
                    ], null);
                } else {
                    $this->requestApproval($card, $p, $f, $approver);
                }
            }

            return $card;
        });
    }

    /** Antwoorden → verzoek (nette tabel), korte omschrijving en object. @return array{0: string, 1: string, 2: ?int} */
    /**
     * Urgentie voor "Spoed" in een portaalformulier. Volgens de prioriteitenmatrix: de urgentie die (bij deze impact, of
     * bij welke impact dan ook) de hoogste prioriteit oplevert. Zonder matrix op naam (Kritiek, Spoed, Hoog, …), anders de eerste.
     */
    public static function emergencyUrgency(?int $impactId = null): ?int
    {
        $urgencies = LookupValue::query()->list('urgencies')->active()->orderBy('position')->pluck('id')->all();
        if (! $urgencies) {
            return null;
        }
        $matrix = Setting::get('tickets.priority_matrix', []) ?: [];
        $rank = LookupValue::query()->list('priorities')->orderBy('position')->pluck('id')->flip()->all(); // lager = hogere prioriteit
        // Score per urgentie: beste prioriteit, bij gelijke stand de gemiddeld hoogste prioriteit
        $best = null;
        $bestScore = [PHP_INT_MAX, PHP_INT_MAX];
        foreach ($urgencies as $u) {
            $row = (array) ($matrix[$u] ?? []);
            $cells = $impactId && isset($row[$impactId]) ? [$row[$impactId]] : array_values($row);
            $ranks = array_map(fn ($p) => $rank[(int) $p] ?? 999, $cells);
            if (! $ranks) {
                continue;
            }
            $score = [min($ranks), array_sum($ranks) / count($ranks)];
            if ($score < $bestScore) {
                [$best, $bestScore] = [$u, $score];
            }
        }
        if ($best) {
            return (int) $best;
        }
        foreach (['kritiek', 'spoed', 'urgent', 'zeer hoog', 'hoog', 'critical', 'high'] as $word) {
            $id = LookupValue::query()->list('urgencies')->active()->whereRaw('lower(name) like ?', ["%{$word}%"])->orderBy('position')->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        return (int) $urgencies[0];
    }

    protected function render(Person $p, PortalForm $f, array $answers): array
    {
        $rows = [];
        $pairs = [];
        $subject = null;
        $assetId = null;
        $emergency = false;
        $typed = false;
        $set = [];
        foreach ($f->fields ?? [] as $field) {
            // Verborgen voorwaardelijk veld: antwoord telt niet mee
            if (! PortalForm::fieldVisible($field, $answers)) {
                continue;
            }
            $type = $field['type'];
            $v = $answers[$field['key']] ?? null;
            if ($type === 'heading') {
                $rows[] = '<h3>'.e($field['label'] ?? '').'</h3>';
                $pairs[] = ['', (string) ($field['label'] ?? '')];

                continue;
            }
            if ($type === 'info' || $type === 'file') {
                continue;
            }
            $shown = match ($type) {
                'checkbox' => $v ? __('Yes') : __('No'),
                'date' => $v ? date('d-m-Y', strtotime((string) $v)) : '',
                'asset' => $v ? ($this->fieldAssetsQuery($p, $field)->find((int) $v)?->title() ?? throw ValidationException::withMessages(['answers.'.$field['key'] => __('Choose one of your objects.')])) : '',
                'person' => $v ? $this->personAnswer($p, $field, (int) $v, (string) ($answers['__confirm'][$field['key']] ?? '')) : '',
                'category' => $v ? $this->categoryAnswer((string) $v, $field, $set) : '',
                'ticket_type' => $v ? (string) LookupValue::query()->list('ticket_types')->whereKey((int) $v)->value('name') : '',
                default => trim((string) $v),
            };
            if ($type === 'ticket_type' && $v) {
                $set['ticket_type_id'] = (int) $v;
            }
            if ($type === 'phone' && trim((string) $v) !== '') {
                $set['phone'] = trim((string) $v);
            }
            if ($type === 'checkbox' && $v && ($field['maps_to'] ?? null) === 'emergency') {
                $emergency = true;
            }
            // Keuze bepaalt urgentie of impact van de melding (bv. "Kun je nog afrekenen?" → Nee = Kritiek)
            if (in_array($field['maps_to'] ?? null, ['urgency', 'impact'], true) && $shown !== '' && ($id = (int) ($field['option_values'][$shown] ?? 0))) {
                $set[$field['maps_to'].'_id'] = $id;
            }
            if ($type === 'asset' && $v && ($field['maps_to'] ?? null) === 'asset') {
                $assetId = (int) $v;
            }
            if (($field['maps_to'] ?? null) === 'subject' && $shown !== '') {
                $subject = $shown;
                // Zelf getypt (bv. "Iets anders" → eigen omschrijving): precies overnemen, zonder formuliernaam ervoor
                $typed = $type === 'text';
            }
            if ($shown === '') {
                continue;
            }
            $rows[] = '<p><strong>'.e($field['label'] ?? '').'</strong><br>'.nl2br(e($shown), false).'</p>';
            $pairs[] = [(string) ($field['label'] ?? ''), $shown];
        }
        // In de volgorde van het formulier, met een witregel tussen de vragen (alinea's hebben in TicketFox geen eigen marge)
        $html = implode('<p></p>', $rows);
        $html .= '<p><em>'.e(__('Requested via the self-service portal: :form', ['form' => $f->service?->name ? $f->service->name.' – '.$f->name : $f->name])).'</em></p>';
        $subject = $subject ? (($f->defaults['subject_prefix'] ?? true) && ! $typed ? $f->name.': '.$subject : $subject) : $f->name;

        return [$html, $subject, $assetId, $emergency, $pairs, $set];
    }

    /** Categorie(/subcategorie) uit een formulierveld ("12" of "12:34"): controleren, onthouden voor de melding en als tekst. */
    protected function categoryAnswer(string $v, array $field, array &$set): string
    {
        [$catId, $subId] = array_map('intval', array_pad(explode(':', $v, 2), 2, 0));
        $cat = Category::query()->whereNull('parent_id')->whereNull('archived_at')->find($catId);
        $sub = $subId ? Category::query()->where('parent_id', $catId)->whereNull('archived_at')->find($subId) : null;
        if (! $cat || ($subId && ! $sub)) {
            throw ValidationException::withMessages(['answers.'.$field['key'] => __('Choose a category from the list.')]);
        }
        $set['category_id'] = $cat->id;
        $set['subcategory_id'] = $sub?->id;

        return $sub ? "{$cat->name} › {$sub->name}" : $cat->name;
    }

    /**
     * Keuzes voor de velden Categorie en Soort melding (alleen wat de aanmelder mag zien).
     *
     * @return array{categories: list<array{value: int, label: string, children: list<array{value: int, label: string}>}>, ticket_types: list<array{value: int, label: string}>}
     */
    public static function fieldOptions(): array
    {
        return [
            'categories' => Category::query()->whereNull('parent_id')->active()->orderBy('position')->orderBy('name')
                ->with(['children' => fn ($q) => $q->active()->orderBy('position')->orderBy('name')])->get()->map(fn ($c) => ['value' => $c->id, 'label' => $c->name,
                    'children' => $c->children->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->values()->all()])->all(),
            'ticket_types' => LookupValue::query()->list('ticket_types')->active()->get(['id', 'name'])->map(fn ($t) => ['value' => $t->id, 'label' => $t->name])->all(),
        ];
    }

    /**
     * Gekozen collega als tekst, mét personeelsnummer (namen zijn niet uniek). Met "nummer bevestigen" moet de aanvrager
     * het nummer zelf intypen; klopt het niet, dan wordt de aanvraag niet ingediend.
     */
    protected function personAnswer(Person $p, array $field, int $id, string $confirm): string
    {
        $x = $this->colleagues($p, $field['scope'] ?? 'organisation')->with('location')->find($id)
            ?? throw ValidationException::withMessages(['answers.'.$field['key'] => __('Choose a colleague from the list.')]);
        $label = Terminology::personNumber();
        if (! empty($field['confirm_number']) && filled($x->number)
            && mb_strtolower(trim($confirm)) !== mb_strtolower(trim((string) $x->number))) {
            throw ValidationException::withMessages(['answers.'.$field['key'] => __('The :label does not match :name. Check that you chose the right person.', ['label' => $label, 'name' => $x->display_name])]);
        }

        return $x->display_name.($x->number ? " ({$label} {$x->number})" : '')
            .(($extra = collect([$x->department, $x->location?->name])->filter()->implode(', ')) ? " – {$extra}" : '');
    }

    /** Personen die je in een formulier kunt kiezen: eigen organisatie (standaard), eigen vestiging of iedereen. */
    public function colleagues(Person $p, string $scope = 'organisation'): Builder
    {
        $q = Person::query()->active()->orderBy('last_name')->orderBy('first_name');

        return match ($scope) {
            'all' => $q,
            'location' => $p->location_id ? $q->where('location_id', $p->location_id) : $q->whereKey($p->id),
            default => $p->organisation_id ? $q->where('organisation_id', $p->organisation_id) : $q->whereKey($p->id),
        };
    }

    /** Zoeken op naam, personeelsnummer of e-mail (opzoekveld "Collega"). @return list<array{value: int, label: string, sub: ?string}> */
    public function searchColleagues(Person $p, string $scope, string $term, bool $hideNumber = false): array
    {
        $term = trim($term);
        $q = $this->colleagues($p, $scope);
        if ($term !== '') {
            foreach (preg_split('/\s+/', mb_strtolower($term)) as $word) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';
                $q->where(fn ($w) => $w->whereRaw('lower(first_name) like ?', [$like])->orWhereRaw('lower(last_name) like ?', [$like])
                    ->orWhereRaw("lower(coalesce(name_prefix, '')) like ?", [$like])->orWhereRaw("lower(coalesce(number, '')) like ?", [$like])
                    ->orWhereRaw("lower(coalesce(email, '')) like ?", [$like]));
            }
        }

        // Met "nummer bevestigen" tonen we het nummer niet (anders is bevestigen zinloos); afdeling en vestiging helpen kiezen
        return $q->with(['location', 'organisation'])->limit(20)->get()->map(fn (Person $x) => [
            'value' => $x->id, 'label' => $x->display_name, 'confirm' => $hideNumber && filled($x->number),
            'sub' => collect([$hideNumber ? null : $x->number, $x->department, $scope === 'all' ? $x->organisation?->name : $x->location?->name])->filter()->implode(' · ') ?: null,
        ])->all();
    }

    /** @return list<string> namen van de opgeslagen bijlagen */
    protected function storeFiles(Ticket $ticket, PortalForm $f, array $answers): array
    {
        $names = [];
        foreach ($f->fields ?? [] as $field) {
            if ($field['type'] !== 'file' || ! PortalForm::fieldVisible($field, $answers)) {
                continue;
            }
            foreach ((array) ($answers[$field['key']] ?? []) as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }
                $ext = mb_strtolower($file->getClientOriginalExtension());
                if (in_array($ext, AttachmentController::BLOCKED, true)) {
                    continue;
                }
                $path = $file->storeAs("attachments/tickets/{$ticket->id}", Str::uuid().($ext ? ".{$ext}" : ''), 'local');
                $ticket->attachments()->create(['name' => Str::limit($file->getClientOriginalName(), 250, ''), 'path' => $path, 'mime' => $file->getMimeType(),
                    'size' => $file->getSize(), 'description' => Str::limit($field['label'] ?? __('Via the self-service portal'), 250, ''), 'visible_to_caller' => true, 'uploaded_by' => null]);
                $names[] = $file->getClientOriginalName();
            }
        }

        return $names;
    }

    protected function entryType(): int
    {
        // Instellingen → Selfserviceportal: soort binnenkomst voor meldingen uit het portaal
        if ($id = (int) (PortalController::settings()['entry_type_id'] ?? 0)) {
            return $id;
        }

        // Op naam (oorspronkelijke naam of die in de hoofdtaal); ontbreekt hij, dan aanmaken in de hoofdtaal
        $name = __('Self-service portal', [], Locales::default());

        return LookupValue::query()->list('entry_types')->whereIn(DB::raw('lower(name)'), array_unique(['selfserviceportal', mb_strtolower($name)]))->value('id')
            ?? LookupValue::create(['list' => 'entry_types', 'name' => $name, 'position' => 3])->id;
    }

    /** Status "Wacht op akkoord" (aangemaakt als hij ontbreekt; bij meldingen telt hij als "wacht" voor de doorlooptijd). */
    protected function waitingStatus(string $list): int
    {
        return LookupValue::query()->list($list)->active()->whereIn('name', self::waitingNames())->value('id')
            ?? LookupValue::create(['list' => $list, 'name' => __('Awaiting approval', [], Locales::default()), 'position' => 50, 'meta' => $list === 'statuses' ? ['on_hold' => true] : null])->id;
    }

    /**
     * Namen van de status "Wacht op akkoord": de oorspronkelijke naam en die in de hoofdtaal.
     *
     * @return list<string>
     */
    public static function waitingNames(): array
    {
        return array_values(array_unique(['Wacht op akkoord', __('Awaiting approval', [], Locales::default())]));
    }

    /* ------------------------------------------------------------------ Goedkeuringen */

    protected function requestApproval(Ticket|Change $card, Person $p, PortalForm $f, ?Person $approver): void
    {
        $locale = Locales::default();
        if (! $approver) {
            $this->log($card, __('No manager found to give approval; the request goes ahead directly.', [], $locale));

            return;
        }
        PortalApproval::create(['subject_type' => $card::class, 'subject_id' => $card->id, 'requester_id' => $p->id,
            'approver_id' => $approver->id, 'portal_form_id' => $f->id, 'status' => 'pending']);
        $this->log($card, __('Awaiting approval from :name (manager)', ['name' => $approver->display_name], $locale));

        $url = tenant() ? tenant()->url('/portaal/goedkeuringen') : url('/portaal/goedkeuringen');
        // Mail in de taal van de manager
        [$html, $subject] = App::withLocale(Locales::forPerson($approver), fn () => [
            '<p>'.e(__('Dear :name,', ['name' => $approver->first_name ?: $approver->display_name])).'</p><p>'
            .__(':requester has made a request that needs your approval: <strong>:subject</strong> (:number).', ['requester' => e($p->display_name), 'subject' => e($card->subject), 'number' => e($card->number)]).'</p><p><a href="'.$url.'" style="display:inline-block;background:#f26514;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold">'.e(__('View and decide')).'</a></p>',
            __('Approval requested: :subject', ['subject' => $card->subject]),
        ]);
        try {
            $document = App::withLocale(Locales::forPerson($approver), fn () => ActionService::finalize(app(ActionService::class)->layout($html)));
            Mail::html($document, fn ($m) => $m->to($approver->email)->subject($subject));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Autorisatie-activiteit: akkoordverzoek aan één persoon in de SSP (Goedkeuringen) + mail; nooit dubbel. */
    public function requestPersonApproval(ChangeActivity $a, int $personId, ?User $user): void
    {
        $person = Person::find($personId);
        $change = $a->change;
        if (! $person || PortalApproval::query()->where('subject_type', ChangeActivity::class)->where('subject_id', $a->id)
            ->where('approver_id', $person->id)->where('status', 'pending')->exists()) {
            return;
        }
        PortalApproval::create(['subject_type' => ChangeActivity::class, 'subject_id' => $a->id, 'requester_id' => $change->caller_id,
            'approver_id' => $person->id, 'portal_form_id' => $change->portal_form_id, 'status' => 'pending']);
        if (filled($person->email)) {
            $url = tenant() ? tenant()->url('/portaal/goedkeuringen') : url('/portaal/goedkeuringen');
            // Mail in de taal van de goedkeurder
            [$document, $subject] = App::withLocale(Locales::forPerson($person), function () use ($person, $a, $change, $url) {
                $params = ['activity' => e($a->subject), 'number' => e($change->number), 'subject' => e($change->subject), 'caller' => e((string) $change->caller?->display_name)];
                $html = '<p>'.e(__('Dear :name,', ['name' => $person->first_name ?: $person->display_name])).'</p><p>'
                    .($change->caller
                        ? __('Your approval is needed for: <strong>:activity</strong> in change :number :subject, requested for :caller.', $params)
                        : __('Your approval is needed for: <strong>:activity</strong> in change :number :subject.', $params))
                    .'</p><p><a href="'.$url.'" style="display:inline-block;background:#f26514;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold">'.e(__('View and decide')).'</a></p>';

                return [ActionService::finalize(app(ActionService::class)->layout($html)), __('Approval requested: :subject', ['subject' => $a->subject])];
            });
            try {
                Mail::html($document, fn ($m) => $m->to($person->email)->subject($subject));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** Openstaande akkoordverzoeken voor deze manager. */
    public function pendingFor(Person $p): Builder
    {
        return PortalApproval::query()->where('approver_id', $p->id)->where('status', 'pending');
    }

    /** Akkoord of afwijzen. Akkoord: aanvraag gaat door. Afgewezen: melding afgemeld / wijziging afgewezen. */
    public function decide(PortalApproval $a, Person $manager, bool $approve, ?string $note): void
    {
        abort_unless((int) $a->approver_id === $manager->id && $a->status === 'pending', 403);
        DB::transaction(function () use ($a, $manager, $approve, $note) {
            $a->update(['status' => $approve ? 'approved' : 'rejected', 'note' => $note ?: null, 'decided_at' => now()]);
            $card = $a->subject;
            if (! $card) {
                return;
            }
            // Opgeslagen (actie, tijdlijn, notificatie): in de hoofdtaal
            $params = ['name' => $manager->display_name, 'note' => (string) $note];
            $locale = Locales::default();
            $text = match (true) {
                $approve && (bool) $note => __('Approved by :name (manager): :note', $params, $locale),
                $approve => __('Approved by :name (manager)', $params, $locale),
                (bool) $note => __('Rejected by :name (manager): :note', $params, $locale),
                default => __('Rejected by :name (manager)', $params, $locale),
            };
            if ($card instanceof Ticket) {
                if ($approve) {
                    $status = LookupValue::query()->list('statuses')->active()->get()->first(fn ($s) => ! ($s->meta['on_hold'] ?? false) && ! ($s->meta['completes'] ?? false) && ! ($s->meta['closes'] ?? false))?->id;
                    $this->tickets->save($card, array_filter(['status_id' => $status]), null);
                    $card->actions()->create(['type' => 'action', 'body' => '<p>'.e($text).'</p>', 'visible_to_caller' => true]);
                } else {
                    $this->tickets->save($card, ['closed' => true, 'completed' => true], null);
                    $card->actions()->create(['type' => 'action', 'body' => '<p>'.e($text).'</p>', 'visible_to_caller' => true]);
                }
                app(NotificationService::class)->ticketSaved($card->fresh(), ['operator_id' => $card->operator_id], null, [], $text, false);
            } elseif ($card instanceof ChangeActivity) {
                // Besluit op de autorisatie-activiteit; eigenaar van de wijziging krijgt een notificatie (ChangeService)
                $row = $card->approvers()->where('person_id', $manager->id)->where('status', 'pending')->first();
                abort_unless($row, 422, __('A decision has already been made on this.'));
                $this->changes->decideApprover($row, $approve, $note, null, $manager->id);
                $card->refresh();
                $change = $card->change->fresh();
                if ($change->portal_form_id && $change->status_id && $change->status_id === $this->waitingStatus('change_statuses')) {
                    $change->status_id = LookupValue::query()->list('change_statuses')->active()->whereNotIn('name', self::waitingNames())
                        ->get()->first(fn ($v) => ! ($v->meta['closes'] ?? false))?->id;
                    $change->save();
                }
                // Aanvraag uit het portaal: akkoord = door naar uitvoering (als niets anders meer openstaat), afgewezen = wijziging afgewezen
                if ($change->portal_form_id && $change->phase === 'request' && $card->approval) {
                    if ($card->approval === 'rejected') {
                        $this->changes->reject($change, null, $text);
                    } elseif (! $this->changes->blockers($change)) {
                        $this->changes->advance($change, null, $text);
                    }
                }
            } elseif ($card instanceof Change) {
                if ($approve) {
                    if ($card->status_id && $card->status_id === $this->waitingStatus('change_statuses')) {
                        $card->status_id = LookupValue::query()->list('change_statuses')->active()->whereNotIn('name', self::waitingNames())
                            ->get()->first(fn ($v) => ! ($v->meta['closes'] ?? false))?->id;
                        $card->save();
                    }
                    if ($card->phase === 'request') {
                        $this->changes->advance($card, null, $text, true);
                    } else {
                        $card->logSystem($text);
                    }
                } else {
                    $this->changes->reject($card, null, $text);
                }
            }
        });
    }

    protected function log(Model $card, string $text): void
    {
        if ($card instanceof Ticket) {
            $card->actions()->create(['type' => 'system', 'body' => e($text), 'visible_to_caller' => false]);
        } else {
            $card->logSystem($text);
        }
    }
}
