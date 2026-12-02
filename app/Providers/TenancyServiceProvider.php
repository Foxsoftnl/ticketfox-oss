<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\TenantHosting;
use App\Http\Middleware\InitializeTenancy;
use App\Listeners\ConfigureMailRouting;
use App\Support\Locales;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;

class TenancyServiceProvider extends ServiceProvider
{
    // By default, no namespace is used to support the callable array syntax.
    public static string $controllerNamespace = '';

    public function events()
    {
        return [
            // Tenant events
            Events\CreatingTenant::class => [],
            Events\TenantCreated::class => [
                // Omgeving op een andere server (beheerportaal): alleen registratie hier, de database staat daar
                function (Events\TenantCreated $event) {
                    if (! app(TenantHosting::class)->managesDatabase($event->tenant)) {
                        return;
                    }
                    JobPipeline::make([
                        Jobs\CreateDatabase::class,
                        Jobs\MigrateDatabase::class,
                    ])->send(fn (Events\TenantCreated $e) => $e->tenant)->shouldBeQueued(false)->toListener()($event);
                },
            ],
            Events\SavingTenant::class => [],
            Events\TenantSaved::class => [],
            Events\UpdatingTenant::class => [],
            Events\TenantUpdated::class => [],
            Events\DeletingTenant::class => [],
            Events\TenantDeleted::class => [
                function (Events\TenantDeleted $event) {
                    if (! app(TenantHosting::class)->managesDatabase($event->tenant)) {
                        return;
                    }
                    JobPipeline::make([
                        Jobs\DeleteDatabase::class,
                    ])->send(fn (Events\TenantDeleted $e) => $e->tenant)->shouldBeQueued(false)->toListener()($event);
                },
            ],

            // Domain events
            Events\CreatingDomain::class => [],
            Events\DomainCreated::class => [],
            Events\SavingDomain::class => [],
            Events\DomainSaved::class => [],
            Events\UpdatingDomain::class => [],
            Events\DomainUpdated::class => [],
            Events\DeletingDomain::class => [],
            Events\DomainDeleted::class => [],

            // Database events
            Events\DatabaseCreated::class => [],
            Events\DatabaseMigrated::class => [],
            Events\DatabaseSeeded::class => [],
            Events\DatabaseRolledBack::class => [],
            Events\DatabaseDeleted::class => [],

            // Tenancy events
            Events\InitializingTenancy::class => [],
            Events\TenancyInitialized::class => [
                Listeners\BootstrapTenancy::class,
                ConfigureMailRouting::class,
            ],

            Events\EndingTenancy::class => [],
            Events\TenancyEnded::class => [
                Listeners\RevertToCentralContext::class,
                ConfigureMailRouting::class,
            ],

            Events\BootstrappingTenancy::class => [],
            Events\TenancyBootstrapped::class => [],
            Events\RevertingToCentralContext::class => [],
            Events\RevertedToCentralContext::class => [],

            // Resource syncing
            Events\SyncedResourceSaved::class => [
                Listeners\UpdateSyncedResource::class,
            ],

            // Fired only when a synced resource is changed in a different DB than the origin DB (to avoid infinite loops)
            Events\SyncedResourceChangedInForeignDatabase::class => [],
        ];
    }

    public function register()
    {
        //
    }

    public function boot()
    {
        // Omgeving herkennen zonder bij elk verzoek de centrale database te openen (verbinden kost ±16 ms).
        // De cache wordt gewist zodra een omgeving wijzigt of verdwijnt (Tenant::booted).
        // (Niet in de tests: daar heeft elke cachebeheerder een eigen geheugen; zie TenantResolverCacheTest.)
        DomainTenantResolver::$shouldCache = ! $this->app->runningUnitTests();
        DomainTenantResolver::$cacheTTL = 600;

        $this->bootEvents();
        $this->bootLocale();
        $this->mapRoutes();

        $this->makeTenancyMiddlewareHighestPriority();
    }

    /**
     * Taal binnen een omgeving: de hoofdtaal (ook voor taken in de console en de wachtrij); bij het verlaten van de
     * omgeving terug naar de taal van daarvoor (bv. die van de beheerder in het beheerportaal na $tenant->run()).
     * Bij een verzoek zet ApplyLocale (middleware ná het herkennen van de omgeving) daarna de taal van de gebruiker.
     * Ná bootEvents(), zodat de database van de omgeving al gekoppeld is.
     */
    protected function bootLocale(): void
    {
        $previous = [];
        Event::listen(Events\TenancyInitialized::class, function () use (&$previous) {
            $previous[] = app()->getLocale();
            try {
                app()->setLocale(Locales::default());
            } catch (\Throwable) {
                // Database van de omgeving bestaat (nog) niet, bv. tijdens het aanmaken
                app()->setLocale(Locales::installDefault());
            }
        });
        Event::listen(Events\TenancyEnded::class, function () use (&$previous) {
            app()->setLocale(array_pop($previous) ?? Locales::installDefault());
        });
    }

    protected function bootEvents()
    {
        foreach ($this->events() as $event => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof JobPipeline) {
                    $listener = $listener->toListener();
                }

                Event::listen($event, $listener);
            }
        }
    }

    protected function mapRoutes()
    {
        $this->app->booted(function () {
            if (file_exists(base_path('routes/tenant.php'))) {
                Route::namespace(static::$controllerNamespace)
                    ->group(base_path('routes/tenant.php'));
            }
        });
    }

    protected function makeTenancyMiddlewareHighestPriority()
    {
        $tenancyMiddleware = [
            // Even higher priority than the initialization middleware
            Middleware\PreventAccessFromCentralDomains::class,

            Middleware\InitializeTenancyByDomain::class,
            Middleware\InitializeTenancyBySubdomain::class,
            InitializeTenancy::class,
            Middleware\InitializeTenancyByDomainOrSubdomain::class,
            Middleware\InitializeTenancyByPath::class,
            Middleware\InitializeTenancyByRequestData::class,
        ];

        foreach (array_reverse($tenancyMiddleware) as $middleware) {
            $this->app[Kernel::class]->prependToMiddlewarePriority($middleware);
        }
    }
}
