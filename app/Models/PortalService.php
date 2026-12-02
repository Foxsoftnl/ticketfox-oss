<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasPortalAudience;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Dienst in de selfserviceportal: een tegel met een omschrijving en één of meer formulieren. */
class PortalService extends Model
{
    use Archivable, HasPortalAudience;

    protected $fillable = ['name', 'description', 'icon', 'keywords', 'position', 'active', 'organisation_ids', 'location_ids', 'person_group_ids'];

    protected $casts = ['active' => 'boolean', 'organisation_ids' => 'array', 'person_group_ids' => 'array'];

    protected $attributes = ['icon' => 'ticket', 'active' => true, 'position' => 0];

    /** Pictogrammen waaruit gekozen kan worden (namen uit de portaal-iconenset). */
    public const ICONS = ['ticket', 'alert', 'laptop', 'monitor', 'printer', 'phone', 'key', 'user-plus', 'shield', 'wifi', 'mail',
        'cart', 'package', 'wrench', 'globe', 'database', 'file', 'calendar', 'building', 'help'];

    public function forms(): HasMany
    {
        return $this->hasMany(PortalForm::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Diensten die deze persoon in het portaal ziet: actief, "Beschikbaar voor" past bij de persoon (organisatie/persoonsgroep),
     * en heeft de dienst formulieren, dan minstens één formulier dat de persoon mag zien.
     */
    public function scopeVisibleFor(Builder $q, Person $p): Builder
    {
        $visibleForm = fn ($f) => $f->visibleFor($p);

        return $q->active()->where('active', true)->forAudience($p)
            ->where(fn ($w) => $w->whereDoesntHave('forms', fn ($f) => $f->where('active', true))->orWhereHas('forms', $visibleForm));
    }

    public function visibleTo(Person $p): bool
    {
        return ! $this->archived_at && $this->active && $this->audienceAllows($p)
            && (! $this->forms()->where('active', true)->exists() || $this->forms()->visibleFor($p)->exists());
    }
}
