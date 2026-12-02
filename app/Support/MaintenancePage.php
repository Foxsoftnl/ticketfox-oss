<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Pagina tijdens een update (artisan down): op het eigen adres, met de verwachte eindtijd uit het aangekondigde
 * onderhoud (beheerportaal → Updates). Ververst vanzelf; zonder aankondiging "binnen enkele minuten".
 */
class MaintenancePage
{
    /**
     * @param  bool  $locked  omgeving afgesloten tijdens aangekondigd onderhoud (anders: de update zelf, artisan down)
     */
    public static function response(Request $request, bool $locked = false): Response
    {
        $until = self::until();
        $m = PlatformSettings::get('maintenance');
        $kind = ($m['kind'] ?? 'update') === 'maintenance' && $locked ? 'maintenance' : 'update';
        $headers = ['Retry-After' => '30', 'Cache-Control' => 'no-store'] + ($locked ? ['X-TicketFox-Maintenance' => 'locked'] : []);
        // Inertia-bezoek (klik in de app): volledige pagina laden, dan krijgt de bezoeker de onderhoudspagina
        if ($locked && $request->header('X-Inertia')) {
            return response('', 409, ['X-Inertia-Location' => $request->fullUrl()] + $headers);
        }
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            $message = match (true) {
                $kind === 'maintenance' && $until => __('TicketFox is under maintenance, expected back online at ± :time.', ['time' => $until]),
                $kind === 'maintenance' => __('TicketFox is under maintenance.'),
                (bool) $until => __('TicketFox is being updated, expected back online at ± :time.', ['time' => $until]),
                default => __('TicketFox is being updated.'),
            };

            return response()->json(['message' => $message, 'until' => $until], 503, $headers);
        }

        return response()->view('maintenance', ['until' => $until, 'kind' => $kind,
            'title' => $locked ? ($m['title'] ?? null) : null, 'description' => $locked ? ($m['description'] ?? null) : null], 503, $headers);
    }

    /** Eindtijd van het onderhoud (HH:MM), als die nog moet komen. */
    public static function until(): ?string
    {
        try {
            $end = PlatformSettings::get('maintenance')['ends_at'] ?? null;
            $at = $end ? Carbon::parse($end)->timezone(config('app.timezone')) : null;

            return $at && $at->isFuture() ? $at->format('H:i') : null;
        } catch (Throwable) {
            return null;
        }
    }
}
