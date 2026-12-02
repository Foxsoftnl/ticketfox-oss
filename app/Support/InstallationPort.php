<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Eigen installatie: wat hoort er bij de poort waarop een verzoek binnenkomt (productie, acceptatie of de
 * beheerpagina)? Kijkt naar de poort waarop de server luistert, niet naar wat een proxy doorgeeft.
 */
class InstallationPort
{
    public const PRODUCTION = 'production';

    public const ACCEPTANCE = 'acceptance';

    public const MANAGER = 'manager';

    public static function of(Request $request): string
    {
        if (! config('ticketfox.single')) {
            return self::PRODUCTION;
        }
        $port = (int) ($request->server('SERVER_PORT') ?: $request->getPort());

        return match ($port) {
            (int) config('ticketfox.ports.manager') => self::MANAGER,
            (int) config('ticketfox.ports.acceptance') => self::ACCEPTANCE,
            default => self::PRODUCTION,
        };
    }
}
