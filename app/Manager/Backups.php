<?php

namespace App\Manager;

use App\Environments\EnvironmentPackage;
use App\Http\Middleware\InitializeTenancy;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Back-ups van een eigen installatie: een volledige, versleutelde export (zie EnvironmentPackage) van de
 * productieomgeving in storage/backups, met het back-upwachtwoord uit .env. Elke nacht automatisch, en met de hand
 * via de beheerpagina. Terugzetten vervangt de productieomgeving door de back-up.
 */
class Backups
{
    public static function dir(): string
    {
        $dir = base_path('storage/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /** @return list<array{name: string, size: int, created_at: string}> nieuwste eerst */
    public static function list(): array
    {
        return collect(File::glob(self::dir().'/*.'.EnvironmentPackage::EXTENSION))
            ->map(fn ($f) => ['name' => basename($f), 'size' => filesize($f), 'created_at' => date('c', filemtime($f))])
            ->sortByDesc('created_at')->values()->all();
    }

    public static function path(string $name): string
    {
        if (! preg_match('/^[A-Za-z0-9._-]+\.'.EnvironmentPackage::EXTENSION.'$/', $name)) {
            throw new RuntimeException(__('This backup does not exist.'));
        }

        return self::dir().'/'.$name;
    }

    public static function password(): string
    {
        $password = (string) config('ticketfox.backup_password');
        if ($password === '') {
            throw new RuntimeException(__('No backup password has been set (TICKETFOX_BACKUP_PASSWORD in .env).'));
        }

        return $password;
    }

    /** Nieuwe back-up van de productieomgeving; oude back-ups (ouder dan het ingestelde aantal dagen) weg. */
    public static function make(): string
    {
        $tenant = InitializeTenancy::singleTenant() ?? throw new RuntimeException(__('TicketFox has not been set up yet.'));
        $name = 'ticketfox-'.now()->format('Y-m-d-His').'.'.EnvironmentPackage::EXTENSION;
        app(EnvironmentPackage::class)->export($tenant, self::password(), self::dir().'/'.$name);
        self::prune();

        return $name;
    }

    /** Productieomgeving vervangen door deze back-up. */
    public static function restore(string $name): void
    {
        $tenant = InitializeTenancy::singleTenant() ?? throw new RuntimeException(__('TicketFox has not been set up yet.'));
        app(EnvironmentPackage::class)->replace($tenant, self::path($name), self::password());
    }

    public static function prune(): void
    {
        $keep = max(1, (int) config('ticketfox.backup_keep_days', 14));
        foreach (self::list() as $b) {
            if (now()->subDays($keep)->isAfter($b['created_at'])) {
                File::delete(self::dir().'/'.$b['name']);
            }
        }
    }

    public static function uniqueId(): string
    {
        return Str::lower(Str::random(8));
    }
}
