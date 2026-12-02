<?php

namespace App\Imports;

use App\Models\ImportBatchItem;
use App\Models\User;
use App\Resources\LocationResource;
use App\Resources\OrganisationResource;
use App\Resources\PersonResource;
use App\Resources\Registry;
use App\Resources\Resource;
use App\Resources\SupplierResource;
use App\Support\PersonNumber;
use App\Support\Terminology;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * Import van kaarten met een Resource-beschrijving (personen, organisaties, vestigingen, leveranciers): dezelfde velden,
 * regels en verplichte velden als de kaart zelf, opslaan via Resource::fill().
 */
class ResourceImport extends ImportKind
{
    /** @var array<string, class-string<resource>> */
    public const KINDS = [
        'personen' => PersonResource::class,
        'organisaties' => OrganisationResource::class,
        'vestigingen' => LocationResource::class,
        'leveranciers' => SupplierResource::class,
    ];

    /** Andere kolomnamen (o.a. uit exports van andere servicedesksystemen) die automatisch aan een veld gekoppeld worden. */
    protected const ALIASES = [
        'personen' => [
            'last_name' => ['achternaam', 'surname', 'last name', 'lastname'],
            'first_name' => ['voornaam', 'roepnaam', 'first name', 'firstname'],
            'name_prefix' => ['tussenvoegsel', 'voorvoegsel', 'prefix'],
            'initials' => ['voorletters', 'initialen'],
            'email' => ['e-mail', 'email', 'e-mailadres', 'emailadres', 'mail', 'email address'],
            'phone' => ['telefoon', 'telefoonnummer', 'tel', 'phone', 'phone number'],
            'mobile' => ['mobiel', 'mobiel nummer', 'mobielnummer', 'mobiele telefoon', 'gsm', 'mobile'],
            'number' => ['personeelsnummer', 'klantnummer', 'employee number', 'nummer'],
            'job_title' => ['functie', 'functietitel', 'job title'],
            'department' => ['afdeling', 'department'],
            'cost_centre' => ['kostenplaats', 'budgethouder'],
            'network_login' => ['netwerk login naam', 'netwerkloginnaam', 'inlognaam netwerk', 'loginnaam netwerk', 'network login'],
            'ssp_login' => ['loginnaam', 'inlognaam', 'tas loginnaam', 'gebruikersnaam', 'username'],
            'organisation_id' => ['organisatie', 'bedrijf', 'organisation', 'company'],
            'location_id' => ['vestiging', 'location'],
            'manager_id' => ['manager', 'leidinggevende'],
            'type' => ['soort persoon'],
            'language' => ['taal', 'language'],
            'birth_date' => ['geboortedatum'],
        ],
        'organisaties' => [
            'name' => ['naam', 'organisatie', 'organisatienaam', 'bedrijfsnaam', 'name'],
            'number' => ['nummer', 'klantnummer', 'organisatienummer', 'debiteurnummer'],
            'parent_id' => ['moederorganisatie', 'hoofdorganisatie', 'parent'],
            'street' => ['straat', 'adres', 'bezoekadres'],
            'city' => ['plaats', 'woonplaats', 'stad'],
            'phone' => ['telefoon', 'telefoonnummer'],
            'email' => ['e-mail', 'email', 'e-mailadres'],
        ],
        'vestigingen' => [
            'name' => ['naam', 'vestiging', 'vestigingsnaam', 'name'],
            'organisation_id' => ['organisatie', 'bedrijf'],
            'street' => ['straat', 'adres', 'bezoekadres'],
            'city' => ['plaats', 'stad'],
            'phone' => ['telefoon', 'telefoonnummer'],
        ],
        'leveranciers' => [
            'name' => ['naam', 'leverancier', 'leveranciersnaam', 'name'],
            'debtor_number' => ['debiteurnummer', 'klantnummer'],
            'phone' => ['telefoon', 'telefoonnummer'],
            'email' => ['e-mail', 'email', 'e-mailadres'],
            'city' => ['plaats', 'bezoekadres plaats'],
            'street' => ['straat', 'bezoekadres straat'],
        ],
    ];

    protected Resource $resource;

    /** @var array<string, string> */
    protected array $titles = [];

    public function __construct(protected string $slug)
    {
        $class = self::KINDS[$slug];
        $this->resource = new $class;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function title(): string
    {
        return $this->resource::plural();
    }

    public function singular(): string
    {
        return mb_strtolower($this->resource::singular());
    }

    public function allows(User $user, string $action): bool
    {
        return $this->resource::allows($user, $action);
    }

    public function matchOptions(): array
    {
        $options = match ($this->slug) {
            'personen' => ['email' => __('Email address'), 'ssp_login' => __('Login name'), 'network_login' => __('Network login name'), 'number' => Terminology::personNumber()],
            'organisaties' => ['name' => __('Name'), 'number' => Terminology::organisationNumber()],
            'vestigingen' => ['name' => __('Name (within the organisation, if filled in)')],
            default => ['name' => __('Name'), 'debtor_number' => __('Debtor number')],
        };
        $keys = collect($this->fields())->pluck('key')->all();

        return array_filter($options, fn ($k) => in_array($k, $keys, true), ARRAY_FILTER_USE_KEY);
    }

    public function notes(): array
    {
        return match ($this->slug) {
            'personen' => array_values(array_filter([
                __('Organisation, site and manager are looked up by name (a person also by email address or :number). They must already exist: import organisations and sites first.', ['number' => mb_strtolower(Terminology::personNumber())]),
                PersonNumber::enabled() ? __('Without :number a new person automatically gets the next number.', ['number' => mb_strtolower(Terminology::personNumber())]) : null,
                __('New people get the default values from Settings → People (type, language, access to the portal).'),
            ])),
            'vestigingen' => [__('The organisation is looked up by name and must already exist.')],
            'organisaties' => [__('A parent organisation is looked up by name; it may appear earlier in the same file.')],
            default => [],
        };
    }

    public function fields(): array
    {
        $r = $this->resource;
        $fillable = $r->fillable();
        $rules = $r->rules(null);
        $defaults = $r->defaults();
        $aliases = self::ALIASES[$this->slug] ?? [];
        $out = [];
        foreach ($r->sections() as $section) {
            foreach ($section['fields'] as $f) {
                $name = $f['name'] ?? null;
                if (! $name || ! in_array($name, $fillable, true) || ($f['readonly'] ?? false)) {
                    continue;
                }
                $type = match (true) {
                    ($f['type'] ?? '') === 'checkbox' => 'bool',
                    ($f['type'] ?? '') === 'select' => 'select',
                    ($f['type'] ?? '') === 'relation' => 'relation',
                    ($f['inputType'] ?? '') === 'date' => 'date',
                    ($f['inputType'] ?? '') === 'number' => 'number',
                    default => 'text',
                };
                if ($type === 'relation' && ! Lookups::supports($f['resource'])) {
                    continue;
                }
                $required = in_array('required', (array) ($rules[$name] ?? []), true) && ! array_key_exists($name, $defaults)
                    && ! ($name === 'number' && $this->slug === 'personen' && PersonNumber::enabled());
                $out[] = array_filter([
                    'key' => $name, 'label' => (string) $f['label'], 'section' => $section['title'] ?? null, 'type' => $type,
                    'required' => $required, 'aliases' => $aliases[$name] ?? [],
                    'options' => $type === 'select' ? $f['options'] : null,
                    'resource' => $type === 'relation' ? $f['resource'] : null,
                ], fn ($v) => $v !== null);
            }
        }
        // Dubbele namen (bv. Telefoon bij contact en privé): de eerste houdt de naam, de volgende krijgen de sectie ervoor
        $seen = [];
        foreach ($out as $i => $f) {
            $key = mb_strtolower($f['label']);
            if (isset($seen[$key]) && isset($f['section'])) {
                $out[$i]['label'] = $f['section'].': '.$f['label'];
            }
            $seen[$key] = true;
        }

        return $out;
    }

    public function example(): array
    {
        return match ($this->slug) {
            'personen' => array_filter(['number' => PersonNumber::enabled() ? null : 'P0001', 'first_name' => 'Jan', 'name_prefix' => 'de',
                'last_name' => 'Vries', 'email' => 'jan.devries@voorbeeld.nl', 'phone' => '050 123 4567', 'job_title' => __('Employee'),
                'department' => __('Accounts'), 'organisation_id' => __('Example Ltd'), 'location_id' => __('Head office')]),
            'organisaties' => ['name' => __('Example Ltd'), 'number' => 'K1001', 'phone' => '050 123 4567', 'email' => 'info@voorbeeld.nl',
                'street' => 'Hoofdstraat 1', 'postcode' => '9711 AA', 'city' => 'Groningen'],
            'vestigingen' => ['name' => __('Head office'), 'organisation_id' => __('Example Ltd'), 'street' => 'Hoofdstraat 1', 'postcode' => '9711 AA', 'city' => 'Groningen'],
            default => ['name' => __('Supplier Ltd'), 'debtor_number' => 'D2001', 'phone' => '050 765 4321', 'email' => 'support@leverancier.nl', 'city' => 'Zwolle'],
        };
    }

    public function apply(array $values, ImportRun $run): array
    {
        $r = $this->resource;
        $fields = collect($this->fields())->keyBy('key');

        // Organisatie eerst: daarmee kiezen we tussen vestigingen met dezelfde naam
        uksort($values, fn ($a, $b) => ($b === 'organisation_id') <=> ($a === 'organisation_id'));
        $parsed = [];
        $errors = [];
        foreach ($values as $key => $raw) {
            if (! $f = $fields[$key] ?? null) {
                continue;
            }
            [$v, $error] = $this->parse($f, $raw, $run, ['organisation_id' => $parsed['organisation_id'] ?? null]);
            $error ? $errors[] = $error : $parsed[$key] = $v;
        }
        if ($errors) {
            return ['status' => 'error', 'message' => implode(' ', $errors)];
        }

        // Bestaande kaart zoeken (alleen op een kolom uit matchOptions(): die komt in de query)
        if (! array_key_exists($run->match, $this->matchOptions())) {
            return ['status' => 'error', 'message' => __('Choose how existing cards are recognised.')];
        }
        $needle = trim((string) ($values[$run->match] ?? ''));
        $existing = null;
        if ($needle !== '') {
            $found = $r::model()::query()->whereRaw('lower(trim('.$run->match.')) = ?', [Lookups::norm($needle)])
                ->when($this->slug === 'vestigingen' && isset($parsed['organisation_id']), fn ($q) => $q->where('organisation_id', $parsed['organisation_id']))
                ->orderBy('id')->limit(2)->get();
            if ($found->count() > 1) {
                return ['status' => 'error', 'message' => $this->message('ambiguous', ['field' => $this->matchLabel($run), 'value' => $needle])];
            }
            $existing = $found->first();
        }

        if ($existing) {
            if ($run->mode === 'new') {
                return ['status' => 'skipped', 'message' => __('Already exists.'), 'title' => $r->title($existing), 'url' => $this->url($existing)];
            }
            if ($existing->archived_at) {
                return ['status' => 'error', 'message' => Lookups::message($this->slug, 'archived', $r->title($existing)), 'url' => $this->url($existing)];
            }
            if (! $this->allows($run->user, 'write')) {
                return ['status' => 'error', 'message' => $this->message('no_write')];
            }

            // Herkend op deze waarde: alleen een verschil in hoofdletters/spaties is geen wijziging
            if (isset($parsed[$run->match]) && Lookups::norm((string) $parsed[$run->match]) === Lookups::norm((string) $existing->{$run->match})) {
                unset($parsed[$run->match]);
            }

            return $this->update($existing, $parsed, $fields->all(), $run);
        }

        if ($run->mode === 'update') {
            return ['status' => 'skipped', 'message' => $needle === '' ? __('No :field filled in.', ['field' => $this->matchLabel($run)]) : __('Not found.')];
        }
        if (! $this->allows($run->user, 'create')) {
            return ['status' => 'error', 'message' => $this->message('no_create')];
        }

        return $this->create($parsed, $run);
    }

    protected function create(array $parsed, ImportRun $run): array
    {
        $r = $this->resource;
        $payload = $parsed + $r->defaults();
        $keys = [...$r->fillable(), ...$r->virtualFields()];
        $rules = array_intersect_key($r->rules(null), array_flip($keys));
        if ($error = $this->validate($payload, $rules)) {
            return ['status' => 'error', 'message' => $error];
        }
        $class = $r::model();
        $model = new $class;
        $r->fill($model, $payload);
        $run->lookups->add($this->slug, $model);
        $fresh = $model->fresh();

        return [
            'status' => 'created', 'title' => $r->title($fresh), 'url' => $run->dry ? null : $this->url($fresh),
            'item' => ['subject_id' => $model->getKey(), 'action' => 'created',
                'new' => array_intersect_key($fresh->getAttributes(), $parsed)],
        ];
    }

    /** @param  array<string, array<string, mixed>>  $fields */
    protected function update(Model $model, array $parsed, array $fields, ImportRun $run): array
    {
        $r = $this->resource;
        $rules = array_intersect_key($r->rules($model), $parsed);
        if ($error = $this->validate($parsed, $rules)) {
            return ['status' => 'error', 'message' => $error, 'title' => $r->title($model), 'url' => $this->url($model)];
        }
        $before = $model->getAttributes();
        $r->fill($model, $parsed);
        $changed = array_values(array_intersect(array_keys($model->getChanges()), array_keys($parsed)));
        if (! $changed) {
            return ['status' => 'unchanged', 'title' => $r->title($model), 'url' => $this->url($model)];
        }
        $after = $model->fresh()->getAttributes();

        return [
            'status' => 'updated', 'title' => $r->title($model), 'url' => $this->url($model),
            'changes' => array_map(fn ($k) => [$fields[$k]['label'], $this->show($fields[$k], $before[$k] ?? null), $this->show($fields[$k], $after[$k] ?? null)], $changed),
            'item' => ['subject_id' => $model->getKey(), 'action' => 'updated',
                'old' => array_combine($changed, array_map(fn ($k) => $before[$k] ?? null, $changed)),
                'new' => array_combine($changed, array_map(fn ($k) => $after[$k] ?? null, $changed))],
        ];
    }

    public function undo(ImportBatchItem $item, ImportRun $run): array
    {
        $model = $this->resource::model()::query()->find($item->subject_id);
        if (! $model) {
            return ['missing', null];
        }
        $title = $this->resource->title($model);
        $current = $model->getAttributes();
        $changedSince = collect($item->new ?? [])->keys()->reject(fn ($k) => Values::same($current[$k] ?? null, $item->new[$k]))->values();

        if ($item->action === 'created') {
            $used = Links::usedIn($model);
            $since = $item->batch->finished_at ?? $item->batch->updated_at;
            $edited = $changedSince->isNotEmpty() || ($since && $model->updated_at?->gt($since->copy()->addSeconds(5)));
            if (! $used && ! $edited) {
                $model->delete();

                return ['deleted', $title];
            }
            if (! $model->archived_at) {
                $model->archive();
            }

            return ['archived', $used ? __(':title: linked to :links', ['title' => $title, 'links' => implode(', ', $used)]) : __(':title: changed since', ['title' => $title])];
        }

        $fields = collect($this->fields())->keyBy('key');
        $restore = collect($item->old ?? [])->except($changedSince->all())->all();
        if ($restore) {
            $model->forceFill($restore)->save();
        }
        if ($changedSince->isEmpty()) {
            return ['restored', $title];
        }

        return [$restore ? 'partial' : 'kept', __(':title: changed since, not restored: :fields', ['title' => $title,
            'fields' => $changedSince->map(fn ($k) => $fields[$k]['label'] ?? $k)->implode(', ')])];
    }

    protected function validate(array $payload, array $rules): ?string
    {
        $v = Validator::make($payload, $rules, [], $this->labels());

        return $v->fails() ? implode(' ', array_slice($v->errors()->all(), 0, 4)) : null;
    }

    /** @return array<string, string> */
    protected function labels(): array
    {
        return collect($this->fields())->mapWithKeys(fn ($f) => [$f['key'] => $f['label']])->all();
    }

    /** Foutmelding per soort kaart: ambiguous | no_write | no_create. */
    protected function message(string $kind, array $p = []): string
    {
        return match ($this->slug.':'.$kind) {
            'personen:ambiguous' => __("Multiple people with :field ':value'; this row cannot be matched.", $p),
            'organisaties:ambiguous' => __("Multiple organisations with :field ':value'; this row cannot be matched.", $p),
            'vestigingen:ambiguous' => __("Multiple sites with :field ':value'; this row cannot be matched.", $p),
            'leveranciers:ambiguous' => __("Multiple suppliers with :field ':value'; this row cannot be matched.", $p),
            'personen:no_write' => __('You are not allowed to edit people.'),
            'organisaties:no_write' => __('You are not allowed to edit organisations.'),
            'vestigingen:no_write' => __('You are not allowed to edit sites.'),
            'leveranciers:no_write' => __('You are not allowed to edit suppliers.'),
            'personen:no_create' => __('You are not allowed to create people.'),
            'organisaties:no_create' => __('You are not allowed to create organisations.'),
            'vestigingen:no_create' => __('You are not allowed to create sites.'),
            default => __('You are not allowed to create suppliers.'),
        };
    }

    protected function matchLabel(ImportRun $run): string
    {
        return mb_strtolower($this->field($run->match)['label'] ?? $run->match);
    }

    protected function url(Model $m): string
    {
        return '/'.$this->slug.'/'.$m->getKey();
    }

    /** Leesbare waarde (relatie → naam, keuzelijst → omschrijving). */
    protected function show(array $f, mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if ($f['type'] === 'relation') {
            $key = $f['resource'].':'.$v;
            if (! array_key_exists($key, $this->titles)) {
                $target = Registry::resolve($f['resource']);
                $m = $target->query()->find($v);
                $this->titles[$key] = $m ? $target->title($m) : '#'.$v;
            }

            return $this->titles[$key];
        }
        if ($f['type'] === 'select') {
            return collect($f['options'])->firstWhere('value', (string) $v)['label'] ?? (string) $v;
        }
        if ($f['type'] === 'bool') {
            return Values::display((bool) $v);
        }
        if ($f['type'] === 'date') {
            return Values::display(Carbon::parse($v));
        }

        return Values::display($v);
    }
}
