<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\PasswordResetLinkResponse;
use App\Models\User;
use App\Services\Auth\SsoService;
use App\Support\LoginBranding;
use App\Support\LoginThrottle;
use App\Support\SettingsSchema;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Neutrale melding bij "wachtwoord vergeten" (bestaan van accounts verbergen, instelbaar)
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class,
            fn ($app, $p) => new PasswordResetLinkResponse($p['status'] ?? '', true));
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class,
            fn ($app, $p) => new PasswordResetLinkResponse($p['status'] ?? ''));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // Gearchiveerde behandelaars en behandelaars zonder "Heeft toegang" kunnen niet inloggen
        Fortify::authenticateUsing(function (Request $request) {
            // Inloggen met e-mailadres/inlognaam óf personeelsnummer (van de gekoppelde persoon)
            $login = Str::lower(trim((string) $request->input('email')));
            // Te veel mislukte pogingen: account tijdelijk geblokkeerd (zelfde teller als de selfserviceportal)
            if ($wait = LoginThrottle::blockedFor($login)) {
                throw ValidationException::withMessages(['email' => LoginThrottle::message($wait)]);
            }
            $user = User::query()->active()->where('can_login', true)
                ->where(fn ($q) => $q->where('email', $login)->orWhereHas('person', fn ($p) => $p->whereRaw('lower(number) = ?', [$login])
                    ->orWhereRaw('lower(ssp_login) = ?', [$login])->orWhereRaw('lower(email) = ?', [$login])))
                ->orderByRaw('lower(email) = ? desc', [$login])->first();
            if (! $user || ! Hash::check($request->input('password'), $user->password)) {
                LoginThrottle::hit($login);

                return null;
            }
            LoginThrottle::clear($login);
            // Alleen via SSO: wachtwoord alleen nog als noodtoegang voor applicatiebeheerders (als dat aan staat)
            $sso = app(SsoService::class);
            if ($sso->mode('behandelaar') === 'only' && ! ($sso->settings()['sso_break_glass'] && $user->permits('admin.login', 'write'))) {
                throw ValidationException::withMessages(['email' => __('Sign in via :provider.', ['provider' => $sso->label()])]);
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()) && (! tenant() || (SettingsSchema::values('inloggen')['password_reset_operators'] ?? true)),
            'status' => $request->session()->get('status'),
            'mode' => $request->query('als') === 'behandelaar' ? 'behandelaar' : null,
            'ssoError' => $request->session()->get('sso_error'),
            'login' => tenant() ? LoginBranding::shared() : null,
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        // Wie via SSO inlogt (bv. Microsoft) bevestigt ook via SSO: een TicketFox-wachtwoord is er dan vaak niet
        Fortify::confirmPasswordView(function (Request $request) {
            $sso = app(SsoService::class);

            return Inertia::render('auth/confirm-password', [
                'sso' => $sso->mode('behandelaar') !== 'off' ? ['label' => $sso->label(), 'preferred' => (bool) $request->session()->get('auth.via_sso')] : null,
            ]);
        });
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        // Blokkeren per account gebeurt in authenticateUsing (LoginThrottle, te resetten door een beheerder);
        // dit is alleen nog een grove rem op heel veel pogingen vanaf één IP-adres.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(60)->by('login-ip|'.$request->ip()));

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
