<?php

namespace App\Resources;

use App\Http\Controllers\CardMailController;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\User;
use App\Services\FeedbackService;
use App\Support\Audit;
use App\Support\LoginThrottle;
use App\Support\Names;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Behandelaar (operator) = gebruiker die kan inloggen in de operatoromgeving. */
class OperatorResource extends Resource
{
    public static function slug(): string
    {
        return 'behandelaars';
    }

    public static function model(): string
    {
        return User::class;
    }

    public static function permission(): string
    {
        return 'admin.operators';
    }

    public static function singular(): string
    {
        return __('Operator');
    }

    public static function plural(): string
    {
        return __('Operators');
    }

    public static function icon(): string
    {
        return 'operator';
    }

    public function query(): Builder
    {
        return User::query()->with(['operatorGroups', 'person.organisation']);
    }

    public function search(Builder $query, string $term): void
    {
        // Ook op personeels-/klantnummer van de gekoppelde persoon; exacte nummertreffer bovenaan
        $query->orderByRaw('(select lower(number) from persons where persons.id = users.person_id) = ? desc', [mb_strtolower($term)]);
        $query->where(fn ($q) => $q->where('name', 'ilike', "%{$term}%")
            ->orWhere('email', 'ilike', "%{$term}%")
            ->orWhereHas('person', fn ($p) => $p->where('number', 'ilike', "%{$term}%")));
    }

    /** Aanvullen ook op personeels-/klantnummer. */
    public function code(Model $model): ?string
    {
        return $model->person?->number;
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'email', 'label' => __('Email / login name')],
            ['key' => 'groups', 'label' => __('Operator groups')],
            ['key' => 'role', 'label' => __('Role')],
            ['key' => 'security', 'label' => __('2FA')],
        ];
    }

    public function sorts(): array
    {
        return [
            'name' => 'name', 'email' => 'email',
            'groups' => fn ($q, $d) => $q->orderBy(DB::table('operator_group_user')->join('operator_groups', 'operator_groups.id', '=', 'operator_group_user.operator_group_id')->selectRaw('min(operator_groups.name)')->whereColumn('operator_group_user.user_id', 'users.id'), $d),
            // SaaS Admins eerst bij oplopend sorteren
            'role' => fn ($q, $d) => $q->orderByRaw('users.id in ('.User::query()->saasAdmins()->select('users.id')->toRawSql().') '.($d === 'asc' ? 'desc' : 'asc')),
            'security' => fn ($q, $d) => $q->orderBy('two_factor_confirmed_at', $d),
        ];
    }

    public function row(Model $m): array
    {
        return [
            'name' => $m->name,
            'email' => $m->email,
            'groups' => $m->operatorGroups->pluck('name')->implode(', '),
            'role' => $m->isSaasAdmin() ? PermissionGroup::SAAS_ADMIN : __('Operator'),
            'security' => $m->two_factor_confirmed_at ? __('On (2FA)') : '—',
        ];
    }

    public function preview(Model $m): array
    {
        return [
            [__('Person'), $m->person?->display_name],
            [__('Phone'), $m->person?->phone ?: $m->person?->mobile],
            [__('Organisation'), $m->person?->organisation?->name],
            [__('Two-step verification'), $m->two_factor_confirmed_at ? __('Enabled') : __('Not enabled')],
            [__('Rating'), FeedbackService::label(FeedbackService::ratingFor($m))],
            [__('Last modified'), $m->updated_at?->format('d-m-Y H:i')],
        ];
    }

    /** Persoonsvelden die op de behandelaarskaart staan en direct op de gekoppelde persoon worden opgeslagen. */
    public const PERSON_FIELDS = [
        'last_name', 'first_name', 'initials', 'name_prefix', 'birth_name', 'title',
        'phone', 'mobile', 'fax', 'job_title', 'department', 'cost_centre', 'number', 'network_login',
        'organisation_id', 'location_id',
    ];

    public function sections(): array
    {
        $p = fn (string $name, string $label, array $extra = []) => self::text("p_{$name}", $label, $extra);

        return [
            // Gegevens van de gekoppelde persoon (op de behandelaarskaart te bewerken)
            ['title' => __('General'), 'existingOnly' => true, 'fields' => [
                $p('last_name', __('Last name'), ['required' => true]),
                $p('first_name', __('First name')),
                $p('initials', __('Initials')),
                $p('name_prefix', __('Name prefix')),
                $p('birth_name', __('Birth name')),
                $p('title', __('Title')),
            ]],
            ['title' => __('Contact details'), 'existingOnly' => true, 'fields' => [
                $p('phone', __('Phone'), ['inputType' => 'tel']),
                $p('mobile', __('Mobile number'), ['inputType' => 'tel']),
                $p('fax', __('Fax number'), ['inputType' => 'tel']),
            ]],
            ['title' => __('More details'), 'existingOnly' => true, 'fields' => [
                $p('job_title', __('Job title')),
                $p('department', __('Department')),
                $p('cost_centre', __('Cost centre')),
                $p('number', __('Employee number')),
                self::text('hourly_rate', __('Hourly rate (€)'), ['inputType' => 'number']),
                $p('network_login', __('Network login')),
            ]],
            ['title' => __('Location'), 'side' => 'right', 'existingOnly' => true, 'fields' => [
                self::relation('p_organisation_id', __('Organisation'), 'organisaties'),
                self::relation('p_location_id', __('Site'), 'vestigingen', ['dependsOn' => 'p_organisation_id']),
            ]],
            // Inloggen gaat met de gegevens van de persoonskaart (e-mailadres of inlognaam en wachtwoord)
            ['title' => __('Access'), 'side' => 'right', 'fields' => [
                ['name' => 'can_login', 'label' => __('Has access'), 'type' => 'checkbox',
                    'help' => __('Log in with the email address or login name and the password from the person card.')],
            ]],
            ['title' => __('Linked person'), 'side' => 'right', 'fields' => [
                self::relation('person_id', __('Person'), 'personen', ['required' => true, 'autofocus' => true]),
            ]],
            // Feedback van aanmelders (klanttevredenheid): gemiddelde sterren over alle beoordeelde meldingen
            ...(FeedbackService::settings()['enabled'] ? [['title' => __('Feedback'), 'side' => 'right', 'existingOnly' => true, 'fields' => [
                self::text('feedback_rating', __('Rating'), ['readonly' => true, 'help' => __('Average of the stars given by requesters. All tickets are in the Star parade.')]),
            ]]] : []),
            ['title' => __('Tasks'), 'side' => 'right', 'fields' => [
                ['name' => 'tasks', 'label' => __('Tasks'), 'type' => 'checkboxes', 'hideLabel' => true,
                    'options' => collect(User::TASKS)->map(fn ($l, $v) => ['value' => $v, 'label' => __($l)])->values()->all()],
            ]],
            // Rechten (administratorrechten + rechten via behandelaarsgroepen)
            ['title' => __('Permission details'), 'tab' => __('Permissions'), 'wide' => true, 'existingOnly' => true, 'fields' => [
                ['name' => 'effective_permissions', 'label' => __('Permissions'), 'type' => 'permissions', 'hideLabel' => true, 'readonly' => true,
                    'catalog' => Permissions::visibleCatalog(), 'actions' => Permissions::actions()],
            ]],
        ];
    }

    public function virtualFields(): array
    {
        return ['groups', 'effective_permissions', 'feedback_rating', ...array_map(fn ($f) => "p_{$f}", self::PERSON_FIELDS)];
    }

    public function values(Model $m): array
    {
        $person = $m->person;
        $values = parent::values($m);
        foreach (self::PERSON_FIELDS as $f) {
            $values["p_{$f}"] = $person?->{$f};
        }
        $values['effective_permissions'] = (object) $m->permissions();
        $values['tasks'] = $m->tasks ?? [];
        $values['can_login'] = (bool) $m->can_login;
        $values['feedback_rating'] = FeedbackService::label(FeedbackService::ratingFor($m)) ?? __('No ratings yet');

        return $values;
    }

    public function tabs(Model $m): array
    {
        $rights = $m->operatorGroups()->with('permissionGroups')->get()->flatMap->permissionGroups->unique('id')->sortBy('name')->values();
        $direct = $m->permissionGroups()->orderBy('name')->get();
        foreach ([...$rights, ...$direct] as $r) {
            $r->operator_groups_count = $r->operatorGroups()->count();
        }

        return [
            RelatedList::make('behandelaarsgroepen', __('Operator groups'), $m->operatorGroups()->with('permissionGroups')->withCount('operators')->orderBy('name')->get(), OperatorGroupResource::class, pivot: 'operatorGroups'),
            RelatedList::make('rechtengroepen', __('Permission groups'), $direct, PermissionGroupResource::class, pivot: 'permissionGroups'),
            RelatedList::make('rechten-via-groepen', __('Permission groups via operator groups'), $rights, PermissionGroupResource::class),
        ];
    }

    public function actions(Model $m): array
    {
        $actor = request()->user();
        $actions = [];
        if ($actor?->permits('relations.persons', 'read') && $m->person_id) {
            $actions[] = ['label' => __('Open person'), 'icon' => 'users', 'url' => '/personen/'.$m->person_id, 'button' => true];
        }
        // Tweestapsverificatie kwijt (nieuwe telefoon, geen herstelcodes): resetten, bij de volgende inlog stelt hij het opnieuw in
        if ($m->two_factor_secret && $actor?->permits('admin.operator_passwords', 'write') && (! $m->isSaasAdmin() || $actor->isSaasAdmin())) {
            $actions[] = ['label' => __('Reset two-step verification'), 'icon' => 'permission', 'url' => "/behandelaars/{$m->id}/tweestapsverificatie-resetten", 'method' => 'post'];
        }
        // Mailen in TicketFox (nooit Outlook): submenu met nieuwe e-mail, resetlink en handmatige mailsjablonen
        if (filled($m->email) && ! $m->archived_at && CardMailController::allowed($actor)) {
            $reset = $m->can_login && ! $m->archived_at && $actor->permits('admin.operator_passwords', 'write') && (! $m->isSaasAdmin() || $actor->isSaasAdmin());
            $actions[] = ['label' => __('Send email'), 'icon' => 'mail', 'url' => "/behandelaars/{$m->id}/mail",
                'children' => CardMailController::menu("/behandelaars/{$m->id}", $reset ? __('Reset link') : null, "/behandelaars/{$m->id}/uitnodiging?reset=1")];
        }
        if ($actor?->permits('admin.operators', 'write')) {
            $wait = LoginThrottle::accountBlockedFor($m, null);
            $actions[] = ['label' => ($wait ? __('Reset login attempts (blocked, :minutes min left)', ['minutes' => (int) ceil($wait / 60)]) : __('Reset login attempts')), 'icon' => 'permission',
                'url' => "/behandelaars/{$m->id}/inlogpogingen-resetten", 'method' => 'post'];
        }

        return $actions;
    }

    public function rules(?Model $model): array
    {
        return [
            'person_id' => ['required', 'integer', Rule::exists('persons', 'id'), Rule::unique('users', 'person_id')->ignore($model?->getKey())],
            'groups' => ['array'],
            'groups.*' => ['integer', Rule::exists('operator_groups', 'id')],
            'can_login' => ['boolean'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'tasks' => ['array'],
            'tasks.*' => [Rule::in(array_keys(User::TASKS))],
            'p_last_name' => ['sometimes', 'required', 'string', 'max:100'],
            ...collect(self::PERSON_FIELDS)->reject(fn ($f) => in_array($f, ['last_name', 'organisation_id', 'location_id'], true))
                ->mapWithKeys(fn ($f) => ["p_{$f}" => ['nullable', 'string', 'max:150']])->all(),
            'p_organisation_id' => ['nullable', 'integer', Rule::exists('organisations', 'id')],
            'p_location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
        ];
    }

    public function fill(Model $model, array $data): void
    {
        $isNew = ! $model->exists;
        $actor = request()->user();

        // De beheerrol gaat via de rechtengroep SaaS Admin, niet via een vinkje
        unset($data['is_admin']);

        unset($data['email']);
        $model->fill(collect($data)->only($this->fillable())->all());
        $person = Person::findOrFail($model->person_id);

        // Persoonsgegevens op de behandelaarskaart → direct op de persoon (alleen bestaande kaart, alleen meegestuurde velden)
        if (! $isNew) {
            $personData = collect(self::PERSON_FIELDS)->filter(fn ($f) => array_key_exists("p_{$f}", $data))->mapWithKeys(fn ($f) => [$f => $data["p_{$f}"] === '' ? null : $data["p_{$f}"]])->all();
            if ($personData && $actor?->permits('relations.persons', 'write')) {
                $person->fill($personData)->save();
            }
        }
        // Naam en e-mailadres komen van de persoon: daarmee logt de behandelaar in en krijgt hij de uitnodiging
        $model->name = Names::format($person->first_name, $person->name_prefix, $person->last_name);
        $email = Str::lower(trim((string) $person->email));
        if ($email !== '') {
            if (User::where('email', $email)->whereKeyNot($model->getKey())->exists()) {
                throw ValidationException::withMessages(['person_id' => __('This person\'s email address is already used by another operator.')]);
            }
            $model->email = $email;
        }
        if (! $model->email) {
            throw ValidationException::withMessages(['person_id' => __('This person does not have an email address yet. Add it to the person card first: the operator uses it to log in and receives the invitation there.')]);
        }
        if ($isNew) {
            $model->password = Str::password(40);
        }
        $model->save();

        if (array_key_exists('groups', $data)) {
            Audit::relation($model, 'operatorGroups', 'Operator groups', fn () => $model->operatorGroups()->sync($data['groups'] ?? []));
        }

        // Nooit vanzelf uitnodigen: het tabblad met de uitnodiging opent, versturen of weggooien
        if ($isNew && ($model->can_login ?? true)) {
            session()->push('open_tabs', "/behandelaars/{$model->getKey()}/uitnodiging");
        }
    }

    public function cannotArchive(Model $m): ?string
    {
        if ($m->is(request()->user())) {
            return __('You cannot archive yourself.');
        }
        if ($m->isSaasAdmin() && User::query()->active()->saasAdmins()->count() <= 1) {
            return __('At least one active SaaS Admin must remain.');
        }

        return null;
    }

    public function title(Model $m): string
    {
        return $m->name;
    }

    public function subtitle(Model $m): ?string
    {
        return $m->person?->number;
    }

    public function defaults(): array
    {
        return ['can_login' => true, 'tasks' => ['first_line', 'second_line']];
    }
}
