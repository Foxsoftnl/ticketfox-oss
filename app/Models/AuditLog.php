<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Regel in de auditlog (zie App\Support\Audit). Alleen-toevoegen: wijzigen of los verwijderen kan niet;
 * opschonen gebeurt alleen na de bewaartermijn (Instellingen → Verantwoord datagebruik).
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime', 'changes' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('De auditlog kan niet gewijzigd worden.'));
        static::deleting(fn () => throw new LogicException('Regels uit de auditlog kunnen niet verwijderd worden.'));
    }
}
