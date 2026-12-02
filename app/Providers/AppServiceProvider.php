<?php

namespace App\Providers;

use App\Contracts\Licensing;
use App\Contracts\TenantHosting;
use App\Listeners\ApplyMailRestrictions;
use App\Listeners\RemoveDefaultAccount;
use App\Mail\GraphTransport;
use App\Mail\UnconfiguredTransport;
use App\Support\Audit;
use App\Support\LiveUpdates;
use App\Support\LocalHosting;
use App\Support\MailLog;
use App\Support\MailRouting;
use App\Support\NoLicensing;
use App\Support\SettingsSchema;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Application;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Open-source standaard; TicketFox Cloud (cloud/) vervangt dit door de licentie uit het beheerportaal
        $this->app->singletonIf(Licensing::class, NoLicensing::class);
        $this->app->singletonIf(TenantHosting::class, LocalHosting::class);
        // Taal van de installatie onthouden: app()->setLocale() overschrijft config('app.locale') per verzoek/omgeving
        config(['app.install_locale' => config('app.locale')]);

        // App::withLocale('en', fn () => …): iets in een andere taal opbouwen (mail aan een persoon, auditregel) en
        // daarna terug naar de taal van dit verzoek. Zelfde werking als Illuminate\Support\Traits\Localizable.
        Application::macro('withLocale', function (?string $locale, callable $callback) {
            /** @var Application $this */
            if (! $locale) {
                return $callback();
            }
            $original = $this->getLocale();
            try {
                $this->setLocale($locale);

                return $callback();
            } finally {
                $this->setLocale($original);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Vertalingen in delen (lang/parts/<deel>/<taal>.json) naast lang/<taal>.json; zie docs/VERTALEN.md
        foreach (glob(lang_path('parts/*'), GLOB_ONLYDIR) ?: [] as $dir) {
            $this->app['translator']->addJsonPath($dir);
        }

        Event::listen(MessageSending::class, ApplyMailRestrictions::class);
        // Elke verzonden mail in het logboek van deze server (beheerportaal → Verzonden mails)
        Event::listen(MessageSent::class, fn (MessageSent $e) => MailLog::record($e->message));
        // Uitgaande mail via Microsoft 365 (Graph); welke server per omgeving bepaalt MailRouting
        Mail::extend('graph', fn (array $c) => new GraphTransport(
            (string) $c['tenant_id'], (string) $c['client_id'], (string) $c['client_secret'], (string) $c['mailbox']));
        // Geen mailserver ingesteld: weigeren met een duidelijke melding (zie MailRouting)
        Mail::extend('unconfigured', fn () => new UnconfiguredTransport);
        // Buiten een omgeving (beheerportaal, nieuwe omgeving): mailserver van Foxsoft als die is ingesteld
        $this->app->booted(fn () => MailRouting::apply());
        // Live updates: gewijzigde kaarten melden via Reverb (één bericht per request)
        $this->app->scoped(LiveUpdates::class);
        LiveUpdates::register();
        // Auditlog: elke wijziging, koppeling en inlogpoging vastleggen (hoofdmenu → Auditlog)
        Audit::register();
        SettingsSchema::register();
        // DefaultUser1 weg zodra een eigen SaaS Admin van de organisatie inlogt
        Event::listen(Login::class, RemoveDefaultAccount::class);

        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // Wachtwoordbeleid per omgeving (Instellingen → Inloginstellingen); centraal: gewoon zoals ingesteld
        Password::defaults(function (): Password {
            $cfg = tenant() ? SettingsSchema::values('inloggen') : ['password_min' => 12, 'password_mixed' => true, 'password_numbers' => true, 'password_symbols' => false, 'password_uncompromised' => true];
            $rule = Password::min((int) $cfg['password_min'])->letters();
            if ($cfg['password_mixed']) {
                $rule->mixedCase();
            }
            if ($cfg['password_numbers']) {
                $rule->numbers();
            }
            if ($cfg['password_symbols']) {
                $rule->symbols();
            }
            if ($cfg['password_uncompromised'] && app()->isProduction()) {
                $rule->uncompromised();
            }

            return $rule;
        });
    }
}
