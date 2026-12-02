<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Map in het kennissysteem (boomstructuur). */
class KnowledgeFolder extends Model
{
    use Archivable;

    protected $guarded = ['id', 'archived_at'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('name');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KnowledgeItem::class, 'folder_id');
    }

    /** "Hardware / Printers" */
    public function path(): string
    {
        $parts = [$this->name];
        $p = $this->parent;
        for ($i = 0; $p && $i < 10; $i++, $p = $p->parent) {
            array_unshift($parts, $p->name);
        }

        return implode(' / ', $parts);
    }
}
