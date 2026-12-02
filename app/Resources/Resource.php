<?php

namespace App\Resources;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Beschrijving van een kaartsoort (organisatie, persoon, bak, …).
 * Het generieke overzicht en de kaart in de UI worden hieruit opgebouwd.
 */
abstract class Resource
{
    /** Mag deze gebruiker deze actie op deze kaartsoort? (standaard: het recht van permission()) */
    public static function allows(User $user, string $action): bool
    {
        return $user->permits(static::permission(), $action);
    }

    /** URL-segment, bv. "organisaties". */
    abstract public static function slug(): string;

    /** @return class-string<Model> */
    abstract public static function model(): string;

    /** Onderdeel in de rechtenmatrix, bv. "relations.organisations". */
    abstract public static function permission(): string;

    abstract public static function singular(): string;

    /** "Nieuwe persoon" / "Nieuw probleem" (de/het-woorden). */
    public static function newLabel(): string
    {
        return __('New :name', ['name' => mb_strtolower(static::singular())]);
    }

    abstract public static function plural(): string;

    /** Icoonnaam in de frontend (OperatorIconName). */
    abstract public static function icon(): string;

    /** @return list<array{key: string, label: string}> */
    abstract public function columns(): array;

    /**
     * Sorteerbare kolommen: kolomsleutel => databasekolom, of closure (Builder $q, string $dir).
     * Standaard: kolomsleutel = databasekolom.
     *
     * @return array<string, string|\Closure>
     */
    public function sorts(): array
    {
        return collect($this->columns())->mapWithKeys(fn ($c) => [$c['key'] => $c['key']])->all();
    }

    public function applySort(Builder $query, string $key, string $dir): bool
    {
        $sort = $this->sorts()[$key] ?? null;
        if (! $sort) {
            return false;
        }
        $dir = $dir === 'desc' ? 'desc' : 'asc';
        $sort instanceof \Closure ? $sort($query, $dir) : $query->orderBy($query->getModel()->qualifyColumn($sort), $dir);

        return true;
    }

    /**
     * Filters boven het overzicht (keuzelijsten), bv. "Van mij / mijn bakken / alles".
     *
     * @return list<array{key: string, label: string, default: string, options: array<string, string>}>
     */
    public function filters(): array
    {
        return [];
    }

    /** @param  array<string, string>  $values */
    public function applyFilters(Builder $query, array $values): void {}

    /** Korte samenvatting onder het overzicht (over alle regels die aan de filters voldoen), bv. totale kosten. */
    public function summary(Builder $query): ?string
    {
        return null;
    }

    /** Basis-URL van het overzicht (kan per route verschillen, bv. eerstelijns/tweedelijns). */
    public function indexUrl(): string
    {
        return '/'.static::slug();
    }

    public function createUrl(): string
    {
        return '/'.static::slug().'/nieuw';
    }

    /** Sleutel waaronder kolomvoorkeuren onthouden worden (bv. alle tweedelijns overzichten delen er één). */
    public function viewKey(): string
    {
        return static::slug();
    }

    /**
     * Sleutels om de inrichting van het overzicht te zoeken, meest specifiek eerst (bv. eerst die van de
     * behandelaarsgroep, dan die van het hele overzicht). Zonder eigen inrichting val je terug op de volgende.
     *
     * @return list<string>
     */
    public function viewKeys(): array
    {
        return [$this->viewKey()];
    }

    /** Titel van het overzicht (bv. "Eerstelijns meldingen"). */
    public function indexTitle(): string
    {
        return static::plural();
    }

    /** Extra opmaak per rij: bv. ['danger' => true] voor te laat. */
    public function rowFlags(Model $model): array
    {
        return [];
    }

    /** Sorteren op de naam van een gekoppelde kaart (subquery). */
    protected static function sortByRelated(string $table, string $foreignKey, string $column = 'name'): \Closure
    {
        return fn (Builder $q, string $dir) => $q->orderBy(
            DB::table($table)->select($column)->whereColumn("{$table}.id", $q->getModel()->qualifyColumn($foreignKey))->limit(1),
            $dir
        );
    }

    /** @return list<array{title: string, side?: string, fields: list<array<string, mixed>>}> */
    abstract public function sections(): array;

    /**
     * Veldnamen zoals op het scherm, voor foutmeldingen ("Clientgeheim is verplicht" in plaats van "Ms client secret").
     *
     * @return array<string, string>
     */
    public function attributeNames(): array
    {
        $out = [];
        foreach ($this->sections() as $section) {
            foreach ($section['fields'] ?? [] as $field) {
                if (isset($field['name'], $field['label']) && is_string($field['label']) && $field['label'] !== '') {
                    $out[$field['name']] = $field['label'];
                }
            }
        }

        return $out;
    }

    /** @return array<string, mixed> */
    abstract public function rules(?Model $model): array;

    abstract public function title(Model $model): string;

    public function subtitle(Model $model): ?string
    {
        return null;
    }

    public function query(): Builder
    {
        return static::model()::query();
    }

    /** @param  Builder<Model>  $query */
    public function search(Builder $query, string $term): void
    {
        $query->where('name', 'ilike', '%'.$term.'%');
    }

    public function defaultOrder(Builder $query): void
    {
        $query->orderBy('name');
    }

    /** Waarden voor één rij in het overzicht (sleutels = columns().key). */
    abstract public function row(Model $model): array;

    /** Gegevens voor het voorbeeldvenster onder het overzicht. @return list<array{0: string, 1: ?string}> */
    public function preview(Model $model): array
    {
        return [];
    }

    /** Formulierwaarden voor de kaart. */
    public function values(Model $model): array
    {
        $values = [];
        foreach ($this->fieldNames() as $name) {
            $values[$name] = $model->getAttribute($name);
        }

        return $values;
    }

    /** Standaardwaarden voor een nieuwe kaart. */
    public function defaults(): array
    {
        return [];
    }

    /** Opslaan; override voor relaties (many-to-many e.d.). */
    public function fill(Model $model, array $data): void
    {
        $model->fill(collect($data)->only($this->fillable())->all());
        $model->save();
    }

    /** Velden die direct op het model staan. @return list<string> */
    public function fillable(): array
    {
        return collect($this->fieldNames())->reject(fn ($f) => in_array($f, $this->virtualFields(), true))->values()->all();
    }

    /** Velden die niet op het model staan maar in fill() verwerkt worden. @return list<string> */
    public function virtualFields(): array
    {
        return [];
    }

    /** Extra tabbladen op de kaart (lijsten met gekoppelde kaarten). */
    public function tabs(Model $model): array
    {
        return [];
    }

    /**
     * Extra acties in het "Meer"-menu van de kaart.
     *
     * @return list<array{label: string, icon: string, url: string}>
     */
    public function actions(Model $model): array
    {
        return [];
    }

    /**
     * "Aanmaken ▾" op de kaart: nieuwe kaarten, waar mogelijk vooraf ingevuld met deze kaart.
     *
     * @return list<array{label: string, icon: string, url: string}>
     */
    public function createActions(Model $model): array
    {
        return request()->user()?->permits(static::permission(), 'create')
            ? [['label' => static::singular(), 'icon' => static::icon(), 'url' => $this->createUrl()]]
            : [];
    }

    /**
     * Bulkacties in het "Meer"-menu van het overzicht (op de aangevinkte regels). Leeg = geen menu.
     * url = POST-endpoint (ids + action, antwoord per kaart), printUrl = afdrukopmaak (?ids=1,2,3).
     *
     * @return array{url: string, printUrl?: string, actions: list<array{key: string, label: string, prompt?: bool, confirm?: string, print?: bool}>}|null
     */
    public function bulkActions(): ?array
    {
        return null;
    }

    /**
     * Adres dat vóór opslaan de formulierwaarden krijgt en eventueel een vraag teruggeeft ({message}), die de kaart in een
     * venster in het tabblad toont (bv. "12 toekomstige taken worden opnieuw ingepland"). Null = direct opslaan.
     */
    public function saveCheckUrl(Model $model): ?string
    {
        return null;
    }

    /** Mag deze kaart gearchiveerd worden door deze gebruiker? Null = ja, string = reden. */
    public function cannotArchive(Model $model): ?string
    {
        return null;
    }

    /**
     * Kaarten die alleen bij deze kaart horen en bij verwijderen meegaan (bv. de locaties van een vestiging).
     * Verwijderen kan alleen als die zelf nergens gebruikt worden; de kaart waarschuwt vooraf wat er meegaat.
     * 'ignore' = tabellen die naar het onderdeel mogen verwijzen zonder dat het "gebruikt" telt (bv. de eigenaar zelf).
     *
     * @return list<array{label: string, singular: string, models: Collection<int, Model>, ignore?: list<string>}>
     */
    public function ownedChildren(Model $model): array
    {
        return [];
    }

    /** Label + subtekst voor keuzelijsten (relatievelden). */
    public function option(Model $model): array
    {
        return ['id' => $model->getKey(), 'label' => $this->title($model), 'sub' => $this->subtitle($model), 'code' => $this->code($model)];
    }

    /** Tweede zoeksleutel voor aanvullen in keuzevelden (bv. personeels-/klantnummer). */
    public function code(Model $model): ?string
    {
        return null;
    }

    /** @return list<string> */
    protected function fieldNames(): array
    {
        return collect($this->sections())->flatMap(fn ($s) => collect($s['fields'])->pluck('name'))->all();
    }

    /* ---------- Hulpfuncties voor velddefinities ---------- */

    protected static function text(string $name, string $label, array $extra = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'text'] + $extra;
    }

    protected static function relation(string $name, string $label, string $resource, array $extra = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'relation', 'resource' => $resource] + $extra;
    }

    protected static function select(string $name, string $label, array $options, array $extra = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'select',
            // Waarden altijd als tekst: PHP maakt van '1' een getal-sleutel, de keuzelijst vergelijkt tekst
            'options' => collect($options)->map(fn ($l, $v) => ['value' => (string) $v, 'label' => $l])->values()->all()] + $extra;
    }

    public static function key(): string
    {
        return Str::of(class_basename(static::class))->remove('Resource')->snake()->toString();
    }
}
