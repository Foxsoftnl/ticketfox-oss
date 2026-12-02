<?php

namespace App\Http\Middleware;

use App\Models\MobileDevice;
use App\Support\MobileSettings;
use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** TicketFox Mobiel alleen als die aan staat (Instellingen → Mobiele app); deelt wat de app toestaat met de schermen. */
class MobileEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $s = MobileSettings::get();
        if (! $s['enabled']) {
            return $request->expectsJson() && ! $request->header('X-Inertia') ? response()->json(['message' => __('The mobile app is turned off.')], 404) : redirect('/dashboard');
        }
        Inertia::share('mobile', fn () => [
            'tickets_create' => (bool) $s['tickets_create'], 'tickets_swipe' => (bool) $s['tickets_swipe'],
            'assets_view' => (bool) $s['assets_view'], 'assets_scan' => (bool) $s['assets_scan'],
            'assets_edit' => (bool) $s['assets_edit'], 'assets_create' => (bool) $s['assets_create'],
            'planning' => Modules::enabled('planning') && $request->user()?->permits('planning.board', 'read'),
            // Pincode op dit apparaat: vergrendelen bij openen van de app en na lang op de achtergrond
            'lock' => ($s['device_choice'] ?? true) && ($s['pin'] ?? true) && (bool) MobileDevice::current($request)?->pin_hash ? [
                'on_open' => (bool) ($s['lock_on_open'] ?? true), 'minutes' => $s['lock_minutes'],
            ] : null,
        ]);

        return $next($request);
    }
}
