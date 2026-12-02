<?php

namespace App\Support;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adres dat bij geen enkele omgeving hoort. Open source: gewoon "niet gevonden". TicketFox Cloud stuurt door naar de
 * website (zie cloud/).
 */
class UnknownTenant
{
    /** @var (Closure(Request): Response)|null */
    public static ?Closure $respondUsing = null;

    /** @var (Closure(Request): bool)|null  hoort dit adres (zonder geldige route) bij een onbekende omgeving? */
    public static ?Closure $matchesUsing = null;

    public static function respond(Request $request): Response
    {
        return static::$respondUsing ? (static::$respondUsing)($request) : abort(404);
    }

    public static function matches(Request $request): bool
    {
        return static::$matchesUsing ? (bool) (static::$matchesUsing)($request) : false;
    }
}
