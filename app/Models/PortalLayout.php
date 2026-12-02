<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Indeling (ontwerp) van de selfserviceportal (tegels + startpagina). Het standaardontwerp (is_live) staat in portal_tiles,
 * de rest in `data`. Een ontwerp kan daarnaast live staan voor bepaalde organisaties of persoonsgroepen (audience_live);
 * past iemand bij meerdere, dan telt de laagste `priority`.
 */
class PortalLayout extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['data' => 'array', 'is_live' => 'boolean', 'published_at' => 'datetime', 'audience_live' => 'boolean',
        'organisation_ids' => 'array', 'person_group_ids' => 'array', 'priority' => 'integer'];

    /** Het ontwerp dat deze persoon ziet, als dat niet het standaardontwerp is. */
    public static function forPerson(Person $p): ?self
    {
        $groups = $p->personGroupIds();

        return self::query()->where('audience_live', true)->where('is_live', false)->whereNotNull('data')
            ->orderBy('priority')->orderBy('id')->get()
            ->first(fn (self $l) => ($p->organisation_id && in_array((int) $p->organisation_id, array_map('intval', $l->organisation_ids ?? []), true))
                || array_intersect($groups, array_map('intval', $l->person_group_ids ?? [])) !== []);
    }
}
