<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Platforminstellingen in de centrale database (versleuteld opgeslagen), bv. de mailserver van Foxsoft. */
class PlatformSettings
{
    protected static array $cache = [];

    protected static function table()
    {
        return DB::connection(config('tenancy.database.central_connection'))->table('platform_settings');
    }

    public static function get(string $key, array $default = []): array
    {
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }
        try {
            // Via de cache (centraal, niet per omgeving): de onderhoudsaankondiging wordt bij elk verzoek bekeken
            $raw = Cache::store()->remember(self::cacheKey($key), 600, fn () => (string) self::table()->where('key', $key)->value('value'));

            return self::$cache[$key] = $raw ? (json_decode(Crypt::decryptString($raw), true) ?: $default) : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public static function put(string $key, array $value): void
    {
        self::table()->updateOrInsert(['key' => $key], ['value' => Crypt::encryptString(json_encode($value)), 'updated_at' => now(), 'created_at' => now()]);
        unset(self::$cache[$key]);
        Cache::store()->forget(self::cacheKey($key));
    }

    protected static function cacheKey(string $key): string
    {
        return 'platform_settings:'.$key;
    }
}
