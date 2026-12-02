<?php

namespace App\Support;

use App\Models\AssetHistory;
use App\Models\AuditLog;
use App\Models\ChangePhaseLog;
use App\Models\ImportBatch;
use App\Models\ImportBatchItem;
use App\Models\KnowledgeItemView;
use App\Models\MailImportLog;
use App\Models\OperatorNotification;
use App\Models\Person;
use App\Models\Tenant;
use App\Models\TicketHistory;
use App\Models\User;
use App\Resources\Registry;
use App\Services\TicketService;
use Carbon\Carbon;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Auditlog: legt automatisch elke wijziging aan elk model vast (aangemaakt, gewijzigd, gearchiveerd, verwijderd;
 * per veld oud → nieuw), plus inloggen/uitloggen, koppelingen, exports en andere expliciete acties.
 * Zichtbaar in het hoofdmenu → Auditlog (recht Beheer → Auditlog inzien).
 */
class Audit
{
    /** Modellen die niet gelogd worden: zelf al een logboek, of puur technisch/persoonlijk. */
    public const IGNORED_MODELS = [
        AuditLog::class, TicketHistory::class, AssetHistory::class, ChangePhaseLog::class, MailImportLog::class,
        OperatorNotification::class, KnowledgeItemView::class, Tenant::class, ImportBatch::class, ImportBatchItem::class,
    ];

    /** Extra modellen die niet gelogd worden (bv. accounts van het beheerportaal, toegevoegd door TicketFox Cloud). @var list<class-string> */
    public static array $ignoredModels = [];

    /** Kolommen die nooit gelogd worden (overal). */
    public const IGNORED_COLUMNS = ['id', 'created_at', 'updated_at', 'remember_token', 'created_by', 'updated_by'];

    /** Per model: kolommen die alleen ruis geven (voorkeuren, tellers die het systeem bijhoudt). */
    public const IGNORED_MODEL_COLUMNS = [
        User::class => ['preferences'],
    ];

    /** Geheime kolommen: alleen "gewijzigd" loggen, nooit de waarde. */
    public const SECRET_COLUMNS = [
        'password', 'two_factor_secret', 'two_factor_recovery_codes', 'ssp_password', 'ms_client_secret', 'token', 'token_hash', 'client_secret',
    ];

    /** Leesbare namen van kaartsoorten die geen Resource hebben (Engelse brontekst; vertaald in typeName()). */
    public const TYPE_NAMES = [
        'Asset' => 'Asset', 'AssetType' => 'Asset template', 'AssetField' => 'Asset field', 'AssetAssignment' => 'Asset assignment',
        'AssetRelation' => 'Asset relation', 'Attachment' => 'Attachment', 'CardAction' => 'Action', 'Category' => 'Category',
        'ChangeActivityApprover' => 'Activity approver', 'ChangeTemplate' => 'Change template', 'KnowledgeFolder' => 'Knowledge folder',
        'KnowledgeItem' => 'Knowledge article', 'LookupValue' => 'Lookup list value', 'MailAction' => 'Mail action', 'ActionEvent' => 'Trigger (automations)',
        'PortalApproval' => 'Approval (portal)', 'PortalForm' => 'Portal form', 'PortalService' => 'Portal service', 'RosterDay' => 'Roster day',
        'RosterPattern' => 'Roster pattern', 'Setting' => 'Setting', 'StandardSolution' => 'Standard solution', 'TicketAction' => 'Action/request',
        'TicketEmail' => 'Email on ticket', 'Ticket' => 'Ticket', 'User' => 'Operator', 'Person' => 'Person',
    ];

    /** Adres van de kaart per soort (voor doorklikken in de auditlog); Resources leveren hun eigen adres. */
    public const URLS = [
        'Ticket' => '/meldingen/', 'Asset' => '/assets/', 'AssetType' => '/assets/sjablonen/', 'KnowledgeItem' => '/kennis/',
        'StandardSolution' => '/standaardoplossingen/', 'PortalService' => '/portaaldiensten/', 'ChangeTemplate' => '/wijzigingssjablonen/',
        'Change' => '/wijzigingen/', 'Problem' => '/problemen/', 'ChangeActivity' => '/activiteiten/', 'Task' => '/taken/', 'TaskSeries' => '/takenreeksen/',
    ];

    /** Kolommen die naar een bovenliggende kaart wijzen (bv. actie → melding), in volgorde van voorkeur. */
    protected const PARENT_KEYS = ['ticket_id', 'asset_id', 'change_activity_id', 'change_id', 'problem_id', 'portal_service_id', 'user_id'];

    /** Engelse brontekst; vertaald via eventLabel() / events(). */
    public const EVENTS = [
        'created' => 'Created', 'updated' => 'Changed', 'deleted' => 'Deleted', 'archived' => 'Archived', 'restored' => 'Unarchived',
        'linked' => 'Linked', 'unlinked' => 'Unlinked', 'login' => 'Logged in', 'logout' => 'Logged out', 'login_failed' => 'Login failed',
        'lockout' => 'Blocked (too many failures)', 'password_reset' => 'Password reset', '2fa_enabled' => 'Two-factor authentication on',
        '2fa_disabled' => 'Two-factor authentication off', 'two_factor_reset' => 'Two-factor authentication reset', 'exported' => 'Exported', 'sent' => 'Sent',
        'environment_export' => 'Environment export started', 'environment_export_download' => 'Environment export downloaded',
    ];

    protected static int $muted = 0;

    /** @var array{source: string, description: ?string}|null Bron en toelichting zolang bv. een import loopt */
    protected static ?array $context = null;

    /** @var array<string, bool> */
    protected static array $ready = [];

    /** @var array<string, ?string> */
    protected static array $labels = [];

    /** @var array<class-string, class-string>|null */
    protected static ?array $resources = null;

    public static function register(): void
    {
        Event::listen(['eloquent.created: *', 'eloquent.updated: *', 'eloquent.deleted: *'], function (string $name, array $payload) {
            if (($model = $payload[0] ?? null) instanceof Model) {
                static::model(Str::between($name, 'eloquent.', ':'), $model);
            }
        });

        Event::listen(Login::class, fn (Login $e) => static::auth('login', $e->user, $e->remember ? 'Automatic (remembered)' : null, $e->guard));
        Event::listen(Logout::class, fn (Logout $e) => $e->user && static::auth('logout', $e->user, null, $e->guard));
        Event::listen(PasswordReset::class, fn (PasswordReset $e) => static::auth('password_reset', $e->user));
        Event::listen(Failed::class, function (Failed $e) {
            $login = (string) ($e->credentials['email'] ?? $e->credentials['login'] ?? $e->credentials['username'] ?? '');
            static::write('login_failed', $e->user instanceof Model ? $e->user : null, [], $e->guard === 'portal' ? 'Self-service portal' : null,
                ['type' => 'unknown', 'id' => null, 'name' => $login ?: 'Unknown']);
        });
        Event::listen(Lockout::class, fn (Lockout $e) => static::write('lockout', null, [], null,
            ['type' => 'unknown', 'id' => null, 'name' => (string) ($e->request->input('email') ?: 'Unknown')]));
        Event::listen(TwoFactorAuthenticationConfirmed::class, fn ($e) => static::auth('2fa_enabled', $e->user));
        Event::listen(TwoFactorAuthenticationDisabled::class, fn ($e) => static::auth('2fa_disabled', $e->user));
        Event::listen(TwoFactorAuthenticationFailed::class, fn ($e) => $e->user instanceof Model
            && static::write('login_failed', $e->user, [], 'Incorrect two-factor authentication code', static::actorOf($e->user)));
    }

    /** Niets loggen binnen $callback (bv. standaardinrichting van een nieuwe omgeving). */
    public static function mute(callable $callback): mixed
    {
        static::$muted++;
        try {
            return $callback();
        } finally {
            static::$muted--;
        }
    }

    /** Alles binnen $callback vastleggen met een eigen bron (bv. 'import') en toelichting (bv. de bestandsnaam). */
    public static function withSource(string $source, ?string $description, callable $callback): mixed
    {
        $previous = static::$context;
        static::$context = ['source' => $source, 'description' => $description];
        try {
            return $callback();
        } finally {
            static::$context = $previous;
        }
    }

    /**
     * Expliciete actie vastleggen (export, verzonden mail, …).
     *
     * @param  list<array{f: string, o: ?string, n: ?string}>  $changes
     */
    public static function record(string $event, ?Model $subject = null, array $changes = [], ?string $description = null): void
    {
        static::write($event, $subject, $changes, $description);
    }

    /** Kaart gekoppeld aan / ontkoppeld van een andere kaart (bv. asset aan melding). */
    public static function linked(Model $owner, Model $target, bool $unlink = false): void
    {
        $label = static::label($target);
        // Veldnaam als Engelse brontekst opslaan; vertaald bij het tonen (fieldLabel())
        static::write($unlink ? 'unlinked' : 'linked', $owner, [[
            'f' => App::withLocale('en', fn () => static::typeName(class_basename($target))), 'o' => $unlink ? $label : null, 'n' => $unlink ? null : $label,
        ]]);
    }

    /**
     * Koppeltabel bijwerken en het verschil vastleggen (bv. behandelaarsgroepen van een behandelaar).
     * Geeft het resultaat van $change terug (meestal dat van sync()).
     */
    public static function relation(Model $owner, string $relation, string $field, callable $change): mixed
    {
        $labels = fn () => $owner->{$relation}()->get()->map(fn ($m) => static::label($m))->sort()->values()->all();
        $before = $owner->exists ? $labels() : [];
        $result = $change();
        $after = $labels();
        if ($before !== $after) {
            $removed = array_values(array_diff($before, $after));
            $added = array_values(array_diff($after, $before));
            static::write('updated', $owner, [[
                'f' => $field,
                'o' => $removed ? implode(', ', $removed) : null,
                'n' => $added ? implode(', ', $added) : null,
                'k' => 'relation',
            ]]);
        }

        return $result;
    }

    /* ------------------------------------------------------------------ */

    protected static function model(string $event, Model $model): void
    {
        if (static::$muted || $model instanceof Pivot || in_array($model::class, [...static::IGNORED_MODELS, ...static::$ignoredModels], true)) {
            return;
        }
        // Namen alleen binnen één vastlegging onthouden (een naam kan bij de volgende opslag anders zijn)
        static::$labels = [];

        $changes = [];
        if ($event === 'updated') {
            foreach (array_keys($model->getChanges()) as $col) {
                if (static::ignored($model, $col)) {
                    continue;
                }
                array_push($changes, ...static::diff($model, $col, $model->getRawOriginal($col), $model->getAttributes()[$col] ?? null));
            }
            if (! $changes) {
                return;
            }
            // Alleen archiveren/herstellen → eigen gebeurtenis
            $changed = array_keys($model->getChanges());
            if (in_array('archived_at', $changed, true) && ! array_diff($changed, ['archived_at', 'archive_reason_id', 'updated_at'])) {
                $event = $model->getAttributes()['archived_at'] ? 'archived' : 'restored';
            }
        } else {
            // Aangemaakt / verwijderd: momentopname van de gevulde velden
            foreach ($model->getAttributes() as $col => $value) {
                if ($value === null || $value === '' || static::ignored($model, $col)) {
                    continue;
                }
                foreach (static::diff($model, $col, null, $value) as $c) {
                    $changes[] = $event === 'deleted' ? ['f' => $c['f'], 'o' => $c['n'], 'n' => null] : $c;
                }
            }
        }

        static::write($event, $model, $changes);
    }

    protected static function auth(string $event, mixed $user, ?string $description = null, ?string $guard = null): void
    {
        if (! $user instanceof Model) {
            return;
        }
        if ($guard === 'portal') {
            $description = trim('Self-service portal '.($description ? "· {$description}" : ''));
        }
        static::write($event, $user, [], $description, static::actorOf($user));
    }

    /**
     * @param  list<array<string, mixed>>  $changes
     * @param  array{type: string, id: ?int, name: ?string}|null  $actor
     */
    protected static function write(string $event, ?Model $subject, array $changes, ?string $description = null, ?array $actor = null): void
    {
        if (static::$muted || ! function_exists('tenant') || ! tenant() || ! static::ready()) {
            return;
        }
        try {
            $actor ??= static::actor();
            [$parentType, $parentId, $parentLabel] = $subject ? static::parent($subject) : [null, null, null];
            $request = static::httpRequest();

            $row = [
                'created_at' => now()->format('Y-m-d H:i:s.v'),
                'actor_type' => $actor['type'],
                'actor_id' => $actor['id'],
                'actor_name' => Str::limit((string) $actor['name'], 195),
                'event' => $event,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject ? (string) $subject->getKey() : null,
                'subject_label' => $subject ? Str::limit((string) static::label($subject), 295) : null,
                'parent_type' => $parentType,
                'parent_id' => $parentId !== null ? (string) $parentId : null,
                'parent_label' => $parentLabel ? Str::limit($parentLabel, 295) : null,
                'changes' => $changes ? json_encode(array_slice($changes, 0, 80), JSON_UNESCAPED_UNICODE) : null,
                'description' => ($description ??= static::$context['description'] ?? null) ? Str::limit($description, 495) : null,
                'source' => static::$context['source'] ?? static::source($request),
                'ip' => $request?->ip(),
                'url' => $request ? Str::limit($request->method().' /'.ltrim($request->path(), '/'), 295) : null,
            ];
            // Eigen savepoint: een mislukte logregel mag de omliggende transactie (de echte opslag) nooit afbreken
            DB::transaction(fn () => DB::table('audit_logs')->insert($row));
        } catch (\Throwable $e) {
            // De auditlog mag een handeling nooit laten mislukken
            report($e);
        } finally {
            static::$labels = [];
        }
    }

    protected static function ready(): bool
    {
        $key = (string) tenant('id');

        // Alleen "bestaat" onthouden: een nieuwe omgeving krijgt de tabel pas na haar migraties
        if (! isset(static::$ready[$key]) && Schema::hasTable('audit_logs')) {
            static::$ready[$key] = true;
        }

        return static::$ready[$key] ?? false;
    }

    /** Na migraties/testen opnieuw controleren of de tabel bestaat. */
    public static function flush(): void
    {
        static::$ready = [];
        static::$labels = [];
    }

    /** Het webverzoek waarbinnen dit gebeurt (null bij geplande taken, mailimport en de wachtrij). */
    protected static function httpRequest(): ?Request
    {
        $request = app('request');

        return ! app()->runningInConsole() || $request->route() ? $request : null;
    }

    /** @return array{type: string, id: ?int, name: ?string} */
    protected static function actor(): array
    {
        try {
            if ($user = Auth::guard('web')->user()) {
                return ['type' => 'operator', 'id' => $user->getKey(), 'name' => $user->name];
            }
            if ($person = Auth::guard('portal')->user()) {
                return static::actorOf($person);
            }
        } catch (\Throwable) {
            // geen sessie beschikbaar
        }
        $command = static::httpRequest() ? null : ($_SERVER['argv'][1] ?? null);

        return ['type' => 'system', 'id' => null, 'name' => 'System'.($command && ! str_contains($command, '/') ? " ({$command})" : '')];
    }

    /** @return array{type: string, id: ?int, name: ?string} */
    protected static function actorOf(Model $user): array
    {
        return $user instanceof Person
            ? ['type' => 'person', 'id' => $user->getKey(), 'name' => static::label($user)]
            : ['type' => 'operator', 'id' => $user->getKey(), 'name' => $user->getAttribute('name')];
    }

    protected static function source(?Request $request): string
    {
        if (! $request) {
            return in_array('queue:work', $_SERVER['argv'] ?? [], true) ? 'wachtrij' : 'systeem';
        }

        return $request->is('portaal', 'portaal/*') ? 'portaal' : 'web';
    }

    protected static function ignored(Model $model, string $col): bool
    {
        return in_array($col, static::IGNORED_COLUMNS, true)
            || in_array($col, static::IGNORED_MODEL_COLUMNS[$model::class] ?? [], true);
    }

    /**
     * Verschil van één kolom als leesbare regels. JSON-kolommen (instellingen, rechten) per sleutel.
     *
     * @return list<array{f: string, o: ?string, n: ?string}>
     */
    protected static function diff(Model $model, string $col, mixed $old, mixed $new): array
    {
        $field = static::fieldName($col);
        if (in_array($col, static::SECRET_COLUMNS, true)) {
            return [['f' => $field, 'o' => null, 'n' => $new === null ? '(cleared)' : '(changed)']];
        }

        $oldJson = static::json($old);
        $newJson = static::json($new);
        if ((is_array($oldJson) && array_is_list($oldJson) === false) || (is_array($newJson) && array_is_list($newJson) === false)) {
            $oldJson = is_array($oldJson) ? $oldJson : [];
            $newJson = is_array($newJson) ? $newJson : [];
            $out = [];
            foreach (array_unique([...array_keys($oldJson), ...array_keys($newJson)]) as $key) {
                $o = $oldJson[$key] ?? null;
                $n = $newJson[$key] ?? null;
                if ($o !== $n) {
                    $out[] = ['f' => "{$field}: {$key}", 'o' => static::value($o), 'n' => static::value($n)];
                }
            }

            return $out;
        }

        $o = static::display($model, $col, $old);
        $n = static::display($model, $col, $new);

        return $o === $n ? [] : [['f' => $field, 'o' => $o, 'n' => $n]];
    }

    protected static function json(mixed $v): mixed
    {
        if (is_array($v)) {
            return $v;
        }
        if (is_string($v) && $v !== '' && ($v[0] === '{' || $v[0] === '[')) {
            $d = json_decode($v, true);

            return json_last_error() === JSON_ERROR_NONE ? $d : $v;
        }

        return $v;
    }

    protected static function display(Model $model, string $col, mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if ($model->hasCast($col, ['bool', 'boolean'])) {
            return filter_var($v, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
        }
        if (($label = static::foreign($model, $col, $v)) !== null) {
            return $label;
        }
        if (is_string($v) && (str_ends_with($col, '_at') || $model->hasCast($col, ['datetime', 'immutable_datetime']))) {
            try {
                return Carbon::parse($v)->format('d-m-Y H:i');
            } catch (\Throwable) {
                // geen datum
            }
        }
        if (is_string($v) && $model->hasCast($col, ['date', 'immutable_date'])) {
            try {
                return Carbon::parse($v)->format('d-m-Y');
            } catch (\Throwable) {
                // geen datum
            }
        }

        return static::value(static::json($v));
    }

    protected static function value(mixed $v): ?string
    {
        if ($v === null || $v === '' || $v === []) {
            return null;
        }
        if (is_bool($v)) {
            return $v ? 'Yes' : 'No';
        }
        if (is_array($v)) {
            $v = array_is_list($v) && ! array_filter($v, 'is_array') ? implode(', ', $v) : json_encode($v, JSON_UNESCAPED_UNICODE);
        }
        $text = (string) $v;
        if ($text !== strip_tags($text)) {
            $text = html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/div|\/li)[^>]*>/i', ' ', $text)));
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', $text)), 500);
    }

    /** Verwijzing (…_id) naar een andere kaart → naam van die kaart. */
    protected static function foreign(Model $model, string $col, mixed $id): ?string
    {
        if (! str_ends_with($col, '_id') || ! is_numeric($id)) {
            return null;
        }
        $rel = static::belongsTo($model, Str::camel(substr($col, 0, -3)), $col);

        return $rel ? (static::labelFor($rel->getRelated()::class, (int) $id) ?? "#{$id}") : null;
    }

    /** Alleen echte BelongsTo-relaties (op return type), zodat we nooit een gewone methode aanroepen. */
    protected static function belongsTo(Model $model, string $method, string $col): ?BelongsTo
    {
        if (! method_exists($model, $method)) {
            return null;
        }
        try {
            $ref = new ReflectionMethod($model, $method);
            $type = $ref->getReturnType();
            if ($ref->getNumberOfRequiredParameters() > 0 || ! $type instanceof ReflectionNamedType || ! is_a($type->getName(), BelongsTo::class, true)) {
                return null;
            }
            $rel = $model->{$method}();

            return $rel instanceof BelongsTo && $rel->getForeignKeyName() === $col ? $rel : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{0: ?string, 1: ?int, 2: ?string} */
    protected static function parent(Model $model): array
    {
        $main = array_key_exists($model::class, static::resources()) || isset(static::URLS[class_basename($model)]);
        if ($main && class_basename($model) !== 'ChangeActivity') {
            return [null, null, null];
        }
        // Morph (bijlage, actie bij probleem/wijziging): attachable_* of subject_*
        foreach (['attachable', 'subject'] as $morph) {
            $type = $model->getAttribute("{$morph}_type");
            $id = $model->getAttribute("{$morph}_id");
            if ($type && $id && class_exists($type) && is_a($type, Model::class, true)) {
                return [class_basename($type), (int) $id, static::labelFor($type, (int) $id)];
            }
        }
        foreach (static::PARENT_KEYS as $col) {
            $id = $model->getAttribute($col);
            if ($id && ($rel = static::belongsTo($model, Str::camel(substr($col, 0, -3)), $col))) {
                $class = $rel->getRelated()::class;

                return [class_basename($class), (int) $id, static::labelFor($class, (int) $id)];
            }
        }

        return [null, null, null];
    }

    protected static function labelFor(string $class, int $id): ?string
    {
        $key = "{$class}#{$id}";
        if (! array_key_exists($key, static::$labels)) {
            $m = $class::query()->withoutGlobalScopes()->find($id);
            static::$labels[$key] = $m ? static::label($m) : null;
        }

        return static::$labels[$key];
    }

    /** Leesbare naam van een kaart: titel van de Resource, anders nummer + naam/omschrijving. */
    public static function label(Model $m): string
    {
        if ($res = static::resources()[$m::class] ?? null) {
            try {
                $title = (new $res)->title($m);
                if ($title !== '') {
                    return $title;
                }
            } catch (\Throwable) {
                // val terug op de algemene naam
            }
        }
        $attrs = $m->getAttributes();
        $name = null;
        foreach (['name', 'subject', 'title', 'label', 'key'] as $a) {
            if (array_key_exists($a, $attrs) && filled($attrs[$a])) {
                $name = static::value($attrs[$a]);
                break;
            }
        }
        // Zonder naam (actie, e-mail, …): begin van de tekst
        if ($name === null && filled($attrs['body'] ?? null)) {
            $name = Str::limit((string) static::value($attrs['body']), 80);
        }
        $label = trim(($attrs['number'] ?? '').' '.($name ?? ''));

        return $label !== '' ? Str::limit($label, 200) : '#'.$m->getKey();
    }

    /** @return array<class-string, class-string> model → Resource */
    protected static function resources(): array
    {
        return static::$resources ??= collect(Registry::all())->mapWithKeys(fn ($r) => [$r::model() => $r])->all();
    }

    public static function typeName(?string $basename): ?string
    {
        if (! $basename) {
            return null;
        }
        foreach (static::resources() as $model => $res) {
            if (class_basename($model) === $basename) {
                return $res::singular();
            }
        }

        return isset(static::TYPE_NAMES[$basename]) ? __(static::TYPE_NAMES[$basename]) : Str::headline($basename);
    }

    public static function url(?string $basename, int|string|null $id): ?string
    {
        if (! $basename || ! is_numeric($id)) {
            return null;
        }
        if (isset(static::URLS[$basename])) {
            return static::URLS[$basename].$id;
        }
        foreach (static::resources() as $model => $res) {
            if (class_basename($model) === $basename) {
                return '/'.$res::slug().'/'.$id;
            }
        }

        return null;
    }

    /** Vertaald label van een gebeurtenis. */
    public static function eventLabel(?string $event): string
    {
        return isset(static::EVENTS[$event]) ? __(static::EVENTS[$event]) : (string) $event;
    }

    /** @return array<string, string> gebeurtenis => vertaald label */
    public static function events(): array
    {
        return array_map(fn (string $label) => __($label), static::EVENTS);
    }

    /**
     * Opgeslagen veldnaam in de taal van de lezer. Nieuwe regels bevatten de Engelse brontekst (ook "Veld: sleutel" bij
     * JSON-kolommen); oude regels zijn al Nederlands en blijven zoals ze zijn.
     */
    public static function fieldLabel(string $field): string
    {
        if (preg_match('/^(.+?): (.+)$/s', $field, $m) && __($m[1]) !== $m[1]) {
            return __($m[1]).': '.$m[2];
        }

        return __($field);
    }

    /** Vaste waarden die de auditlog zelf schrijft (ja/nee, leeg gemaakt, …) in de taal van de lezer; andere waarden ongewijzigd. */
    public static function valueLabel(?string $value): ?string
    {
        return in_array($value, ['Yes', 'No', '(cleared)', '(changed)'], true) ? __($value) : $value;
    }

    /** Naam van wie het deed: "System (…)" en "Unknown" vertalen, echte namen ongewijzigd. */
    public static function actorLabel(?string $type, ?string $name): string
    {
        if ($name === null || $name === '' || ($type === 'unknown' && $name === 'Unknown')) {
            return __('Unknown');
        }
        if ($type === 'system' && preg_match('/^System( \(.+\))?$/', $name, $m)) {
            return __('System').($m[1] ?? '');
        }

        return $name;
    }

    /** Vaste toelichtingen van de auditlog zelf (inloggen via het portaal, …) vertalen; andere tekst ongewijzigd. */
    public static function descriptionLabel(?string $description): ?string
    {
        if ($description === null) {
            return null;
        }
        $own = ['Self-service portal', 'Automatic (remembered)', 'Incorrect two-factor authentication code'];

        return collect(explode(' · ', $description))->map(fn ($part) => in_array($part, $own, true) ? __($part) : $part)->implode(' · ');
    }

    /** Leesbare veldnaam (Engelse brontekst, zo opgeslagen in de auditlog; vertaald bij tonen via fieldLabel()). */
    public static function fieldName(string $col): string
    {
        static $names = null;
        $names ??= array_merge([
            'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'mobile' => 'Mobile', 'password' => 'Password',
            'is_admin' => 'Application administrator', 'can_login' => 'Can log in', 'archived_at' => 'Archived', 'archive_reason_id' => 'Reason for archiving', 'permissions' => 'Permissions',
            'body' => 'Text', 'request' => 'Request', 'description' => 'Description', 'visible' => 'Visible to requester', 'type' => 'Type',
            'first_name' => 'First name', 'last_name' => 'Last name', 'name_prefix' => 'Surname prefix', 'organisation_id' => 'Organisation',
            'location_id' => 'Site', 'person_id' => 'Person', 'author_id' => 'Author', 'number' => 'Number', 'value' => 'Value',
            'active' => 'Active', 'tasks' => 'Tasks', 'time_spent_minutes' => 'Time spent (min)', 'two_factor_secret' => 'Two-factor authentication',
            'two_factor_recovery_codes' => 'Two-factor authentication recovery codes', 'two_factor_confirmed_at' => 'Two-factor authentication confirmed',
            'ssp_password' => 'Self-service portal password', 'ssp_login' => 'Self-service portal login name', 'data' => 'Data', 'layout' => 'Layout',
            'operational' => 'Operational', 'notes' => 'Notes (annotations)', 'title' => 'Title', 'status' => 'Status', 'position' => 'Order',
            'starts_at' => 'Starts at', 'ends_at' => 'End', 'date' => 'Date', 'key' => 'Key', 'label' => 'Label', 'options' => 'Values',
            'hourly_rate' => 'Hourly rate', 'manager_id' => 'Line manager', 'room_id' => 'Room', 'parent_id' => 'Parent',
            'supplier_id' => 'Supplier', 'main_contact_id' => 'Main contact', 'debtor_number' => 'Debtor number',
        ], TicketService::TRACKED);

        return $names[$col] ?? Str::ucfirst(str_replace('_', ' ', preg_replace('/_id$/', '', $col)));
    }
}
