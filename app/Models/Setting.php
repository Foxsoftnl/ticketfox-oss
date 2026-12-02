<?php

namespace App\Models;

use App\Support\Modules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Losse instelling per omgeving (key → JSON-waarde), met cache.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = ['value' => 'array'];

    /** Per verzoek onthouden (ook "niet ingesteld"), per omgeving. Gewist bij opslaan en bij een (nieuwe) omgeving. */
    protected static array $memo = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        $memoKey = (function_exists('tenant') ? (string) tenant('id') : '').'|'.$key;
        if (! array_key_exists($memoKey, static::$memo)) {
            // In een array, zodat ook "bestaat niet" (null) in de cache komt en niet elke keer de database raakt
            $cached = Cache::remember('setting:'.$key, 3600, fn () => ['v' => static::find($key)?->value]);
            static::$memo[$memoKey] = is_array($cached) && array_key_exists('v', $cached) ? $cached['v'] : $cached;
        }

        return static::$memo[$memoKey] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => auth('web')->id()]);
        Cache::forget('setting:'.$key);
        static::flushMemo();
        Modules::flush();
    }

    public static function flushMemo(): void
    {
        static::$memo = [];
    }

    protected static function booted(): void
    {
        // Ook bij opslaan/verwijderen buiten put() om
        static::saved(function (self $s) {
            Cache::forget('setting:'.$s->key);
            static::flushMemo();
        });
        static::deleted(function (self $s) {
            Cache::forget('setting:'.$s->key);
            static::flushMemo();
        });
    }
}
