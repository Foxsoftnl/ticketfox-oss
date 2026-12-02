<?php

namespace App\Manager;

use App\Support\SystemInfo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Updates van een eigen installatie. Foxsoft publiceert nieuwe versies (GitHub-releases); de beheerder kiest zelf
 * wanneer hij installeert. Installeren doet het update-hulpje (deploy/selfhosted/updater.sh): de app zet alleen
 * een opdracht klaar in storage/manager/requests en leest de voortgang uit storage/manager/status.
 */
class Updates
{
    public static function current(): string
    {
        return SystemInfo::version()['version'];
    }

    /** @return array{tag: string, name: string, notes: string, published_at: ?string, url: ?string}|null */
    public static function latest(bool $fresh = false): ?array
    {
        if ($fresh) {
            Cache::forget('manager:latest-release');
        }

        return Cache::remember('manager:latest-release', 3600, function () {
            try {
                $r = Http::timeout(8)->acceptJson()->get((string) config('ticketfox.releases_url'));
                if (! $r->ok() || ! $r->json('tag_name')) {
                    return null;
                }

                return ['tag' => (string) $r->json('tag_name'), 'name' => (string) ($r->json('name') ?: $r->json('tag_name')),
                    'notes' => (string) $r->json('body'), 'published_at' => $r->json('published_at'), 'url' => $r->json('html_url')];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    public static function available(): bool
    {
        $latest = self::latest();

        return $latest && ltrim($latest['tag'], 'v') !== ltrim(self::current(), 'v');
    }

    public static function request(string $tag): void
    {
        ManagerStore::write('requests', 'update', ['action' => 'update', 'tag' => $tag, 'requested_at' => now()->toIso8601String()]);
        ManagerStore::write('status', 'update', ['status' => 'requested', 'tag' => $tag, 'log' => '', 'updated_at' => now()->toIso8601String()]);
    }

    /** @return array<string, mixed>|null */
    public static function status(): ?array
    {
        return ManagerStore::read('status', 'update');
    }

    /** Draait het update-hulpje (schrijft elke minuut een teken van leven)? */
    public static function helperAlive(): bool
    {
        $c = ManagerStore::read('status', 'containers');

        return isset($c['at']) && now()->subMinutes(3)->isBefore($c['at']);
    }
}
