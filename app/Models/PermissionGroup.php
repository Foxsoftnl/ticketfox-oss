<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Rechtengroep: rechtenmatrix (onderdeel × actie), gekoppeld aan behandelaarsgroepen en/of rechtstreeks aan behandelaars.
 */
class PermissionGroup extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['permissions' => 'array'];

    /** De beheerrol: wie in deze rechtengroep zit (direct of via een behandelaarsgroep) is SaaS Admin. */
    public const SAAS_ADMIN = 'SaaS Admin';

    public function isSaasAdmin(): bool
    {
        return $this->name === self::SAAS_ADMIN;
    }

    public function operatorGroups(): BelongsToMany
    {
        return $this->belongsToMany(OperatorGroup::class);
    }

    public function operators(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** Alleen geldige onderdelen/acties bewaren. */
    public function setPermissionsAttribute(mixed $value): void
    {
        $this->attributes['permissions'] = json_encode(Permissions::sanitize(is_array($value) ? $value : []));
    }
}
