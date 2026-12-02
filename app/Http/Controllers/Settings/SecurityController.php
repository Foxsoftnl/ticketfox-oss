<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use App\Models\MobileDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class SecurityController extends Controller
{
    /**
     * Show the user's security settings page.
     */
    /** Leesbare naam uit de user-agent (bv. "iPhone · Safari"). */
    public static function deviceName(string $ua): string
    {
        $device = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone', str_contains($ua, 'iPad') => 'iPad', str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Macintosh') => 'Mac', str_contains($ua, 'Windows') => 'Windows', default => __('Device'),
        };
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'CriOS') || str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox') || str_contains($ua, 'FxiOS') => 'Firefox', str_contains($ua, 'Safari') => 'Safari', default => null,
        };

        return $browser ? "{$device} · {$browser}" : $device;
    }

    /** Mobiel apparaat vergeten: daar opnieuw inloggen en opnieuw eigen/gedeeld kiezen (en een nieuwe pincode). */
    public function forgetDevice(Request $request, MobileDevice $device): RedirectResponse
    {
        abort_unless($device->user_id === $request->user()->id, 404);
        $device->delete();

        return back();
    }

    public function edit(TwoFactorAuthenticationRequest $request): Response
    {
        $props = [
            'canManageTwoFactor' => Features::canManageTwoFactorAuthentication(),
            'canManagePasskeys' => Features::canManagePasskeys(),
            'passkeys' => Features::canManagePasskeys()
                ? $request->user()
                    ->passkeys()
                    ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
                    ->latest()
                    ->get()
                    ->map(fn ($passkey) => [
                        'id' => $passkey->id,
                        'name' => $passkey->name,
                        'authenticator' => $passkey->authenticator,
                        'created_at_diff' => $passkey->created_at->diffForHumans(),
                        'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
                    ])
                    ->values()
                    ->all()
                : [],
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            // TicketFox Mobiel: apparaten van deze behandelaar (vergeten = opnieuw inloggen en nieuwe pincode)
            'mobileDevices' => MobileDevice::query()->where('user_id', $request->user()->id)->latest('last_used_at')->get()
                ->map(fn (MobileDevice $d) => [
                    'id' => $d->id, 'kind' => $d->kind, 'pin' => (bool) $d->pin_hash, 'name' => self::deviceName((string) $d->name),
                    'last_used' => $d->last_used_at?->diffForHumans(), 'current' => MobileDevice::current($request)?->id === $d->id,
                ])->values(),
        ];

        if (Features::canManageTwoFactorAuthentication()) {
            $request->ensureStateIsValid();

            $props['twoFactorEnabled'] = $request->user()->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        return Inertia::render('settings/security', $props);
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => $request->password,
            'password_must_change' => false,
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password updated.')]);

        return back();
    }
}
