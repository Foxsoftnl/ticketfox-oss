<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetDataset;
use App\Models\AssetField;
use App\Models\AssetRelation;
use App\Models\AssetType;
use App\Models\Location;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Room;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Opslaan van middelen volgens het sjabloon van de soort, met geschiedenis. */
class AssetService
{
    /**
     * @param  array{data?: array<string, mixed>, number?: string|null, operational?: bool, auto_status?: bool, notes?: string|null}  $input
     * @param  bool  $events  false = geen gebeurtenissen van Actiebeheer (bv. bij een import van duizenden middelen)
     */
    public function save(Asset $asset, AssetType $type, array $input, User $user, bool $events = true): Asset
    {
        return DB::transaction(function () use ($asset, $type, $input, $user, $events) {
            $isNew = ! $asset->exists;
            $fields = AssetField::whereIn('key', $type->fieldKeys())->get()->keyBy('key');
            $required = collect($type->layout ?? [])->flatMap(fn ($b) => $b['fields'] ?? [])->filter(fn ($f) => $f['required'] ?? false)->pluck('key')->all();

            $old = $asset->data ?? [];
            $data = $old;
            $errors = [];
            foreach ($input['data'] ?? [] as $key => $value) {
                if (! $fields->has($key)) {
                    continue;
                }
                [$clean, $error] = $this->cast($fields[$key], $value);
                if ($error) {
                    $errors["data.{$key}"] = $error;
                }
                $data[$key] = $clean;
            }
            // Datasets (tabelblokken): regels opschonen per kolomtype; alleen datasets die op deze kaart staan
            $datasets = AssetDataset::query()->whereIn('id', $type->datasetIds())->get()->keyBy(fn ($d) => AssetDataset::dataKey($d->id));
            foreach ($input['datasets'] ?? [] as $key => $rows) {
                if ($datasets->has($key)) {
                    $data[$key] = $datasets[$key]->cleanRows($rows);
                }
            }
            // Unieke velden (bv. serienummer): binnen de middelsoort of over alle middelsoorten, ook gearchiveerde assets
            foreach ($fields as $key => $field) {
                $value = trim((string) ($data[$key] ?? ''));
                if (! $field->unique || $value === '' || isset($errors["data.{$key}"])) {
                    continue;
                }
                $dupe = Asset::query()->with('type:id,name')->whereKeyNot($asset->id)
                    ->when($field->unique === 'type', fn ($q) => $q->where('asset_type_id', $type->id))
                    ->whereRaw('lower(trim(data->>?)) = ?', [$key, mb_strtolower($value)])
                    ->first(['id', 'number', 'asset_type_id', 'archived_at']);
                if ($dupe) {
                    $params = ['field' => $field->label, 'value' => $value, 'number' => $dupe->number, 'type' => $dupe->type?->name];
                    $errors["data.{$key}"] = match (true) {
                        $field->unique === 'all' && (bool) $dupe->archived_at => __(':field :value is already in use by :number (:type), archived.', $params),
                        $field->unique === 'all' => __(':field :value is already in use by :number (:type).', $params),
                        (bool) $dupe->archived_at => __(':field :value is already in use by :number, archived.', $params),
                        default => __(':field :value is already in use by :number.', $params),
                    };
                }
            }
            foreach ($required as $key) {
                if (($data[$key] ?? null) === null || $data[$key] === '' || $data[$key] === false) {
                    $errors["data.{$key}"] = __('Fill in :field.', ['field' => $fields[$key]->label ?? $key]);
                }
            }

            // Middel-ID: automatisch (sjabloon) of handmatig
            $number = trim((string) ($input['number'] ?? ''));
            if ($isNew && ! $number && $type->auto_number) {
                $number = $type->nextNumber();
            }
            if ($number === '' && $isNew) {
                $errors['number'] = __('Fill in an asset ID.');
            }
            if ($number !== '' && Asset::where('number', $number)->whereKeyNot($asset->id)->exists()) {
                $errors['number'] = __('This asset ID already exists.');
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $asset->asset_type_id = $type->id;
            if ($number !== '') {
                $asset->number = $number;
            }
            $asset->data = $data;
            foreach (['operational', 'auto_status', 'notes'] as $k) {
                if (array_key_exists($k, $input)) {
                    $asset->{$k} = $input[$k];
                }
            }
            $asset->setRelation('type', $type);
            $asset->refreshSummary();
            $asset->updated_by = $user->id;
            if ($isNew) {
                $asset->created_by = $user->id;
            }
            $before = $asset->getOriginal();
            $asset->save();

            if ($isNew) {
                $asset->history()->create(['user_id' => $user->id, 'event' => 'created', 'new' => $asset->number]);
            } else {
                foreach ($data as $key => $value) {
                    if ($datasets->has($key)) {
                        if (($old[$key] ?? []) != $value) {
                            $count = fn ($rows) => trans_choice(':count line|:count lines', count((array) $rows));
                            $asset->history()->create(['user_id' => $user->id, 'event' => 'changed', 'field' => $datasets[$key]->name,
                                'old' => $count($old[$key] ?? []), 'new' => $count($value)]);
                        }

                        continue;
                    }
                    if (($old[$key] ?? null) != $value) {
                        $asset->history()->create(['user_id' => $user->id, 'event' => 'changed', 'field' => $fields[$key]->label ?? $key,
                            'old' => AssetField::displayValue($fields[$key] ?? null, $old[$key] ?? null), 'new' => AssetField::displayValue($fields[$key] ?? null, $value)]);
                    }
                }
                if (($before['number'] ?? null) !== $asset->number) {
                    $asset->history()->create(['user_id' => $user->id, 'event' => 'changed', 'field' => __('Asset ID'), 'old' => $before['number'] ?? null, 'new' => $asset->number]);
                }
                if ((bool) ($before['operational'] ?? true) !== $asset->operational) {
                    $asset->history()->create(['user_id' => $user->id, 'event' => 'changed', 'field' => __('Status'), 'old' => ($before['operational'] ?? true) ? __('Operational') : __('Not operational'), 'new' => $asset->operational ? __('Operational') : __('Not operational')]);
                }
            }

            // Automatisch status bepalen: meteen volgens de open storingsmeldingen
            if ($asset->auto_status && AssetStatus::enabled()) {
                AssetStatus::refresh([$asset], $user->id);
            }

            // Actiebeheer: gebeurtenis "Aanmaken asset" / "Wijzigen asset" (na het vastleggen)
            $events && DB::afterCommit(fn () => app(AssetActionService::class)->handle($isNew ? 'asset_created' : 'asset_updated', $asset->fresh(), $user, [], $isNew ? [] : $before));

            return $asset->fresh();
        });
    }

    /** @return array{0: mixed, 1: string|null} */
    protected function cast(AssetField $f, mixed $v): array
    {
        if ($v === '' || $v === null) {
            return [null, null];
        }

        return match ($f->type) {
            'number' => is_numeric($v) ? [$v + 0, null] : [null, __(':field must be a number.', ['field' => $f->label])],
            'checkbox' => [filter_var($v, FILTER_VALIDATE_BOOLEAN), null],
            'date' => $this->date($v, 'Y-m-d', $f),
            'datetime' => $this->date($v, 'Y-m-d\TH:i', $f),
            'lookup' => in_array($v, $f->options ?? [], true) ? [$v, null] : [null, __('Choose a valid value for :field.', ['field' => $f->label])],
            'supplier' => is_numeric($v) && Supplier::query()->whereKey((int) $v)->exists() ? [(int) $v, null] : [null, __('Choose an existing supplier for :field.', ['field' => $f->label])],
            default => [mb_substr((string) $v, 0, $f->max_length ?: ($f->type === 'textarea' ? 10000 : 255)), null],
        };
    }

    protected function date(mixed $v, string $format, AssetField $f): array
    {
        try {
            return [Carbon::parse((string) $v)->format($format), null];
        } catch (\Throwable) {
            return [null, __(':field is not a valid date.', ['field' => $f->label])];
        }
    }

    protected function display(mixed $v): ?string
    {
        return match (true) {
            $v === null => null,
            is_bool($v) => $v ? __('Yes') : __('No'),
            default => (string) $v,
        };
    }

    public function assign(Asset $asset, string $kind, int $id, User $user, ?int $roomId = null): void
    {
        $class = AssetAssignment::KINDS[$kind] ?? abort(422);
        $target = $class::findOrFail($id);
        $room = $kind === 'location' && $roomId ? Room::where('location_id', $id)->findOrFail($roomId) : null;
        $created = AssetAssignment::firstOrCreate(['asset_id' => $asset->id, 'assignable_type' => $class, 'assignable_id' => $id, 'room_id' => $room?->id])->wasRecentlyCreated;
        if ($created) {
            $asset->history()->create(['user_id' => $user->id, 'event' => 'assigned', 'new' => $this->label($target).($room ? " – {$room->name}" : '')]);
            app(AssetActionService::class)->handle('asset_assigned', $asset, $user, ['target' => $target]);
            // Overeenkomst (Contractbeheer → Overeenkomsten): op naam zetten mag altijd; zo nodig een overeenkomst klaarzetten
            if ($target instanceof Person) {
                app(AgreementService::class)->assigned($asset, $target, $user);
            }
        }
    }

    /** Verplaatsen: vestiging en/of locatie van een locatietoewijzing in één keer wijzigen. */
    /**
     * Locatietoewijzing wijzigen (organisatie → vestiging → locatie): met een vestiging wordt het een vestiging
     * (eventueel met locatie), zonder vestiging een toewijzing aan alleen de organisatie.
     */
    public function move(Asset $asset, AssetAssignment $assignment, ?int $locationId, ?int $roomId, User $user, ?int $organisationId = null): void
    {
        abort_unless($assignment->asset_id === $asset->id && in_array($assignment->assignable_type, [Location::class, Organisation::class], true), 404);
        $old = $this->assignmentLabel($assignment);
        if ($locationId) {
            $location = Location::findOrFail($locationId);
            $room = $roomId ? Room::where('location_id', $location->id)->findOrFail($roomId) : null;
            $assignment->update(['assignable_type' => Location::class, 'assignable_id' => $location->id, 'room_id' => $room?->id, 'room' => null]);
        } else {
            $organisation = Organisation::findOrFail($organisationId ?? abort(422, __('Choose an organisation or site.')));
            $assignment->update(['assignable_type' => Organisation::class, 'assignable_id' => $organisation->id, 'room_id' => null, 'room' => null]);
        }
        $new = $this->assignmentLabel($assignment->fresh());
        if ($old !== $new) {
            $asset->history()->create(['user_id' => $user->id, 'event' => 'moved', 'old' => $old, 'new' => $new]);
            app(AssetActionService::class)->handle('asset_assigned', $asset, $user, ['target' => $assignment->fresh()->assignable]);
        }
    }

    /** "Vestiging – Locatie" van een toewijzing. */
    public function assignmentLabel(AssetAssignment $a): string
    {
        $room = $a->room_id ? Room::find($a->room_id)?->name : $a->room;

        return $this->label($a->assignable).($room ? " – {$room}" : '');
    }

    public function unassign(Asset $asset, AssetAssignment $assignment, User $user): void
    {
        abort_unless($assignment->asset_id === $asset->id, 404);
        $asset->history()->create(['user_id' => $user->id, 'event' => 'unassigned', 'old' => $this->assignmentLabel($assignment)]);
        $target = $assignment->assignable;
        $assignment->delete();
        app(AssetActionService::class)->handle('asset_unassigned', $asset, $user, ['target' => $target]);
    }

    /**
     * Koppelen ("Middelen koppelen"): $kind = 'child' (het andere middel wordt kind van dit middel),
     * 'parent' (het andere middel wordt ouder) of 'related' (gelijkwaardig gekoppeld). Opgeslagen als ouder→kind
     * (asset_id = ouder, kind 'parent') of 'related'. Een bestaande koppeling tussen beide wordt vervangen.
     */
    public function relate(Asset $asset, Asset $other, string $kind, User $user): void
    {
        abort_if($asset->is($other), 422, __('An asset cannot be linked to itself.'));
        [$parent, $child] = $kind === 'parent' ? [$other, $asset] : [$asset, $other];
        if ($kind !== 'related') {
            abort_if(in_array($parent->id, $this->descendantIds($child), true), 422,
                __(':parent is already below :child; an asset cannot become its own parent.', ['parent' => $parent->number, 'child' => $child->number]));
        }
        $this->pairQuery($asset, $other)->delete();
        AssetRelation::create($kind === 'related'
            ? ['asset_id' => $asset->id, 'related_asset_id' => $other->id, 'kind' => 'related']
            : ['asset_id' => $parent->id, 'related_asset_id' => $child->id, 'kind' => 'parent']);
        $as = fn (Asset $a) => $kind === 'related' ? $a->title() : ($a->is($parent) ? __(':asset (parent)', ['asset' => $a->title()]) : __(':asset (child)', ['asset' => $a->title()]));
        $asset->history()->create(['user_id' => $user->id, 'event' => 'related', 'new' => $as($other)]);
        $other->history()->create(['user_id' => $user->id, 'event' => 'related', 'new' => $as($asset)]);
    }

    /** Alle middelen die (via kinderen van kinderen) onder dit middel hangen. @return list<int> */
    public function descendantIds(Asset $asset): array
    {
        $seen = [];
        $queue = [$asset->id];
        while ($queue) {
            $next = AssetRelation::where('kind', 'parent')->whereIn('asset_id', $queue)->pluck('related_asset_id')->diff($seen)->all();
            $seen = [...$seen, ...$next];
            $queue = $next;
        }

        return array_values(array_unique($seen));
    }

    /**
     * Relaties van een middel met de rol van het andere middel: 'parent' (ouder), 'child' (kind) of 'related'.
     *
     * @return Collection<int, array{asset: Asset, relation: string}>
     */
    public function relations(Asset $asset): Collection
    {
        $rows = AssetRelation::where('asset_id', $asset->id)->orWhere('related_asset_id', $asset->id)->get();
        $others = Asset::with('type')->whereIn('id', $rows->map(fn ($r) => $r->asset_id === $asset->id ? $r->related_asset_id : $r->asset_id))->get()->keyBy('id');

        return $rows->map(function ($r) use ($asset, $others) {
            $mine = $r->asset_id === $asset->id;
            $other = $others[$mine ? $r->related_asset_id : $r->asset_id] ?? null;

            return $other ? ['asset' => $other, 'relation' => $r->kind === 'parent' ? ($mine ? 'child' : 'parent') : 'related'] : null;
        })->filter()->sortBy(fn ($x) => $x['asset']->number)->values();
    }

    protected function pairQuery(Asset $a, Asset $b)
    {
        return AssetRelation::where(fn ($q) => $q->where(fn ($q) => $q->where('asset_id', $a->id)->where('related_asset_id', $b->id))
            ->orWhere(fn ($q) => $q->where('asset_id', $b->id)->where('related_asset_id', $a->id)));
    }

    public function unrelate(Asset $asset, Asset $other, User $user): void
    {
        AssetRelation::where(fn ($q) => $q->where('asset_id', $asset->id)->where('related_asset_id', $other->id))
            ->orWhere(fn ($q) => $q->where('asset_id', $other->id)->where('related_asset_id', $asset->id))->delete();
        $asset->history()->create(['user_id' => $user->id, 'event' => 'unrelated', 'old' => $other->title()]);
        $other->history()->create(['user_id' => $user->id, 'event' => 'unrelated', 'old' => $asset->title()]);
    }

    public function label(mixed $m): string
    {
        return match (true) {
            $m instanceof Person => $m->display_name,
            $m === null => '—',
            default => (string) $m->name,
        };
    }
}
