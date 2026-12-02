<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use App\Support\SettingsSchema;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Taal van dit verzoek (zie Locales): na het herkennen van de omgeving, ook op de inlogschermen. */
class ApplyLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(Locales::forRequest($request));
        // Het instellingenschema kan al in een andere taal zijn opgebouwd (labels): opnieuw opbouwen
        SettingsSchema::flush();

        return $next($request);
    }
}
