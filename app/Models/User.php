<?php

namespace App\Models;

use App\Contracts\Licensing;
use App\Models\Concerns\Archivable;
use App\Support\Modules;
use App\Support\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property array<string, mixed>|null $preferences
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'phone', 'is_admin', 'person_id', 'tasks', 'hourly_rate', 'can_login'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use Archivable, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected static function booted(): void
    {
        // Licentie voor een maximum aantal behandelaars (beheerportaal → Licentie): niet meer dan er mogen meetellen
        static::saving(fn (User $u) => app(Licensing::class)->guardOperator($u));
    }

    /** Zijbalk-items die standaard zichtbaar zijn. */
    /** Taken van een behandelaar, bepalen in welke keuzelijsten hij verschijnt. */
    public const TASKS = [
        'installer' => 'Installer',
        'first_line' => 'First-line ticket operator',
        'second_line' => 'Second-line ticket operator',
        'external' => 'External help desk party',
        'knowledge' => 'Knowledge base manager',
        'account_manager' => 'Account manager',
        'changes' => 'Change operator',
        'problems' => 'Problem operator',
        'tasks' => 'Task operator',
    ];

    public const DEFAULT_RAIL = ['bookmarks', 'taskboard', 'planning', 'new_ticket_first', 'new_ticket_second', 'new_major_ticket', 'knowledge', 'assets', 'persons'];

    /** Alle items die een operator aan de zijbalk kan toevoegen (Zoeken staat altijd vast). */
    public const RAIL_ITEMS = [
        // Hulpmiddelen
        'bookmarks', 'taskboard', 'planning', 'kanban', 'change_calendar',
        // Nieuwe kaarten
        'new_ticket_first', 'new_ticket_second', 'new_person', 'new_person_group', 'new_organisation', 'new_location',
        'new_asset', 'new_change', 'new_problem', 'new_knowledge',
        // Overzichten
        'tickets_first', 'tickets_second', 'persons', 'person_groups', 'organisations', 'locations', 'assets',
        'knowledge', 'changes', 'change_activities', 'change_templates', 'problems', 'known_errors', 'reports', 'portal_services',
        // Beheer
        'operators', 'operator_groups', 'permission_groups', 'new_operator',
        // Aanvulling snelstartbalk
        'tickets_all', 'standard_solutions', 'new_standard_solution', 'news', 'new_news', 'rooms', 'new_room', 'new_portal_service',
        'day_schedules', 'new_day_schedule', 'planning_roles', 'new_planning_role', 'appointments', 'new_operator_group', 'new_permission_group',
        'actions', 'dashboard', 'settings',
        // Later toegevoegde knoppen (moeten hier ook staan, anders wordt opslaan van de zijbalk geweigerd)
        'new_major_ticket', 'new_supplier', 'suppliers', 'tickets_stars', 'tenant',
        'tasks', 'new_task', 'task_series', 'new_task_series', 'contracts', 'new_contract', 'agreements',
    ];

    /** To do-knoppen: lijst × toewijzing ("van"-filter van meldingen). */
    public const TODO_VARIANTS = ['mij', 'groepen', 'eigen-groepen', 'mijn-bakken', 'niet-toegewezen', 'eigen-groepen-niet', 'mijn-bakken-niet', 'alle'];

    /** @return list<string> */
    public static function railItems(): array
    {
        $todo = [];
        foreach (['first', 'second', 'all'] as $list) {
            foreach (self::TODO_VARIANTS as $van) {
                $todo[] = "todo_{$list}_".str_replace('-', '_', $van);
            }
        }

        return [...self::RAIL_ITEMS, ...$todo];
    }

    public function operatorGroups(): BelongsToMany
    {
        return $this->belongsToMany(OperatorGroup::class);
    }

    /** Rechtstreeks gekoppelde rechtengroepen (naast die via behandelaarsgroepen). */
    public function permissionGroups(): BelongsToMany
    {
        return $this->belongsToMany(PermissionGroup::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** @var array<string, list<string>>|null */
    protected ?array $resolvedPermissions = null;

    protected ?bool $resolvedSaasAdmin = null;

    /**
     * SaaS Admin = lid van de rechtengroep "SaaS Admin" (rechtstreeks of via een actieve behandelaarsgroep).
     * Dat is de beheerrol: altijd beheerrechten, acties van anderen bewerken, wachtwoorden van beheerders instellen.
     */
    public function isSaasAdmin(): bool
    {
        return $this->resolvedSaasAdmin ??= $this->exists && static::query()->saasAdmins()->whereKey($this->getKey())->exists();
    }

    public function scopeSaasAdmins(Builder $q): Builder
    {
        $group = fn ($p) => $p->active()->where('name', PermissionGroup::SAAS_ADMIN);

        return $q->where(fn ($w) => $w->whereHas('permissionGroups', $group)
            ->orWhereHas('operatorGroups', fn ($g) => $g->active()->whereHas('permissionGroups', $group)));
    }

    /**
     * Alle rechten van deze behandelaar: samengevoegd uit de rechtengroepen van zijn behandelaarsgroepen.
     * SaaS Admins hebben altijd de beheerrechten.
     *
     * @return array<string, list<string>>
     */
    public function permissions(): array
    {
        if ($this->resolvedPermissions !== null) {
            return $this->resolvedPermissions;
        }

        // SaaS Admin: altijd alle rechten (niet instelbaar), zodat je jezelf nooit kunt buitensluiten.
        // Alleen uitgeschakelde functies vallen hieronder alsnog weg. Anderen: via bak → rechtengroep.
        $merged = [];
        if ($this->isSaasAdmin()) {
            $merged = Permissions::all();
        }

        $groups = PermissionGroup::query()->active()
            ->where(fn ($q) => $q
                ->whereHas('operatorGroups', fn ($q) => $q->active()->whereHas('operators', fn ($q) => $q->whereKey($this->id)))
                ->orWhereHas('operators', fn ($q) => $q->whereKey($this->id)))
            ->get();

        foreach ($groups as $group) {
            foreach ($group->permissions ?? [] as $item => $actions) {
                $merged[$item] = array_values(array_unique([...($merged[$item] ?? []), ...$actions]));
            }
        }

        // Uitgeschakelde functies (Instellingen → Functies): rechten vervallen, dus alles daarvan verdwijnt
        $merged = array_filter($merged, fn ($item) => ! Modules::blocksPermission($item), ARRAY_FILTER_USE_KEY);

        return $this->resolvedPermissions = $merged;
    }

    /** Behandelaars die meetellen (bv. voor een licentie): actief, met toegang. */
    public static function operatorsInUse(): int
    {
        return static::query()->active()->where('can_login', true)->count();
    }

    public function permits(string $item, string $action = 'read'): bool
    {
        return in_array($action, $this->permissions()[$item] ?? [], true);
    }

    /**
     * Rechten op middelen van een bepaalde middelsoort: het algemene recht "Middelen" geldt voor alle soorten,
     * het recht per middelsoort (assets.type.{id}) geeft daarbovenop rechten op alleen die soort.
     */
    public function permitsAssetType(?int $typeId, string $action = 'read'): bool
    {
        return $this->permits('assets.assets', $action) || ($typeId && $this->permits('assets.type.'.$typeId, $action));
    }

    /** Middelsoorten waarop deze actie mag: null = alle soorten (algemeen recht). @return list<int>|null */
    public function assetTypesFor(string $action = 'read'): ?array
    {
        if ($this->permits('assets.assets', $action)) {
            return null;
        }
        $ids = [];
        foreach ($this->permissions() as $item => $actions) {
            if (str_starts_with($item, 'assets.type.') && in_array($action, $actions, true)) {
                $ids[] = (int) substr($item, 12);
            }
        }

        return $ids;
    }

    /** Mag iets in Asset Management (algemeen of voor minstens één middelsoort). */
    public function permitsAnyAsset(string $action = 'read'): bool
    {
        return $this->assetTypesFor($action) !== [];
    }

    public function preference(string $key, mixed $default = null): mixed
    {
        return data_get($this->preferences ?? [], $key, $default);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_default_account' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'preferences' => 'array',
            'is_admin' => 'boolean',
            'tasks' => 'array',
            'can_login' => 'boolean',
            'password_must_change' => 'boolean',
            'hourly_rate' => 'decimal:2',
        ];
    }
}
