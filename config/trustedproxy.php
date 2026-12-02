<?php

/*
 * Achter Nginx Proxy Manager (en Cloudflare): IP-adres(sen) van de proxy, komma-gescheiden (TRUSTED_PROXIES).
 * Alleen verzoeken die van daar komen mogen X-Forwarded-For opgeven als echt bezoekers-IP (nodig voor de
 * IP-beperking per omgeving en de auditlog). Leeg = niemand vertrouwen (lokaal ontwikkelen).
 * Laravels TrustProxies-middleware leest deze waarde zelf.
 */
return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
