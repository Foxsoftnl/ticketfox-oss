<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Persoonsgroep: een vaste set personen, bv. om portaaldiensten en -formulieren alleen voor hen zichtbaar te maken. */
class PersonGroup extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    public function persons(): BelongsToMany
    {
        return $this->belongsToMany(Person::class);
    }
}
