<?php

namespace App\Imports;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Models\ImportBatchItem;
use App\Models\Location;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Room;
use App\Models\User;
use App\Services\AssetService;
use App\Services\AssetStatus;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Import van assets van één soort (sjabloon) met de eigen velden. Kolommen sluiten aan op de assetexport
 * (Assetoverzicht → Exporteren): Middel-ID, Soort, Toegewezen aan, Status en de veldnamen.
 */
class AssetImport extends ImportKind
{
    /** Velden die vaak als sleutel dienen (naast het Middel-ID en unieke velden). */
    protected const MATCH_KEYS = ['naam', 'serienummer', 'hostname', 'assetnummer', 'inventarisnummer', 'imei'];

    /** @var Collection<string, AssetField>|null */
    protected ?Collection $assetFields = null;

    public function __construct(protected AssetType $type) {}

    public function slug(): string
    {
        return 'assets';
    }

    public function title(): string
    {
        return __('Assets: :type', ['type' => $this->type->name]);
    }

    public function singular(): string
    {
        return __('asset');
    }

    public function allows(User $user, string $action): bool
    {
        return $user->permitsAssetType($this->type->id, $action);
    }

    /** @return Collection<string, AssetField> */
    protected function assetFields(): Collection
    {
        return $this->assetFields ??= AssetField::query()->whereIn('key', $this->type->fieldKeys())->get()->keyBy('key');
    }

    public function fields(): array
    {
        $required = collect($this->type->layout ?? [])->flatMap(fn ($b) => $b['fields'] ?? [])->filter(fn ($f) => $f['required'] ?? false)->pluck('key')->all();
        $out = [
            ['key' => 'number', 'label' => __('Asset ID'), 'type' => 'text', 'required' => ! $this->type->auto_number,
                'aliases' => ['middelid', 'object-id', 'objectid', 'object id', 'objectnummer', 'assetnummer', 'asset id', 'id'],
                'help' => $this->type->auto_number ? __('Empty = automatically the next number.') : null],
            ['key' => '__type', 'label' => __('Type'), 'type' => 'text', 'aliases' => ['middelsoort', 'objectsoort', 'assetsoort', 'type', 'objecttype'],
                'help' => __('As a check: rows of another type are skipped (useful for an export with several types).')],
            ['key' => 'operational', 'label' => __('Status'), 'type' => 'status', 'aliases' => ['operationeel'], 'help' => __('Operational or Not operational.')],
            ['key' => '__assigned', 'label' => __('Assigned to'), 'type' => 'assigned', 'aliases' => ['toegewezen', 'gebruiker', 'eigenaar'],
                'help' => __('Person, site (optionally "Site – Location") or organisation by name; several separated by ;. Existing assignments are kept.')],
            ['key' => 'notes', 'label' => __('Card notes'), 'type' => 'text', 'aliases' => ['opmerkingen', 'notities', 'opmerking']],
        ];
        $seen = array_map(fn ($f) => mb_strtolower($f['label']), $out);
        foreach ($this->type->fieldKeys() as $key) {
            $f = $this->assetFields()[$key] ?? null;
            if (! $f || in_array(mb_strtolower($f->label), $seen, true)) {
                continue;
            }
            $seen[] = mb_strtolower($f->label);
            $out[] = array_filter([
                'key' => 'data:'.$key, 'label' => $f->label, 'required' => in_array($key, $required, true), 'aliases' => [$key],
                'type' => match ($f->type) {
                    'number' => 'number', 'date' => 'date', 'datetime' => 'datetime', 'checkbox' => 'bool',
                    'lookup' => 'select', 'supplier' => 'relation', default => 'text',
                },
                'options' => $f->type === 'lookup' ? collect($f->options ?? [])->map(fn ($o) => ['value' => $o, 'label' => $o])->all() : null,
                'resource' => $f->type === 'supplier' ? 'leveranciers' : null,
            ], fn ($v) => $v !== null);
        }

        return $out;
    }

    public function matchOptions(): array
    {
        $options = ['number' => __('Asset ID')];
        foreach ($this->assetFields() as $key => $f) {
            if (in_array($f->type, ['text', 'number'], true) && ($f->unique || in_array($key, self::MATCH_KEYS, true))) {
                $options['data:'.$key] = $f->label;
            }
        }

        return $options;
    }

    public function notes(): array
    {
        return [
            __('The columns match Asset overview → Export; you can import such an export again after editing it.'),
            __('Summary is not read: it follows from the fields of the template.'),
            __('A supplier is looked up by name and must already exist.'),
        ];
    }

    public function example(): array
    {
        $out = ['number' => $this->type->auto_number ? '' : $this->type->example(), '__type' => $this->type->name, 'operational' => __('Operational'),
            '__assigned' => __('Head office')];
        foreach ($this->fields() as $f) {
            if (str_starts_with($f['key'], 'data:')) {
                $out[$f['key']] = match ($f['type']) {
                    'number' => '1', 'date' => '31-12-2026', 'datetime' => '31-12-2026 09:00', 'bool' => __('Yes'),
                    'select' => (string) ($f['options'][0]['label'] ?? ''), 'relation' => __('Supplier Ltd'), default => '',
                };
            }
        }

        return array_filter($out, fn ($v) => $v !== '');
    }

    public function apply(array $values, ImportRun $run): array
    {
        $fields = collect($this->fields())->keyBy('key');
        if (filled($values['__type'] ?? null) && Lookups::norm($values['__type']) !== Lookups::norm($this->type->name)) {
            return ['status' => 'skipped', 'message' => __('Other type (:type).', ['type' => $values['__type']])];
        }

        $input = ['data' => []];
        $targets = [];
        $errors = [];
        foreach ($values as $key => $raw) {
            $f = $fields[$key] ?? null;
            if (! $f || $key === '__type') {
                continue;
            }
            [$v, $error] = match ($f['type']) {
                'status' => $this->status($raw),
                'assigned' => $this->targets($raw, $run),
                default => $this->parse($f, $raw, $run),
            };
            if ($error) {
                $errors[] = $error;
            } elseif ($key === '__assigned') {
                $targets = $v;
            } elseif (str_starts_with($key, 'data:')) {
                $input['data'][substr($key, 5)] = $v;
            } else {
                $input[$key] = $v;
            }
        }
        // Status uit het bestand = handmatig gekozen: niet meteen overschrijven door de automatische status
        if (isset($input['operational']) && AssetStatus::enabled()) {
            $input['auto_status'] = false;
        }
        if ($errors) {
            return ['status' => 'error', 'message' => implode(' ', $errors)];
        }

        // Bestaand middel zoeken: Middel-ID (over alle soorten) of een sleutelveld binnen deze soort
        if (! array_key_exists($run->match, $this->matchOptions())) {
            return ['status' => 'error', 'message' => __('Choose how existing assets are recognised.')];
        }
        $needle = trim((string) ($values[$run->match] ?? ''));
        $existing = null;
        if ($needle !== '') {
            $found = $run->match === 'number'
                ? Asset::query()->whereRaw('lower(number) = ?', [Lookups::norm($needle)])->limit(2)->get()
                : Asset::query()->where('asset_type_id', $this->type->id)
                    ->whereRaw('lower(trim(data->>?)) = ?', [substr($run->match, 5), Lookups::norm($needle)])->orderBy('id')->limit(2)->get();
            if ($found->count() > 1) {
                return ['status' => 'error', 'message' => __("Multiple assets with :field ':value'.", ['field' => $this->matchOptions()[$run->match], 'value' => $needle])];
            }
            $existing = $found->first();
        }

        if ($existing) {
            if ($existing->asset_type_id !== $this->type->id) {
                return ['status' => 'error', 'message' => __('Asset ID :number belongs to another type (:type).', ['number' => $existing->number, 'type' => (string) $existing->type?->name]), 'url' => '/assets/'.$existing->id];
            }
            if ($run->mode === 'new') {
                return ['status' => 'skipped', 'message' => __('Already exists.'), 'title' => $existing->number, 'url' => '/assets/'.$existing->id];
            }
            if ($existing->archived_at) {
                return ['status' => 'error', 'message' => __('Asset :number is archived.', ['number' => $existing->number]), 'url' => '/assets/'.$existing->id];
            }
            if (! $this->allows($run->user, 'write')) {
                return ['status' => 'error', 'message' => __('You are not allowed to edit assets of this type.')];
            }

            return $this->save($existing, $input, $targets, $run);
        }
        if ($run->mode === 'update') {
            return ['status' => 'skipped', 'message' => $needle === '' ? __('No :field filled in.', ['field' => $this->matchOptions()[$run->match]]) : __('Not found.')];
        }
        if (! $this->allows($run->user, 'create')) {
            return ['status' => 'error', 'message' => __('You are not allowed to create assets of this type.')];
        }
        if ($run->match !== 'number' && $needle !== '' && ! isset($input['number']) && ! $this->type->auto_number) {
            return ['status' => 'error', 'message' => __('Fill in an Asset ID.')];
        }

        return $this->save(new Asset, $input, $targets, $run);
    }

    /** @param  list<array{0: string, 1: int, 2: ?int, 3: string}>  $targets  [soort, id, locatie-id, omschrijving] */
    protected function save(Asset $asset, array $input, array $targets, ImportRun $run): array
    {
        $isNew = ! $asset->exists;
        $before = $isNew ? [] : $this->snapshot($asset);
        try {
            $asset = app(AssetService::class)->save($asset, $this->type, $input, $run->user, events: false);
        } catch (ValidationException $e) {
            return ['status' => 'error', 'message' => implode(' ', array_slice($e->validator->errors()->all(), 0, 4)),
                'title' => $isNew ? null : $asset->number, 'url' => $isNew ? null : '/assets/'.$asset->id];
        }

        $assigned = [];
        foreach ($targets as [$class, $id, $roomId, $label]) {
            $a = AssetAssignment::firstOrCreate(['asset_id' => $asset->id, 'assignable_type' => $class, 'assignable_id' => $id, 'room_id' => $roomId]);
            if ($a->wasRecentlyCreated) {
                $asset->history()->create(['user_id' => $run->user->id, 'event' => 'assigned', 'new' => $label]);
                $assigned[] = ['id' => $a->id, 'label' => $label];
            }
        }

        $after = $this->snapshot($asset);
        $keys = $isNew ? array_keys(array_filter($after, fn ($v) => $v !== null && $v !== '')) : array_values(array_filter(array_keys($after), fn ($k) => ! Values::same($before[$k] ?? null, $after[$k])));
        if (! $isNew && ! $keys && ! $assigned) {
            return ['status' => 'unchanged', 'title' => $asset->number, 'url' => '/assets/'.$asset->id];
        }
        $asset->history()->create(['user_id' => $run->user->id, 'event' => 'imported', 'new' => $run->fileName]);

        $changes = $isNew ? [] : array_map(fn ($k) => [$this->label($k), $this->show($k, $before[$k] ?? null), $this->show($k, $after[$k])], $keys);
        foreach ($assigned as $a) {
            $changes[] = [__('Assigned to'), null, $a['label']];
        }

        return [
            'status' => $isNew ? 'created' : 'updated', 'title' => trim($asset->number.' '.$asset->summary),
            'url' => $run->dry && $isNew ? null : '/assets/'.$asset->id, 'changes' => $isNew ? [] : $changes,
            'item' => ['subject_id' => $asset->id, 'action' => $isNew ? 'created' : 'updated',
                'old' => $isNew ? null : array_intersect_key($before, array_flip($keys)),
                'new' => array_intersect_key($after, array_flip($keys)),
                'extra' => $assigned ? ['assignments' => array_column($assigned, 'id')] : null],
        ];
    }

    public function undo(ImportBatchItem $item, ImportRun $run): array
    {
        $asset = Asset::query()->find($item->subject_id);
        if (! $asset) {
            return ['missing', null];
        }
        $title = $asset->number;
        $assignments = AssetAssignment::query()->where('asset_id', $asset->id)->whereKey($item->extra['assignments'] ?? [])->get();
        $current = $this->snapshot($asset);
        $changedSince = collect($item->new ?? [])->keys()->reject(fn ($k) => Values::same($current[$k] ?? null, $item->new[$k]))->values();

        if ($item->action === 'created') {
            $assignments->each->delete();
            $used = Links::usedIn($asset);
            $since = $item->batch->finished_at ?? $item->batch->updated_at;
            $edited = $changedSince->isNotEmpty() || ($since && $asset->updated_at?->gt($since->copy()->addSeconds(5)));
            if (! $used && ! $edited) {
                $asset->delete();

                return ['deleted', $title];
            }
            if (! $asset->archived_at) {
                $asset->archive();
                $asset->history()->create(['user_id' => $run->user->id, 'event' => 'archived', 'new' => __('Import undone')]);
            }

            return ['archived', $used ? __(':title: linked to :links', ['title' => $title, 'links' => implode(', ', $used)]) : __(':title: changed since', ['title' => $title])];
        }

        $service = app(AssetService::class);
        foreach ($assignments as $a) {
            $asset->history()->create(['user_id' => $run->user->id, 'event' => 'unassigned', 'old' => $service->assignmentLabel($a)]);
            $a->delete();
        }
        $restore = collect($item->old ?? [])->except($changedSince->all());
        if ($restore->isNotEmpty()) {
            $data = $asset->data ?? [];
            foreach ($restore as $k => $v) {
                str_starts_with($k, 'data:') ? $data[substr($k, 5)] = $v : $asset->{$k} = $v;
                $asset->history()->create(['user_id' => $run->user->id, 'event' => 'changed', 'field' => $this->label($k),
                    'old' => $this->show($k, $current[$k] ?? null), 'new' => $this->show($k, $v)]);
            }
            $asset->data = $data;
            $asset->refreshSummary();
            $asset->updated_by = $run->user->id;
            $asset->save();
        }
        if ($changedSince->isEmpty()) {
            return ['restored', $title];
        }

        return [$restore->isNotEmpty() ? 'partial' : 'kept', __(':title: changed since, not restored: :fields', ['title' => $title, 'fields' => $changedSince->map(fn ($k) => $this->label($k))->implode(', ')])];
    }

    /** Huidige waarden: Middel-ID, status, aantekeningen en de velden van het sjabloon. @return array<string, mixed> */
    protected function snapshot(Asset $asset): array
    {
        $out = ['number' => $asset->number, 'operational' => (bool) $asset->operational, 'auto_status' => (bool) ($asset->auto_status ?? true), 'notes' => $asset->notes];
        foreach ($this->type->fieldKeys() as $key) {
            $out['data:'.$key] = $asset->data[$key] ?? null;
        }

        return $out;
    }

    protected function label(string $key): string
    {
        return match ($key) {
            'number' => __('Asset ID'), 'operational' => __('Status'), 'auto_status' => __('Automatic status'), 'notes' => __('Card notes'),
            default => $this->assetFields()[substr($key, 5)]->label ?? $key,
        };
    }

    protected function show(string $key, mixed $v): ?string
    {
        if ($key === 'auto_status') {
            return Values::display((bool) $v);
        }
        if ($key === 'operational') {
            return $v === null ? null : ($v ? __('Operational') : __('Not operational'));
        }

        return str_starts_with($key, 'data:') ? AssetField::displayValue($this->assetFields()[substr($key, 5)] ?? null, $v) : Values::display($v);
    }

    /** @return array{0: ?bool, 1: ?string} */
    protected function status(string $v): array
    {
        return match (Lookups::norm($v)) {
            'operationeel', 'in gebruik', 'actief', 'operational', 'in use', 'active' => [true, null],
            'niet operationeel', 'buiten gebruik', 'defect', 'storing', 'not operational', 'out of use', 'defective' => [false, null],
            default => Values::bool($v, __('Status')),
        };
    }

    /**
     * "Toegewezen aan": personen, vestigingen ("Vestiging – Locatie") en organisaties op naam. Gescheiden door ; of
     * een nieuwe regel; de export scheidt met komma's, dus "Vries, Jan de, Hoofdkantoor" lukt ook.
     *
     * @return array{0: list<array{0: string, 1: int, 2: ?int, 3: string}>|null, 1: ?string}
     */
    protected function targets(string $raw, ImportRun $run): array
    {
        $out = [];
        foreach (preg_split('/[;\n]+/', $raw) as $part) {
            $tokens = array_values(array_filter(array_map('trim', explode(',', $part)), fn ($t) => $t !== ''));
            for ($i = 0; $i < count($tokens); $i++) {
                // Eerst twee stukken samen proberen ("Vries, Jan de"), dan één
                $pair = isset($tokens[$i + 1]) ? $this->target($tokens[$i].', '.$tokens[$i + 1], $run) : null;
                if ($pair && ! $pair[1]) {
                    $out[] = $pair[0];
                    $i++;

                    continue;
                }
                [$t, $error] = $this->target($tokens[$i], $run);
                if ($error) {
                    return [null, $error];
                }
                $out[] = $t;
            }
        }

        return [$out, null];
    }

    /** @return array{0: ?array{0: string, 1: int, 2: ?int, 3: string}, 1: ?string} */
    protected function target(string $text, ImportRun $run): array
    {
        [$name, $room] = array_pad(array_map('trim', preg_split('/\s+[–-]\s+/u', $text, 2)), 2, null);
        if ($room === null) {
            [$id, $error] = $run->lookups->find('personen', $text);
            if ($id) {
                return [[Person::class, $id, null, $text], null];
            }
            if ($run->lookups->ambiguous) {
                return [null, $error];
            }
        }
        [$id, $error] = $run->lookups->find('vestigingen', $name);
        if ($id) {
            $roomId = null;
            if ($room) {
                $roomId = Room::query()->where('location_id', $id)->whereNull('archived_at')->whereRaw('lower(name) = ?', [Lookups::norm($room)])->value('id');
                if (! $roomId) {
                    // Geen locatie met die naam: misschien hoort het streepje bij de naam zelf
                    [$whole] = $run->lookups->find('vestigingen', $text);
                    if ($whole) {
                        return [[Location::class, $whole, null, $text], null];
                    }

                    return [null, __("Unknown location ':room' in site ':site'.", ['room' => $room, 'site' => $name])];
                }
            }

            return [[Location::class, $id, $roomId, $text], null];
        }
        if ($run->lookups->ambiguous) {
            return [null, $error];
        }
        [$id] = $run->lookups->find('organisaties', $text);
        if ($id) {
            return [[Organisation::class, $id, null, $text], null];
        }

        return [null, __("Assigned to: ':text' is not a known person, site or organisation.", ['text' => $text])];
    }
}
