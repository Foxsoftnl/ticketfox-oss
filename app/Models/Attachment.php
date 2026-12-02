<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/** Bijlage: geüpload document (op de tenant-schijf) of URL-koppeling. */
class Attachment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['visible_to_caller' => 'boolean', 'flagged' => 'boolean', 'size' => 'integer'];

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isUrl(): bool
    {
        return $this->path === null && $this->url !== null;
    }

    protected static function booted(): void
    {
        // Bestand opruimen als de bijlage verdwijnt (niet als een kopie hetzelfde bestand nog gebruikt)
        static::deleted(function (Attachment $a) {
            if ($a->path && ! self::where('path', $a->path)->exists()) {
                Storage::disk('local')->delete($a->path);
            }
        });
    }
}
