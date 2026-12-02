<?php

namespace App\Services\Auth;

use App\Support\SettingsSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Single sign-on via OpenID Connect (authorization code + PKCE), bijv. Microsoft Entra ID of Authentik.
 * Het id_token komt rechtstreeks van het token-endpoint (TLS, met clientgeheim); we controleren issuer, audience, nonce en geldigheid.
 */
class SsoService
{
    public const AUDIENCES = ['behandelaar' => 'sso_operators', 'portaal' => 'sso_portal'];

    public function settings(): array
    {
        return SettingsSchema::values('inloggen');
    }

    public function enabled(): bool
    {
        $s = $this->settings();

        return (bool) $s['sso_enabled'] && filled($s['sso_issuer']) && filled($s['sso_client_id']) && filled($s['sso_client_secret']);
    }

    /** off / optional / only voor deze doelgroep (behandelaar of portaal). */
    public function mode(string $audience): string
    {
        return $this->enabled() ? ($this->settings()[self::AUDIENCES[$audience]] ?? 'off') : 'off';
    }

    public function label(): string
    {
        return trim((string) ($this->settings()['sso_label'] ?? '')) ?: 'SSO';
    }

    public function callbackUrl(): string
    {
        return tenant() ? tenant()->url('/sso/callback') : url('/sso/callback');
    }

    protected function discovery(): array
    {
        $issuer = rtrim((string) $this->settings()['sso_issuer'], '/');

        return Cache::remember('oidc:'.sha1($issuer), 3600, function () use ($issuer) {
            $r = Http::timeout(10)->acceptJson()->get($issuer.'/.well-known/openid-configuration');
            if (! $r->successful() || ! $r->json('authorization_endpoint') || ! $r->json('token_endpoint')) {
                throw new RuntimeException(__('The identity provider cannot be reached or the issuer URL is incorrect.'));
            }

            return $r->json();
        });
    }

    /** URL naar de identity provider; state/nonce/PKCE in de sessie. */
    public function redirectUrl(Request $request, string $audience): string
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $verifier = Str::random(64);
        $request->session()->put('sso', ['state' => $state, 'nonce' => $nonce, 'verifier' => $verifier, 'audience' => $audience, 'at' => time()]);
        $d = $this->discovery();

        return $d['authorization_endpoint'].(str_contains($d['authorization_endpoint'], '?') ? '&' : '?').http_build_query([
            'response_type' => 'code', 'client_id' => $this->settings()['sso_client_id'], 'redirect_uri' => $this->callbackUrl(),
            'scope' => 'openid email profile', 'state' => $state, 'nonce' => $nonce,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256',
        ]);
    }

    /**
     * Terugkomst van de identity provider → doelgroep en e-mailadres.
     *
     * @return array{audience: string, email: string, name: ?string}
     */
    public function handleCallback(Request $request): array
    {
        $sso = $request->session()->pull('sso');
        if (! $sso || ! hash_equals((string) $sso['state'], (string) $request->query('state')) || time() - $sso['at'] > 900) {
            throw new RuntimeException(__('The sign-in attempt has expired. Please try again.'));
        }
        if ($request->filled('error')) {
            throw new RuntimeException(__('Sign-in refused by the identity provider: :error', ['error' => Str::limit((string) ($request->query('error_description') ?: $request->query('error')), 200)]));
        }
        $s = $this->settings();
        $d = $this->discovery();
        $r = Http::asForm()->timeout(15)->acceptJson()->post($d['token_endpoint'], [
            'grant_type' => 'authorization_code', 'code' => (string) $request->query('code'), 'redirect_uri' => $this->callbackUrl(),
            'client_id' => $s['sso_client_id'], 'client_secret' => $this->secret(), 'code_verifier' => $sso['verifier'],
        ]);
        if (! $r->successful() || ! $r->json('id_token')) {
            throw new RuntimeException(__('Signing in to the identity provider failed: :error', ['error' => $r->json('error_description') ?? $r->json('error') ?? $r->status()]));
        }
        $claims = $this->claims((string) $r->json('id_token'));
        $aud = (array) ($claims['aud'] ?? []);
        $issuer = (string) ($d['issuer'] ?? '');
        // Entra (multi-tenant discovery) gebruikt {tenantid} als plaatshouder in de issuer
        $issuerOk = $issuer === ($claims['iss'] ?? null) || (str_contains($issuer, '{tenantid}') && isset($claims['tid'])
            && str_replace('{tenantid}', (string) $claims['tid'], $issuer) === ($claims['iss'] ?? null));
        if (! $issuerOk || ! in_array($s['sso_client_id'], $aud, true) || ! hash_equals($sso['nonce'], (string) ($claims['nonce'] ?? ''))
            || (int) ($claims['exp'] ?? 0) < time() - 60) {
            throw new RuntimeException(__('The response from the identity provider is invalid.'));
        }
        $email = $claims['email'] ?? $claims['preferred_username'] ?? $claims['upn'] ?? null;
        if (! $email && ($d['userinfo_endpoint'] ?? null) && $r->json('access_token')) {
            $email = Http::withToken((string) $r->json('access_token'))->timeout(10)->acceptJson()->get($d['userinfo_endpoint'])->json('email');
        }
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(__('The identity provider did not provide an email address.'));
        }

        return ['audience' => $sso['audience'], 'email' => mb_strtolower(trim($email)), 'name' => $claims['name'] ?? null];
    }

    protected function secret(): string
    {
        $v = (string) $this->settings()['sso_client_secret'];
        try {
            return Crypt::decryptString($v);
        } catch (\Throwable) {
            return $v;
        }
    }

    /** Payload van een JWT (handtekening niet nodig: rechtstreeks van het token-endpoint over TLS). */
    protected function claims(string $jwt): array
    {
        $parts = explode('.', $jwt);
        $json = count($parts) === 3 ? base64_decode(strtr($parts[1], '-_', '+/'), true) : false;
        $claims = $json ? json_decode($json, true) : null;
        if (! is_array($claims)) {
            throw new RuntimeException(__('The response from the identity provider is invalid.'));
        }

        return $claims;
    }
}
