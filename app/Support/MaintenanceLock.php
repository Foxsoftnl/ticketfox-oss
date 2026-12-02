<?php

namespace App\Support;

use App\Http\Middleware\HandleInertiaRequests;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

/**
 * Omgeving afgesloten tijdens aangekondigd onderhoud (beheerportaal → Updates → Onderhoud, "Omgeving afsluiten").
 * Tussen begin en einde ziet iedereen de onderhoudspagina en kan niemand inloggen, behalve vanaf de opgegeven
 * IP-adressen.
 */
class MaintenanceLock
{
    /** Het onderhoud als de omgeving nu afgesloten is, anders null. @return array<string, mixed>|null */
    public static function active(): ?array
    {
        $m = HandleInertiaRequests::maintenance();
        if (! $m || empty($m['lock'])) {
            return null;
        }
        try {
            return now()->gte(Carbon::parse($m['starts_at'])) ? $m : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Mag dit verzoek erdoor (IP op de lijst)? */
    public static function allows(Request $request, array $m): bool
    {
        $ranges = array_values(array_filter(array_map('strval', (array) ($m['allowed_ips'] ?? []))));

        return $ranges !== [] && IpUtils::checkIp((string) $request->ip(), $ranges);
    }

    /** Afgesloten voor dit verzoek? */
    public static function blocks(Request $request): bool
    {
        return ($m = self::active()) !== null && ! self::allows($request, $m);
    }
}
