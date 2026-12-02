<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Leverancier: contactgegevens, te koppelen aan meldingen, problemen, wijzigingen en assets. */
class Supplier extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['for_first_line' => 'boolean', 'for_second_line' => 'boolean', 'for_service' => 'boolean', 'for_changes' => 'boolean'];

    public function contacts(): HasMany
    {
        return $this->hasMany(SupplierContact::class);
    }

    public function mainContact(): BelongsTo
    {
        return $this->belongsTo(SupplierContact::class, 'main_contact_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function problems(): HasMany
    {
        return $this->hasMany(Problem::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(Change::class);
    }
}
