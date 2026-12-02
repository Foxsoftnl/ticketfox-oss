<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;

/** Wijzigingssjabloon: soort, categorie, verzoek en een vaste set activiteiten per fase. */
class ChangeTemplate extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    protected $casts = ['activities' => 'array', 'evaluation' => 'boolean', 'acceptance' => 'boolean'];
}
