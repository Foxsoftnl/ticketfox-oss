<?php

namespace App\Imports;

use App\Models\Location;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;

/**
 * Koppelvelden in een import op naam opzoeken (organisatie, vestiging, persoon, leverancier). Alleen actieve kaarten;
 * onbekend of dubbel = foutregel, nooit stilletjes aanmaken. Eén keer per verzoek geladen; kaarten die de import
 * zelf aanmaakt komen er meteen bij (bv. moederorganisatie eerder in hetzelfde bestand).
 */
class Lookups
{
    public const NAMES = [
        'organisaties' => Organisation::class,
        'vestigingen' => Location::class,
        'personen' => Person::class,
        'leveranciers' => Supplier::class,
    ];

    /** Gaf de laatste find() meerdere kaarten terug (dubbel, niet onbekend)? */
    public bool $ambiguous = false;

    /** @var array<string, array<string, list<int>>> slug => sleutel => ids */
    protected array $keys = [];

    /** @var array<string, array<int, int|null>> vestiging-id => organisatie-id */
    protected array $locationOrg = [];

    public static function norm(?string $v): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $v)));
    }

    public static function supports(string $slug): bool
    {
        return isset(self::NAMES[$slug]);
    }

    /**
     * @return array{0: ?int, 1: ?string} [id, foutmelding]
     */
    public function find(string $slug, string $text, ?int $organisationId = null): array
    {
        $this->load($slug);
        $this->ambiguous = false;
        $class = self::NAMES[$slug];
        $ids = array_values(array_unique($this->keys[$slug][self::norm($text)] ?? []));
        // Getal: ook het ID zelf (zoals de assetexport leveranciers wegschrijft)
        if (! $ids && ctype_digit(trim($text)) && $class::query()->whereKey((int) $text)->whereNull('archived_at')->exists()) {
            $ids = [(int) $text];
        }
        if (count($ids) > 1 && $slug === 'vestigingen' && $organisationId) {
            $ids = array_values(array_filter($ids, fn ($id) => ($this->locationOrg[$id] ?? null) === $organisationId)) ?: $ids;
        }
        if (count($ids) === 1) {
            return [$ids[0], null];
        }
        if (count($ids) > 1) {
            $this->ambiguous = true;

            return [null, self::message($slug, 'ambiguous', $text)];
        }

        return [null, self::message($slug, $this->archived($slug, $text) ? 'archived' : 'unknown', $text)];
    }

    /** Foutmelding voor een kaart van deze soort: ambiguous | archived | unknown. */
    public static function message(string $slug, string $kind, string $text): string
    {
        $p = ['text' => $text];

        return match ($slug.':'.$kind) {
            'organisaties:ambiguous' => __("Multiple organisations found for ':text'.", $p),
            'vestigingen:ambiguous' => __("Multiple sites found for ':text'; also fill in the organisation.", $p),
            'personen:ambiguous' => __("Multiple people found for ':text'.", $p),
            'leveranciers:ambiguous' => __("Multiple suppliers found for ':text'.", $p),
            'organisaties:archived' => __("Organisation ':text' is archived.", $p),
            'vestigingen:archived' => __("Site ':text' is archived.", $p),
            'personen:archived' => __("Person ':text' is archived.", $p),
            'leveranciers:archived' => __("Supplier ':text' is archived.", $p),
            'organisaties:unknown' => __("Unknown organisation ':text'.", $p),
            'vestigingen:unknown' => __("Unknown site ':text'.", $p),
            'personen:unknown' => __("Unknown person ':text'.", $p),
            default => __("Unknown supplier ':text'.", $p),
        };
    }

    /** Kaart die de import net aanmaakte meteen vindbaar maken. */
    public function add(string $slug, Model $m): void
    {
        if (! isset($this->keys[$slug])) {
            return;
        }
        foreach ($this->keysOf($slug, $m) as $k) {
            $this->keys[$slug][$k][] = $m->getKey();
        }
        if ($slug === 'vestigingen') {
            $this->locationOrg[$m->getKey()] = $m->organisation_id;
        }
    }

    protected function load(string $slug): void
    {
        if (isset($this->keys[$slug])) {
            return;
        }
        $this->keys[$slug] = [];
        $class = self::NAMES[$slug];
        $columns = match ($slug) {
            'personen' => ['id', 'first_name', 'name_prefix', 'last_name', 'email', 'number', 'ssp_login'],
            'organisaties' => ['id', 'name', 'number'],
            'vestigingen' => ['id', 'name', 'organisation_id'],
            default => ['id', 'name'],
        };
        $class::query()->whereNull('archived_at')->select($columns)->orderBy('id')->chunk(2000, function ($rows) use ($slug) {
            foreach ($rows as $m) {
                $this->add($slug, $m);
            }
        });
    }

    /** @return list<string> */
    protected function keysOf(string $slug, Model $m): array
    {
        $keys = match ($slug) {
            // "Jan de Vries" en "de Vries, Jan" (beide naamweergaven), e-mail, nummer en inlognaam
            'personen' => [implode(' ', array_filter([trim((string) $m->first_name), trim((string) $m->name_prefix), trim((string) $m->last_name)])),
                $m->display_name, $m->email, $m->number, $m->ssp_login],
            'organisaties' => [$m->name, $m->number],
            default => [$m->name],
        };

        return array_values(array_unique(array_filter(array_map(fn ($k) => self::norm($k), $keys), fn ($k) => $k !== '')));
    }

    protected function archived(string $slug, string $text): bool
    {
        $class = self::NAMES[$slug];
        $v = self::norm($text);
        $q = $class::query()->whereNotNull('archived_at');

        return (match ($slug) {
            'personen' => $q->where(fn ($w) => $w->whereRaw('lower(email) = ?', [$v])->orWhereRaw('lower(number) = ?', [$v])
                ->orWhereRaw("lower(concat_ws(' ', nullif(first_name, ''), nullif(name_prefix, ''), last_name)) = ?", [$v])),
            'organisaties' => $q->where(fn ($w) => $w->whereRaw('lower(name) = ?', [$v])->orWhereRaw('lower(number) = ?', [$v])),
            default => $q->whereRaw('lower(name) = ?', [$v]),
        })->exists();
    }
}
