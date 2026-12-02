<?php

namespace App\Http\Middleware;

use App\Http\Controllers\MobileController;
use App\Models\MobileDevice;
use App\Models\User;
use App\Support\MobileSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * TicketFox Mobiel op een apparaat:
 * - nog niet gekozen (in de app): eerst kiezen eigen of gedeeld apparaat;
 * - eigen apparaat met pincode: na X minuten niet gebruiken vergrendeld (de werkplek alleen op een telefoon of met mobiele weergave);
 * - gedeeld apparaat: na X minuten niet gebruiken uitgelogd.
 * Het belletje dat elke minuut ververst telt niet als gebruik.
 */
class MobileDeviceLock
{
    public const LAST = 'mobile.last';

    public const UNLOCKED = 'mobile.unlocked';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || $request->routeIs('mobile.device*', 'mobile.unlock*', 'logout')) {
            return $next($request);
        }
        $s = MobileSettings::get();
        if (! $s['enabled'] || ! ($s['device_choice'] ?? true)) {
            return $next($request);
        }
        $device = MobileDevice::current($request);
        $inApp = $request->is('m', 'm/*');
        // Werkplek in een desktopbrowser (bv. /m getest in Edge) nooit vergrendelen; op de telefoon wel
        if (! $inApp && ! MobileController::wantsMobile($request)) {
            return $next($request);
        }
        if (! $device) {
            return $inApp && $request->isMethod('GET') && ! $request->expectsJson() ? redirect('/m/apparaat') : $next($request);
        }

        $last = (int) $request->session()->get(self::LAST, 0);
        $idle = $last ? (time() - $last) / 60 : 0;

        if (! $device->isPrivate()) {
            if ($last && $idle > $s['shared_minutes']) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return $request->expectsJson() ? response()->json(['message' => __('Signed out')], 401)
                    : redirect('/login')->with('status', __('You have been signed out because the app was not used for a while (shared device).'));
            }
        } elseif (($s['pin'] ?? true) && $device->pin_hash
            && (! $request->session()->get(self::UNLOCKED) || $idle > $s['lock_minutes'])) {
            $request->session()->forget(self::UNLOCKED);
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['message' => __('Device locked')], 423);
            }
            if ($request->isMethod('GET')) {
                $request->session()->put('mobile.intended', $request->fullUrl());
            }

            return $request->header('X-Inertia') ? Inertia::location('/m/ontgrendelen') : redirect('/m/ontgrendelen');
        }

        if (! $request->routeIs('notifications.index')) {
            $request->session()->put(self::LAST, time());
            if (! $device->last_used_at || $device->last_used_at->lt(now()->subMinutes(5))) {
                $device->forceFill(['last_used_at' => now()])->save();
            }
        }

        return $next($request);
    }
}
