<?php

namespace App\Manager;

use Illuminate\Support\Facades\File;

/**
 * Bestanden van de beheerpagina in storage/manager: opdrachten voor het update-hulpje (requests/), wat dat hulpje
 * terugschrijft (status/), en de staat van lopende taken. Het hulpje (deploy/selfhosted/updater.sh) leest en schrijft
 * dezelfde map; zo heeft de app zelf geen toegang tot Docker nodig.
 */
class ManagerStore
{
    public static function dir(string $sub = ''): string
    {
        $dir = base_path('storage/manager'.($sub ? '/'.$sub : ''));
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /** @return array<string, mixed>|null */
    public static function read(string $sub, string $name): ?array
    {
        $file = self::dir($sub).'/'.$name.'.json';

        return is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: null) : null;
    }

    public static function write(string $sub, string $name, array $data): void
    {
        File::put(self::dir($sub).'/'.$name.'.json', json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
}
