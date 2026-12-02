<?php

namespace App\Resources;

use App\Http\Controllers\CardMailController;
use App\Http\Controllers\PortalController;
use App\Models\Agreement;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\ChangeActivity;
use App\Models\Contract;
use App\Models\Person;
use App\Models\PortalApproval;
use App\Models\Ticket;
use App\Support\Attention;
use App\Support\LoginThrottle;
use App\Support\Modules;
use App\Support\PersonNumber;
use App\Support\PersonSettings;
use App\Support\Terminology;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PersonResource extends Resource
{
    public static function slug(): string
    {
        return 'personen';
    }

    public static function model(): string
    {
        return Person::class;
    }

    public static function permission(): string
    {
        return 'relations.persons';
    }

    public static function singular(): string
    {
        return __('Person');
    }

    public static function plural(): string
    {
        return __('Persons');
    }

    public static function icon(): string
    {
        return 'users';
    }

    public function query(): Builder
    {
        return Person::query()->with(['organisation', 'location', 'operator', 'manager', 'attention']);
    }

    /** Aanvullen ook op personeels-/klantnummer. */
    public function code(Model $model): ?string
    {
        return $model->number;
    }

    public function search(Builder $query, string $term): void
    {
        // Exacte nummertreffer altijd bovenaan
        $query->orderByRaw('(lower(number) = ?) desc', [mb_strtolower($term)]);
        $query->where(fn ($q) => $q
            ->where('last_name', 'ilike', "%{$term}%")
            ->orWhere('first_name', 'ilike', "%{$term}%")
            ->orWhereRaw("concat_ws(' ', first_name, name_prefix, last_name) ilike ?", ["%{$term}%"])
            ->orWhere('email', 'ilike', "%{$term}%")
            ->orWhere('phone', 'ilike', "%{$term}%")
            ->orWhere('mobile', 'ilike', "%{$term}%")
            ->orWhere('number', 'ilike', "%{$term}%")
            ->orWhereHas('organisation', fn ($o) => $o->where('name', 'ilike', "%{$term}%")));
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderBy('last_name')->orderBy('first_name');
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'organisation', 'label' => __('Organisation')],
            ['key' => 'email', 'label' => __('Email')],
            ['key' => 'phone', 'label' => __('Phone')],
            ['key' => 'number', 'label' => Terminology::personNumber()],
            ['key' => 'type', 'label' => __('Type')],
        ];
    }

    public function sorts(): array
    {
        return [
            'name' => fn ($q, $d) => $q->orderBy('last_name', $d)->orderBy('first_name', $d),
            'organisation' => self::sortByRelated('organisations', 'organisation_id'),
            'email' => 'email', 'phone' => 'phone', 'number' => 'number', 'type' => 'type',
        ];
    }

    public function row(Model $m): array
    {
        return [
            'name' => $m->display_name,
            'organisation' => $m->organisation?->name,
            'email' => $m->email,
            'phone' => $m->phone ?: $m->mobile,
            'number' => $m->number,
            'type' => isset(Person::TYPES[$m->type]) ? __(Person::TYPES[$m->type]) : $m->type,
        ];
    }

    public function preview(Model $m): array
    {
        return [
            [__('Job title'), $m->job_title],
            [__('Department'), $m->department],
            [__('Site'), $m->location?->name],
            [__('Mobile'), $m->mobile],
            [__('Self-service portal (access)'), Modules::enabled('portal') ? ($m->ssp_access ? __('Yes') : __('No')) : null],
            [__('Operator'), $m->operator?->name],
            [__('Manager'), $m->manager?->display_name],
            [__('Attention'), $m->attention?->name],
        ];
    }

    public function filters(): array
    {
        return [['key' => 'attentie', 'label' => __('Attention'), 'default' => 'alle', 'options' => Attention::filterOptions()]];
    }

    public function applyFilters(Builder $query, array $values): void
    {
        Attention::applyFilter($query, (string) ($values['attentie'] ?? 'alle'));
    }

    /** Taal op de persoonskaart; de naam in die taal zelf (zoals Locales::SUPPORTED), zo herkent iedereen de eigen taal. */
    public const LANGUAGES = ['nl' => 'Nederlands', 'en' => 'English', 'de' => 'Deutsch', 'fr' => 'Français'];

    /** Labels zijn Engelse brontekst: vertalen bij tonen (sspRequests()). */
    public const SSP_REQUESTS = [
        'own' => 'Own requests only',
        'department' => 'Department',
        'cost_centre' => 'Cost centre',
        'organisation' => 'Organisation',
        'organisation_tree' => 'Organisation + subsidiaries',
        'all' => 'All organisations',
    ];

    /** Labels zijn Engelse brontekst: vertalen bij tonen (sspAssets()). */
    public const SSP_ASSETS = [
        'own' => 'Own objects only',
        'organisation' => 'Organisation',
        'organisation_tree' => 'Organisation + subsidiaries',
    ];

    /** @return array<string, string> */
    public static function sspRequests(): array
    {
        return array_map(fn ($l) => __($l), self::SSP_REQUESTS);
    }

    /** @return array<string, string> */
    public static function sspAssets(): array
    {
        return array_map(fn ($l) => __($l), self::SSP_ASSETS);
    }

    /** Soorten persoon, vertaald. @return array<string, string> */
    public static function types(): array
    {
        return array_map(fn ($l) => __($l), Person::TYPES);
    }

    /** Kaartindeling volgens Instellingen → Personen: verborgen velden en tabbladen weg, verplichte velden met sterretje. */
    public function sections(): array
    {
        $settings = PersonSettings::get();
        $fields = PersonSettings::fields();
        $labels = PersonSettings::catalog();
        $hiddenTabs = array_keys(array_filter([__('Private') => ! $settings['show_private'], __('Contract') => ! $settings['show_contract']]));

        return collect($this->allSections())
            ->reject(fn ($s) => in_array($s['tab'] ?? null, $hiddenTabs, true))
            ->map(function ($s) use ($fields, $labels) {
                $s['fields'] = collect($s['fields'])
                    ->reject(fn ($f) => ! ($fields[$f['name']]['visible'] ?? true))
                    ->map(fn ($f) => isset($fields[$f['name']])
                        ? ['label' => $labels[$f['name']]] + ($fields[$f['name']]['required'] ? ['required' => true] : []) + $f
                        : $f)
                    ->values()->all();

                return $s;
            })
            ->reject(fn ($s) => $s['fields'] === [])
            ->values()->all();
    }

    protected function allSections(): array
    {
        return [
            // ---- Algemeen ----
            ['title' => __('General'), 'fields' => [
                self::text('number', Terminology::personNumber(), PersonNumber::enabled()
                    ? ['placeholder' => __('Automatic'), 'autofocus' => true]
                    : ['required' => true, 'autofocus' => true]),
                self::text('last_name', __('Last name'), ['required' => true]),
                self::text('first_name', __('First name')),
                self::text('initials', __('Initials')),
                self::text('name_prefix', __('Name prefix')),
                self::text('birth_name', __('Birth name')),
                self::text('title', __('Title')),
                self::select('language', __('Language'), self::LANGUAGES),
                self::select('type', __('Type'), self::types()),
            ]],
            ['title' => __('Contact details'), 'fields' => [
                self::text('phone', __('Phone'), ['inputType' => 'tel']),
                self::text('mobile', __('Mobile number'), ['inputType' => 'tel']),
                self::text('fax', __('Fax number'), ['inputType' => 'tel']),
                self::text('email', __('Email'), ['inputType' => 'email']),
            ]],
            ['title' => __('More details'), 'fields' => [
                self::text('job_title', __('Job title')),
                self::text('department', __('Department')),
                self::text('cost_centre', __('Cost centre')),
                self::text('network_login', __('Network login')),
                self::relation('manager_id', __('Manager'), 'personen', ['where' => ['is_manager' => 1], 'help' => __('Only persons with the "Is manager" role.')]),
                // Opzoeklijst Attentie (bv. VIP): duidelijk zichtbaar bij de aanmelder op meldingen en wijzigingen
                self::select('attention_id', __('Attention'), Attention::options(), ['help' => __('Shown prominently with the requester on tickets and changes. Values and colours: Settings → Lookup lists → Attention.')]),
                self::text('extra_1', __('Extra 1')),
                self::text('extra_2', __('Extra 2')),
            ]],
            ['title' => __('Location'), 'side' => 'right', 'fields' => [
                self::relation('organisation_id', __('Organisation'), 'organisaties'),
                self::relation('location_id', __('Site'), 'vestigingen', ['dependsOn' => 'organisation_id']),
            ]],
            // Instellingen → Functies: zonder selfserviceportal geen portaalvelden; zonder Asset Management geen 'Mijn objecten'
            // Eén set inloggegevens voor de werkplek (als behandelaar) en het selfserviceportaal
            ['title' => __('Login'), 'side' => 'right', 'fields' => [
                self::text('ssp_login', __('Login name'), ['help' => __('For the workspace (as an operator) and the self-service portal. Empty = email address; the employee number also works.'), 'passwordButton' => true, 'passwordAudience' => 'portal']),
            ]],
            ...(Modules::enabled('portal') ? [['title' => __('Self-service portal (access)'), 'side' => 'right', 'fields' => [
                ['name' => 'ssp_access', 'label' => __('Access'), 'type' => 'checkbox', 'help' => __('May log in to the self-service portal.')],
                self::select('ssp_visibility_requests', __("'My requests' shows"), self::sspRequests()),
                ...(Modules::enabled('assets') ? [self::select('ssp_visibility_assets', __("'My objects' shows"), self::sspAssets())] : []),
            ]]] : []),
            ['title' => __('Roles'), 'side' => 'right', 'fields' => [
                ['name' => 'is_requester', 'label' => __('Is requester'), 'type' => 'checkbox', 'help' => __('Can be selected as requester on tickets.')],
                ['name' => 'is_manager', 'label' => __('Is manager'), 'type' => 'checkbox', 'help' => __('Can be selected as manager (e.g. for approvals).')],
            ]],
            // ---- Privé ----
            ['title' => __('Private details'), 'tab' => __('Private'), 'fields' => [
                self::text('private_street', __('Street and house number')),
                self::text('private_postcode', __('Postcode')),
                self::text('private_city', __('City')),
                ['name' => 'birth_date', 'label' => __('Date of birth'), 'type' => 'text', 'inputType' => 'date'],
            ]],
            ['title' => __('Private contact'), 'tab' => __('Private'), 'side' => 'right', 'fields' => [
                self::text('private_phone', __('Phone'), ['inputType' => 'tel']),
                self::text('private_mobile', __('Mobile'), ['inputType' => 'tel']),
                self::text('private_email', __('Email'), ['inputType' => 'email']),
            ]],
            // ---- Contract ----
            ['title' => __('Employment'), 'tab' => __('Contract'), 'fields' => [
                self::text('contract_type', __('Contract type')),
                ['name' => 'employment_start', 'label' => __('Employed since'), 'type' => 'text', 'inputType' => 'date'],
                ['name' => 'employment_end', 'label' => __('Employment ends'), 'type' => 'text', 'inputType' => 'date'],
                self::text('hours_per_week', __('Hours per week'), ['inputType' => 'number']),
            ]],
            // ---- Aantekeningen ----
            ['title' => __('Notes (annotations)'), 'tab' => __('Notes (annotations)'), 'wide' => true, 'fields' => [
                ['name' => 'notes', 'label' => __('Notes (annotations)'), 'type' => 'textarea', 'hideLabel' => true, 'rows' => 12],
            ]],
        ];
    }

    public function rules(?Model $model): array
    {
        $rules = $this->baseRules($model);
        // Verplicht volgens Instellingen → Personen
        foreach (PersonSettings::fields() as $name => $f) {
            if ($f['required']) {
                $rules[$name] = ['required', ...array_values(array_diff($rules[$name] ?? [], ['nullable']))];
            }
        }
        if (PersonSettings::get()['email_unique']) {
            $rules['email'][] = function ($attr, $value, $fail) use ($model) {
                $other = filled($value) ? Person::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim($value))])
                    ->when($model, fn ($q) => $q->whereKeyNot($model->getKey()))->first() : null;
                if ($other) {
                    $fail(__('This email address is already in use by :name.', ['name' => $other->display_name]));
                }
            };
        }

        return $rules;
    }

    protected function baseRules(?Model $model): array
    {
        return [
            'first_name' => ['nullable', 'string', 'max:100'],
            'name_prefix' => ['nullable', 'string', 'max:30'],
            'last_name' => ['required', 'string', 'max:100'],
            'initials' => ['nullable', 'string', 'max:20'],
            'type' => ['required', Rule::in(array_keys(Person::TYPES))],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'mobile' => ['nullable', 'string', 'max:50'],
            'number' => [PersonNumber::enabled() && ! $model ? 'nullable' : 'required', 'string', 'max:50', function ($attr, $value, $fail) use ($model) {
                $exists = Person::query()->whereRaw('lower(number) = ?', [mb_strtolower(trim($value))])
                    ->when($model, fn ($q) => $q->whereKeyNot($model->getKey()))->first();
                if ($exists) {
                    $fail(__('This :label is already in use by :name.', ['label' => mb_strtolower(Terminology::personNumber()), 'name' => $exists->display_name]));
                }
            }],
            'job_title' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'organisation_id' => ['nullable', 'integer', Rule::exists('organisations', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'ssp_access' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'birth_name' => ['nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:30'],
            'language' => ['required', Rule::in(array_keys(self::LANGUAGES))],
            'fax' => ['nullable', 'string', 'max:50'],
            'cost_centre' => ['nullable', 'string', 'max:50'],
            'network_login' => ['nullable', 'string', 'max:100'],
            'manager_id' => ['nullable', 'integer', Rule::exists('persons', 'id'), Rule::notIn([$model?->getKey()])],
            'extra_1' => ['nullable', 'string', 'max:150'],
            'extra_2' => ['nullable', 'string', 'max:150'],
            'attention_id' => Attention::rule(),
            'ssp_login' => ['nullable', 'string', 'max:150', function ($attr, $v, $fail) use ($model) {
                if (filled($v) && Person::query()->whereRaw('lower(ssp_login) = ?', [mb_strtolower(trim($v))])->when($model, fn ($q) => $q->whereKeyNot($model->id))->exists()) {
                    $fail(__('This login name is already in use.'));
                }
            }],
            'ssp_visibility_requests' => ['sometimes', 'required', Rule::in(array_keys(self::SSP_REQUESTS))],
            'ssp_visibility_assets' => ['sometimes', 'required', Rule::in(array_keys(self::SSP_ASSETS))],
            'is_requester' => ['boolean'],
            'is_manager' => ['boolean'],
            'private_street' => ['nullable', 'string', 'max:150'],
            'private_postcode' => ['nullable', 'string', 'max:16'],
            'private_city' => ['nullable', 'string', 'max:100'],
            'private_phone' => ['nullable', 'string', 'max:50'],
            'private_mobile' => ['nullable', 'string', 'max:50'],
            'private_email' => ['nullable', 'email', 'max:150'],
            'birth_date' => ['nullable', 'date'],
            'employment_start' => ['nullable', 'date'],
            'employment_end' => ['nullable', 'date', 'after_or_equal:employment_start'],
            'contract_type' => ['nullable', 'string', 'max:100'],
            'hours_per_week' => ['nullable', 'numeric', 'between:0,80'],
        ];
    }

    public function title(Model $m): string
    {
        return $m->display_name;
    }

    public function subtitle(Model $m): ?string
    {
        return collect([$m->number, $m->organisation?->name, $m->email])->filter()->implode(' · ') ?: null;
    }

    public function values(Model $m): array
    {
        $values = parent::values($m);
        foreach (['birth_date', 'employment_start', 'employment_end'] as $d) {
            $values[$d] = $m->{$d} ? Carbon::parse($m->{$d})->format('Y-m-d') : null;
        }
        // Keuzelijst vergelijkt tekst
        $values['attention_id'] = $m->attention_id ? (string) $m->attention_id : '';

        return $values;
    }

    public function fill(Model $model, array $data): void
    {
        if (! $model->exists && blank($data['number'] ?? null) && PersonNumber::enabled()) {
            $data['number'] = PersonNumber::next();
        }
        parent::fill($model, $data);
    }

    public function actions(Model $m): array
    {
        $user = request()->user();
        $actions = [];
        if ($m->operator && $user?->permits('admin.operators', 'read')) {
            $actions[] = ['label' => __('Open operator'), 'icon' => 'operator', 'url' => '/behandelaars/'.$m->operator->id, 'button' => true];
        }
        // Gekoppeld aan een behandelaar: één account, dus het wachtwoord is het behandelaarswachtwoord
        $linked = PortalController::linkedOperator($m);
        if ($linked) {
            if ($user?->permits('admin.operator_passwords', 'write') && (! $linked->isSaasAdmin() || $user->isSaasAdmin())) {
                $actions[] = ['label' => __('Password'), 'icon' => 'permission', 'url' => "/behandelaars/{$linked->id}/wachtwoord", 'panel' => 'password',
                    'has_password' => filled($linked->password), 'audience' => 'operator'];
            }
        } elseif ($user?->permits('relations.persons', 'write')) {
            $actions[] = ['label' => __('Portal password'), 'icon' => 'permission', 'url' => "/personen/{$m->id}/portaalwachtwoord", 'panel' => 'password',
                'has_password' => filled($m->ssp_password)];
        }
        // Mailen in TicketFox (nooit Outlook): submenu met nieuwe e-mail, inloglink en handmatige mailsjablonen
        if (filled($m->email) && ! $m->archived_at && CardMailController::allowed($user)) {
            $actions[] = ['label' => __('Send email'), 'icon' => 'mail', 'url' => "/personen/{$m->id}/mail",
                'children' => CardMailController::menu("/personen/{$m->id}", $user->permits('relations.persons', 'write') ? __('Self-service portal login link') : null, "/personen/{$m->id}/inloglink")];
        }
        if ($user?->permits('relations.persons', 'write')) {
            $wait = LoginThrottle::accountBlockedFor($linked, $m);
            $actions[] = ['label' => ($wait ? __('Reset login attempts (blocked, :minutes min left)', ['minutes' => (int) ceil($wait / 60)]) : __('Reset login attempts')), 'icon' => 'permission',
                'url' => "/personen/{$m->id}/inlogpogingen-resetten", 'method' => 'post'];
        }

        return $actions;
    }

    public function createActions(Model $m): array
    {
        $user = request()->user();
        $items = [];
        if ($user?->permits('tickets.first_line', 'create')) {
            $items[] = ['label' => __('First-line ticket'), 'icon' => 'ticket1', 'url' => '/meldingen/nieuw?lijn=1&aanmelder='.$m->id];
        }
        if ($user?->permits('tickets.second_line', 'create')) {
            $items[] = ['label' => __('Second-line ticket'), 'icon' => 'ticket2', 'url' => '/meldingen/nieuw?lijn=2&aanmelder='.$m->id];
        }
        if (! $m->operator && $user?->permits('admin.operators', 'create')) {
            $items[] = ['label' => __('Operator card'), 'icon' => 'operator', 'url' => '/behandelaars/nieuw?person_id='.$m->id];
        }

        return [...$items, ...parent::createActions($m)];
    }

    public function tabs(Model $m): array
    {
        $tabs = [];
        if (request()->user()?->permits('admin.operators', 'read')) {
            $tabs[] = RelatedList::make('behandelaar', __('Operator'), $m->operator ? collect([$m->operator->load('operatorGroups')]) : collect(), OperatorResource::class, 'person_id');
        }

        $user = request()->user();
        // Persoonsgroepen: eigen tabblad
        $tabs[] = RelatedList::make('persoonsgroepen', __('Person groups'), $m->personGroups()->active()->withCount('persons')->orderBy('name')->get(), PersonGroupResource::class, pivot: 'personGroups');

        // Koppelingen: alles waar deze persoon bij betrokken is
        $readsTickets = $user?->permits('tickets.first_line', 'read') || $user?->permits('tickets.second_line', 'read');
        if ($readsTickets) {
            $tickets = (new TicketResource)->query()->where('caller_id', $m->id)->whereNull('tickets.archived_at')->latest()->limit(200)->get();
            $tabs[] = RelatedList::make('meldingen', __('Tickets'), $tickets, TicketResource::class, group: __('Links'));
        }
        $readsChanges = Modules::enabled('changes') && $user?->permits('changes.changes', 'read');
        if ($readsChanges) {
            $changes = (new ChangeResource)->query()->where('caller_id', $m->id)->whereNull('changes.archived_at')->latest()->limit(200)->get();
            $tabs[] = RelatedList::make('wijzigingen', __('Changes'), $changes, ChangeResource::class, group: __('Links'));
        }
        // Afspraken waaraan deze persoon is gekoppeld (Koppelingen → Personen op de afspraak)
        if ($user?->permits('planning.appointments', 'read')) {
            $appIds = DB::table('appointment_links')->where('linkable_type', $m->getMorphClass())->where('linkable_id', $m->id)->pluck('appointment_id');
            $tabs[] = RelatedList::make('afspraken', __('Appointments'), (new AppointmentResource)->query()->whereKey($appIds)->latest('starts_at')->limit(200)->get(), AppointmentResource::class, group: __('Links'));
        }
        // Wijzigingsactiviteiten waaraan deze persoon is gekoppeld (vanaf de activiteit: Koppelingen → Personen)
        if ($readsChanges && $user?->permits('changes.activities', 'read')) {
            $ids = DB::table('activity_links')->where('linkable_type', $m->getMorphClass())->where('linkable_id', $m->id)->pluck('change_activity_id');
            $acts = (new ChangeActivityResource)->query()->whereKey($ids)->latest()->limit(200)->get();
            $tabs[] = RelatedList::make('activiteiten', __('Activities'), $acts, ChangeActivityResource::class, group: __('Links'));
        }
        if (Modules::enabled('assets') && $user?->permitsAnyAsset('read')) {
            $assets = Asset::query()->whereNull('archived_at')->with('type')
                ->whereIn('id', AssetAssignment::query()->where('assignable_type', Person::class)->where('assignable_id', $m->id)->select('asset_id'))
                ->orderBy('number')->get();
            $tabs[] = RelatedList::make('objecten', __('Objects'), $assets, AssetListResource::class, group: __('Links'));
        }
        // Goedkeuringen: aanvragen waarvoor deze persoon (bv. als manager) akkoord moest of moet geven
        if ($readsTickets) {
            $ids = PortalApproval::query()->where('approver_id', $m->id)->where('subject_type', (new Ticket)->getMorphClass())->select('subject_id');
            $approvals = (new TicketResource)->query()->whereIn('tickets.id', $ids)->latest()->limit(200)->get();
            if ($approvals->isNotEmpty() || $m->is_manager) {
                $tabs[] = RelatedList::make('akkoord-meldingen', __('Ticket approvals'), $approvals, TicketResource::class, group: __('Links'));
            }
        }
        if ($readsChanges) {
            $ids = ChangeActivity::query()->whereHas('approvers', fn ($q) => $q->where('person_id', $m->id))->select('change_id');
            $approvals = (new ChangeResource)->query()->whereIn('changes.id', $ids)->latest()->limit(200)->get();
            if ($approvals->isNotEmpty() || $m->is_manager) {
                $tabs[] = RelatedList::make('akkoord-wijzigingen', __('Change approvals'), $approvals, ChangeResource::class, group: __('Links'));
            }
        }
        // Medewerkers: personen met deze persoon als manager
        if ($m->is_manager || Person::query()->where('manager_id', $m->id)->exists()) {
            $tabs[] = RelatedList::make('medewerkers', __('Employees'), Person::query()->active()->where('manager_id', $m->id)->with(['organisation', 'location', 'operator', 'manager'])->orderBy('last_name')->orderBy('first_name')->get(), PersonResource::class, 'manager_id', group: __('Links'));
        }

        // Contracten: als contactpersoon of als betrokkene (bv. gebruiker van een licentie)
        if (Modules::enabled('contracts') && $user?->permits('contracts.contracts', 'read')) {
            $contracts = Contract::query()->active()->where(fn ($q) => $q->where('contact_person_id', $m->id)
                ->orWhereHas('links', fn ($l) => $l->where('linkable_type', $m::class)->where('linkable_id', $m->id)))->orderBy('end_date')->get();
            $tabs[] = RelatedList::make('contracten', __('Contracts'), $contracts, ContractResource::class, 'contact_person_id', group: __('Links'));
        }
        if (Modules::enabled('contracts') && $user?->permits('contracts.agreements', 'read')) {
            $tabs[] = RelatedList::make('overeenkomsten', __('Agreements'), Agreement::query()->active()->where('person_id', $m->id)->with(['template', 'linkedAssets'])->latest('id')->get(),
                AgreementResource::class, 'person_id', group: __('Links'));
        }

        return $tabs;
    }

    public function defaults(): array
    {
        return PersonSettings::newPersonDefaults() + ['is_manager' => false];
    }
}
