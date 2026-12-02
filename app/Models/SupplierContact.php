<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Contactpersoon bij een leverancier (leverancierscontactpersoon). */
class SupplierContact extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** "Jan de Vries" */
    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->first_name ?: $this->initials, $this->name_prefix, $this->last_name])));
    }
}
