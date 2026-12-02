<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organisation extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['is_own' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function persons(): HasMany
    {
        return $this->hasMany(Person::class);
    }

    /** Attentie (algemene opzoeklijst): geldt voor alle aanmelders van deze organisatie. */
    public function attention(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class, 'attention_id');
    }
}
