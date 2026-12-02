<?php

namespace App\Environments;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Gemaakte exports van een omgeving (zie EnvironmentPackage): het .tfx-bestand plus een klein JSON-bestand met de
 * status. Staan buiten de bestandenmap van de omgeving (anders zou de volgende export de vorige bevatten) en worden
 * na KEEP_DAYS dagen opgeruimd.
 */
class EnvironmentExports
{
    public const KEEP_DAYS = 7;

    public static function dir(string $tenantId): string
    {
        return base_path('storage/app/environment-exports/'.$tenantId);
    }

    /** @return array<string, mixed> */
    public static function create(string $tenantId, array $meta): array
    {
        $id = (string) Str::uuid();
        $export = ['id' => $id, 'status' => 'pending', 'created_at' => now()->toIso8601String(), 'size' => null, 'error' => null] + $meta;
        self::save($tenantId, $export);

        return $export;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $tenantId, string $id): ?array
    {
        if (! Str::isUuid($id) || ! is_file($meta = self::dir($tenantId).'/'.$id.'.json')) {
            return null;
        }

        return json_decode((string) file_get_contents($meta), true) ?: null;
    }

    public static function update(string $tenantId, string $id, array $changes): void
    {
        if ($export = self::find($tenantId, $id)) {
            self::save($tenantId, array_merge($export, $changes));
        }
    }

    public static function file(string $tenantId, string $id): string
    {
        return self::dir($tenantId).'/'.$id.'.'.EnvironmentPackage::EXTENSION;
    }

    /** @return list<array<string, mixed>> nieuwste eerst */
    public static function list(string $tenantId): array
    {
        self::prune($tenantId);

        return collect(File::glob(self::dir($tenantId).'/*.json'))
            ->map(fn ($f) => json_decode((string) file_get_contents($f), true))
            ->filter()
            ->sortByDesc('created_at')
            ->values()
            ->all();
    }

    public static function delete(string $tenantId, string $id): void
    {
        if (Str::isUuid($id)) {
            File::delete([self::file($tenantId, $id), self::dir($tenantId).'/'.$id.'.json']);
        }
    }

    /** Exports ouder dan KEEP_DAYS dagen weg (ook het bestand). */
    public static function prune(string $tenantId): void
    {
        foreach (File::glob(self::dir($tenantId).'/*.json') as $meta) {
            $export = json_decode((string) file_get_contents($meta), true) ?: [];
            if (now()->subDays(self::KEEP_DAYS)->isAfter($export['created_at'] ?? now())) {
                self::delete($tenantId, (string) ($export['id'] ?? ''));
            }
        }
    }

    protected static function save(string $tenantId, array $export): void
    {
        File::ensureDirectoryExists(self::dir($tenantId));
        File::put(self::dir($tenantId).'/'.$export['id'].'.json', json_encode($export, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
