<?php

namespace App\Models\Concerns;

use App\Models\Person;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Beschikbaar voor" in het selfserviceportaal (dienst, formulier, kennisitem/nieuws): organisation_ids, location_ids en
 * person_group_ids. Leeg = geen beperking.
 * - Organisaties en vestigingen samen bepalen "waar": de persoon hoort bij één van de organisaties óf één van de vestigingen.
 * - Persoonsgroepen komen daar bovenop: is er ook een persoonsgroep gekozen, dan moet de persoon óók in één daarvan zitten.
 */
trait HasPortalAudience
{
    public function initializeHasPortalAudience(): void
    {
        $this->mergeCasts(['organisation_ids' => 'array', 'location_ids' => 'array', 'person_group_ids' => 'array']);
    }

    public function scopeForAudience(Builder $q, Person $p): Builder
    {
        $table = $q->getModel()->getTable();
        $empty = fn (string $col) => fn ($w) => $w->whereNull("{$table}.{$col}")->orWhereRaw("{$table}.{$col} = '[]'::jsonb");
        $groups = $p->personGroupIds();

        return $q
            // Waar: geen organisaties én geen vestigingen gekozen, of de persoon zit in één ervan
            ->where(fn ($w) => $w->where(fn ($x) => $x->where($empty('organisation_ids'))->where($empty('location_ids')))
                ->when($p->organisation_id, fn ($x) => $x->orWhereJsonContains("{$table}.organisation_ids", (int) $p->organisation_id))
                ->when($p->location_id, fn ($x) => $x->orWhereJsonContains("{$table}.location_ids", (int) $p->location_id)))
            ->where(fn ($w) => $w->where($empty('person_group_ids'))
                ->when($groups !== [], fn ($x) => $x->orWhere(fn ($y) => collect($groups)->each(fn ($g) => $y->orWhereJsonContains("{$table}.person_group_ids", $g)))));
    }

    public function audienceAllows(Person $p): bool
    {
        $orgs = array_map('intval', $this->organisation_ids ?? []);
        $locations = array_map('intval', $this->location_ids ?? []);
        $groups = array_map('intval', $this->person_group_ids ?? []);
        $where = ($orgs === [] && $locations === [])
            || in_array((int) $p->organisation_id, $orgs, true)
            || ($p->location_id && in_array((int) $p->location_id, $locations, true));

        return $where && ($groups === [] || array_intersect($groups, $p->personGroupIds()) !== []);
    }

    /** Beperkt tot een doelgroep (niet iedereen)? */
    public function hasAudience(): bool
    {
        return ($this->organisation_ids ?? []) !== [] || ($this->location_ids ?? []) !== [] || ($this->person_group_ids ?? []) !== [];
    }
}
