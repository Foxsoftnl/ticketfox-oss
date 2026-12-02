<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * De adresbalk toont altijd /werkplek. Bij "terug" (redirect()->back()) sturen we daarom naar
 * de échte pagina die de frontend meestuurt in X-TF-Page, i.p.v. naar /werkplek (= startpagina).
 */
class ResolveNeutralAddress
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $page = (string) $request->header('X-TF-Page', '');
        if ($response instanceof RedirectResponse && $page !== '' && preg_match('#^/(?!/)[^\s]*$#', $page)) {
            $target = parse_url($response->getTargetUrl(), PHP_URL_PATH);
            if ($target === '/werkplek') {
                $response->setTargetUrl($request->getSchemeAndHttpHost().$page);
            }
        }

        return $response;
    }
}
