<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PortalController;
use App\Models\Person;
use App\Models\User;
use App\Services\Auth\SsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Inloggen via de identity provider (OpenID Connect): voor behandelaars en voor de selfserviceportal. */
class SsoController extends Controller
{
    public function start(Request $request, SsoService $sso, string $audience): Response
    {
        abort_unless(isset(SsoService::AUDIENCES[$audience]) && $sso->mode($audience) !== 'off', 404);
        // Wachtwoord bevestigen (bv. Beveiliging) voor wie via SSO inlogt: opnieuw bij de identity provider
        $request->session()->put('sso.confirm', $audience === 'behandelaar' && $request->boolean('bevestigen'));
        try {
            return redirect()->away($sso->redirectUrl($request, $audience));
        } catch (\Throwable $e) {
            report($e);

            return $this->fail($audience, $e->getMessage());
        }
    }

    public function callback(Request $request, SsoService $sso): RedirectResponse
    {
        $audience = $request->session()->get('sso.audience', 'behandelaar');
        try {
            $r = $sso->handleCallback($request);
        } catch (\Throwable $e) {
            report($e);

            return $this->fail($audience, $e->getMessage());
        }

        if ($r['audience'] === 'portaal') {
            $person = Person::query()->active()->whereRaw('lower(email) = ?', [$r['email']])->orderBy('id')->first();
            if (! PortalController::allowed($person)) {
                return $this->fail('portaal', __('You do not (yet) have access to the self-service portal with :email. Please contact the service desk.', ['email' => $r['email']]));
            }
            Auth::guard('portal')->login($person, true);
            $request->session()->regenerate();
            $person->forceFill(['ssp_last_login_at' => now()])->save();

            return PortalController::afterLogin($request);
        }

        $user = User::query()->active()->where('can_login', true)->whereRaw('lower(email) = ?', [$r['email']])->first();
        if (! $user) {
            return $this->fail('behandelaar', __('There is no operator with email address :email who is allowed to sign in.', ['email' => $r['email']]));
        }
        $confirming = (bool) $request->session()->pull('sso.confirm');
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('auth.via_sso', true);
        if ($confirming) {
            // Telt als wachtwoord bevestigd: terug naar waar je heen wilde (bv. Beveiliging)
            $request->session()->passwordConfirmed();
        }

        return redirect()->intended('/dashboard');
    }

    protected function fail(string $audience, string $message): RedirectResponse
    {
        return redirect($audience === 'portaal' ? '/portaal/inloggen' : '/login?als=behandelaar')->with('sso_error', $message);
    }
}
