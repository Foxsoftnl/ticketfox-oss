<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Toegang op IP-adres per omgeving (beheerportaal → omgeving → Toegang op IP-adres).
 *
 * - Lege lijst: overal bereikbaar.
 * - Scope "all": de hele omgeving alleen vanaf de lijst; "operators": alleen het behandelaarsdeel,
 *   het selfserviceportaal blijft overal bereikbaar (bv. medewerkers thuis).
 *
 * Het IP-adres is dat van de bezoeker zoals Cloudflare → Nginx Proxy Manager het doorgeeft (TRUSTED_PROXIES).
 */
class IpAccess
{
    /** Engelse brontekst; vertaald via scopes(). */
    public const SCOPES = [
        'all' => 'Entire environment',
        'operators' => 'Operators only (self-service portal reachable everywhere)',
    ];

    /** @return array<string, string> scope => vertaald label */
    public static function scopes(): array
    {
        return array_map(fn (string $label) => __($label), self::SCOPES);
    }

    public static function allows(Request $request): bool
    {
        $ranges = self::ranges();
        if ($ranges === []) {
            return true;
        }
        if (tenant('ip_scope') === 'operators' && $request->is('portaal', 'portaal/*', 'sso/portaal/*', 'huisstijl/*')) {
            return true;
        }
        // Terugkeer na SSO is één adres voor behandelaars en portaal: doorlaten als de SSO-login voor het portaal is gestart
        if (tenant('ip_scope') === 'operators' && $request->is('sso/callback') && $request->hasSession()
            && $request->session()->get('sso.audience') === 'portaal') {
            return true;
        }

        return IpUtils::checkIp((string) $request->ip(), $ranges);
    }

    /** @return list<string> */
    public static function ranges(): array
    {
        return array_values(array_filter(array_map(
            fn ($r) => is_array($r) ? (string) ($r['ip'] ?? '') : (string) $r,
            (array) (tenant('allowed_ips') ?? []),
        )));
    }

    /** Geldig IPv4/IPv6-adres of -reeks (CIDR)? */
    public static function valid(string $range): bool
    {
        [$ip, $mask] = array_pad(explode('/', $range, 2), 2, null);
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        if ($mask === null) {
            return true;
        }
        $max = str_contains($ip, ':') ? 128 : 32;

        return ctype_digit($mask) && (int) $mask >= 0 && (int) $mask <= $max;
    }
}
