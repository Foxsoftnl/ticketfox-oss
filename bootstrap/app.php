<?php

use App\Http\Controllers\PortalController;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LogoutDisabledOperator;
use App\Http\Middleware\ResolveNeutralAddress;
use App\Mail\UnconfiguredTransport;
use App\Support\ErrorCode;
use App\Support\MaintenancePage;
use App\Support\UnknownTenant;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Mailer\Exception\TransportException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'tf_view']);

        // Niet ingelogd → inlogscherm, al ingelogd → dashboard (TicketFox Cloud: beheerportaal apart, zie cloud/)
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));

        // Gearchiveerde of geblokkeerde behandelaar: sessie stoppen vóórdat de inlogcontrole draait
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: LogoutDisabledOperator::class);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            // Geen AddLinkHeadersForPreloadedAssets: die Link-kopregel wordt ~3 KB en dan weigert Nginx (Proxy Manager)
            // het antwoord met 502 (standaard max. 4 KB aan kopregels). De browser laadt de bestanden gewoon via de pagina.
            ResolveNeutralAddress::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Onbekend adres (bv. tikfout of opgeheven omgeving): gewoon "niet gevonden", geen serverfout
        // (TicketFox Cloud stuurt door naar de website, zie UnknownTenant)
        $exceptions->dontReport(TenantCouldNotBeIdentifiedOnDomainException::class);
        $exceptions->render(fn (TenantCouldNotBeIdentifiedOnDomainException $e, Request $request) => UnknownTenant::respond($request));
        // Ook als het pad zelf niet bestaat (dan komt de omgeving niet eens aan bod)
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => UnknownTenant::matches($request) ? UnknownTenant::respond($request) : null);

        // Geen mailserver ingesteld: terug naar het scherm met een duidelijke melding (geen foutpagina)
        $exceptions->dontReport(TransportException::class);
        $exceptions->render(function (TransportException $e, Request $request) {
            $message = $e->getMessage() === UnconfiguredTransport::MESSAGE ? $e->getMessage() : 'E-mail niet verstuurd: '.$e->getMessage();

            return $request->expectsJson() ? response()->json(['message' => $message], 422) : back()->with('error', $message);
        });

        // Foutcode in elke logregel van een fout, zodat een gemelde fout direct terug te vinden is
        $exceptions->context(fn (Throwable $e) => ['error_code' => ErrorCode::for($e)]);

        // Fouten als nette pagina binnen het tabblad (Inertia), zodat je werkruimte blijft staan
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            // Update bezig (artisan down): eigen onderhoudspagina met de verwachte eindtijd, op het eigen adres
            if ($status === 503 && app()->isDownForMaintenance()) {
                return MaintenancePage::response($request);
            }
            // Lokaal (debug): serverfouten bij navigeren in de werkplek ook in het tabblad, met de technische details erbij
            // Navigeren in de werkplek (Inertia): élke fout als pagina in het eigen tabblad, nooit schermvullend
            $inTab = $status >= 400 && $request->header('X-Inertia') && ! $request->is('portaal', 'portaal/*');
            $debugTab = $inTab && config('app.debug') && ! in_array($status, [403, 404, 419, 422, 429, 503], true);
            $show = in_array($status, [403, 404, 419, 422, 429, 503], true) || ($status === 500 && ! config('app.debug')) || $inTab;
            // Zonder sessie (bv. geen route gevonden, vóór de web-middleware) kan de nette pagina niet: standaard antwoord
            if (! $show || $request->expectsJson() && ! $request->header('X-Inertia') || ! tenant() || ! $request->hasSession() || ! $request->user()) {
                return $response;
            }
            if ($status === 419) {
                return back()->with('error', 'Je sessie was verlopen. Probeer het opnieuw.');
            }

            // Selfserviceportal: foutpagina in de portalopmaak (nooit de werkplek tonen aan een aanmelder)
            if ($request->is('portaal', 'portaal/*')) {
                try {
                    $portal = app(PortalController::class)->shared($request);
                } catch (Throwable) {
                    $portal = [];
                }

                return Inertia::render('portaal/fout', [
                    ...app(HandleInertiaRequests::class)->share($request),
                    ...$portal,
                    'status' => $status,
                    'message' => $status >= 500 ? null : ErrorCode::userMessage($e),
                    // Aanmelders: alleen de foutcode, geen techniek
                    'code' => ErrorCode::for($e),
                    'at' => now()->format('d-m-Y H:i:s'),
                ])->toResponse($request)->setStatusCode($status);
            }

            // Gedeelde props (gebruiker, omgeving, …) meegeven: de fout kan vóór de Inertia-middleware vallen
            return Inertia::render('error', [
                ...app(HandleInertiaRequests::class)->share($request),
                'status' => $status,
                'message' => $status >= 500 ? null : ErrorCode::userMessage($e),
                'path' => '/'.ltrim($request->path(), '/'),
                // Wat er precies misging (behandelaars), met foutcode en tijd om te melden
                'code' => ErrorCode::for($e),
                'category' => ($c = ErrorCode::category($e)) ? ['key' => $c, 'label' => ErrorCode::CATEGORIES[$c] ?? null] : null,
                'detail' => $status >= 500 ? ErrorCode::detail($e) : null,
                // Plek in de code (eerste regel van TicketFox zelf, geen bibliotheek): handig bij het oplossen van een bug
                'location' => $status >= 500 ? ErrorCode::location($e) : null,
                'report' => ['url' => config('ticketfox.report_url'), 'name' => config('ticketfox.report_name'), 'version' => config('ticketfox.version'),
                    'where' => config('ticketfox.report_where'), 'field' => config('ticketfox.report_field'), 'extra' => (object) config('ticketfox.report_extra', []), 'environment' => tenant('id')],
                'at' => now()->format('d-m-Y H:i:s'),
                // Alleen lokaal: waar het misging (eigen code eerst) en de volledige foutpagina in een nieuw venster
                'debug' => $debugTab ? [
                    'exception' => get_class($e),
                    'message' => $e->getMessage(),
                    'location' => str_replace(base_path().'/', '', $e->getFile()).':'.$e->getLine(),
                    'frames' => collect($e->getTrace())->filter(fn ($f) => isset($f['file']) && ! str_contains($f['file'], '/vendor/'))
                        ->take(12)->map(fn ($f) => str_replace(base_path().'/', '', $f['file']).':'.($f['line'] ?? '?').'  '.(isset($f['class']) ? class_basename($f['class']).'->' : '').($f['function'] ?? ''))
                        ->values()->all(),
                    'url' => $request->fullUrl(),
                ] : null,
            ])->toResponse($request)->setStatusCode($status);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
