<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use Archivable;

    protected $guarded = ['id'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('name');
    }

    public function firstLineGroup(): BelongsTo
    {
        return $this->belongsTo(OperatorGroup::class, 'first_line_group_id');
    }

    public function secondLineGroup(): BelongsTo
    {
        return $this->belongsTo(OperatorGroup::class, 'second_line_group_id');
    }
}
