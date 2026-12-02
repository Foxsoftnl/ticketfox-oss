<?php

namespace Tests\Feature\Auth;

use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class SsoLoginTest extends TestCase
{
    use InteractsWithTenant;

    private const ISSUER = 'https://idp.example.test/app';

    private ?string $nonce = null;

    private function configure(array $extra = []): void
    {
        Setting::put('auth.settings', array_replace([
            'sso_enabled' => true, 'sso_label' => 'Authentik', 'sso_issuer' => self::ISSUER, 'sso_client_id' => 'tf-client',
            'sso_client_secret' => Crypt::encryptString('geheim'), 'sso_operators' => 'optional', 'sso_portal' => 'optional', 'sso_break_glass' => true,
        ], $extra));
    }

    /** Identity provider nabootsen: discovery + token-endpoint met een id_token voor dit e-mailadres. */
    private function fakeIdp(string $email, ?callable $claims = null): void
    {
        Http::fake([
            self::ISSUER.'/.well-known/openid-configuration' => Http::response([
                'issuer' => self::ISSUER, 'authorization_endpoint' => 'https://idp.example.test/authorize', 'token_endpoint' => 'https://idp.example.test/token',
            ]),
            'https://idp.example.test/token' => function ($request) use ($email, $claims) {
                $payload = ['iss' => self::ISSUER, 'aud' => 'tf-client', 'nonce' => $this->nonce, 'exp' => time() + 300, 'email' => $email];
                $payload = $claims ? $claims($payload) : $payload;
                $b64 = fn ($x) => rtrim(strtr(base64_encode(json_encode($x)), '+/', '-_'), '=');

                return Http::response(['id_token' => $b64(['alg' => 'RS256']).'.'.$b64($payload).'.sig', 'access_token' => 'x']);
            },
        ]);
    }

    private function roundTrip(string $audience): TestResponse
    {
        $start = $this->get("/sso/{$audience}/start");
        $start->assertRedirect();
        parse_str((string) parse_url($start->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->nonce = $q['nonce'];

        return $this->get('/sso/callback?code=abc&state='.$q['state']);
    }

    public function test_operator_logs_in_via_sso_matched_on_email()
    {
        $this->configure();
        $user = User::factory()->create(['email' => 'eva@foxsoft.test', 'can_login' => true]);
        $this->fakeIdp('Eva@Foxsoft.test');
        $this->roundTrip('behandelaar')->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn ($r) => $r->url() === 'https://idp.example.test/token' && $r['client_secret'] === 'geheim' && filled($r['code_verifier']));
    }

    public function test_unknown_or_tampered_logins_are_refused()
    {
        $this->configure();
        User::factory()->create(['email' => 'eva@foxsoft.test', 'can_login' => true]);

        $this->fakeIdp('onbekend@foxsoft.test');
        $this->roundTrip('behandelaar')->assertRedirect('/login?als=behandelaar')->assertSessionHas('sso_error');
        $this->assertGuest();

        $this->fakeIdp('eva@foxsoft.test', fn ($p) => ['nonce' => 'verkeerd'] + $p);
        $this->roundTrip('behandelaar')->assertSessionHas('sso_error');
        $this->assertGuest();

        $this->fakeIdp('eva@foxsoft.test', fn ($p) => ['aud' => 'andere-app'] + $p);
        $this->roundTrip('behandelaar')->assertSessionHas('sso_error');
        $this->assertGuest();

        // Verkeerde state
        $this->get('/sso/behandelaar/start');
        $this->get('/sso/callback?code=abc&state=niet-goed')->assertSessionHas('sso_error');
        $this->assertGuest();
    }

    public function test_portal_user_logs_in_via_sso()
    {
        $this->configure();
        Setting::put('portal.settings', ['access' => 'all']);
        $p = Person::create(['first_name' => 'Sanne', 'last_name' => 'Jansen', 'email' => 'sanne@klant.test']);
        $this->fakeIdp('sanne@klant.test');
        $this->roundTrip('portaal')->assertRedirect('/portaal');
        $this->assertAuthenticatedAs($p, 'portal');
    }

    public function test_sso_only_blocks_password_and_magic_link_except_break_glass()
    {
        $this->configure(['sso_operators' => 'only', 'sso_portal' => 'only']);
        $user = User::factory()->create(['email' => 'piet@foxsoft.test', 'can_login' => true, 'password' => 'Wachtwoord-123!']);
        $this->post('/login', ['email' => 'piet@foxsoft.test', 'password' => 'Wachtwoord-123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/portaal/inloggen', ['email' => 'x@klant.test'])->assertForbidden();
        $this->get('/forgot-password')->assertRedirect('/login?als=behandelaar');

        // Noodtoegang: applicatiebeheerder mag met wachtwoord
        $admin = User::factory()->create(['email' => 'admin@foxsoft.test', 'can_login' => true, 'password' => 'Wachtwoord-123!']);
        $admin->permissionGroups()->attach(PermissionGroup::create(['name' => 'Beheer', 'permissions' => ['admin.login' => ['read', 'write']]]));
        $this->post('/login', ['email' => 'admin@foxsoft.test', 'password' => 'Wachtwoord-123!'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_page_shows_choice_and_branding_uploads()
    {
        Storage::fake('local');
        $this->configure(['sso_operators' => 'off']);
        $this->get('/login')->assertInertia(fn (Assert $p) => $p->component('auth/login')->where('mode', null)
            ->where('login.sso.behandelaar', 'off')->where('login.sso.portaal', 'optional')->where('login.photo_url', '/images/login-default.svg'));
        $this->get('/portaal/inloggen')->assertInertia(fn (Assert $p) => $p->component('auth/login')->where('mode', 'portaal'));

        $admin = User::factory()->create();
        $admin->permissionGroups()->attach(PermissionGroup::create(['name' => 'Beheer', 'permissions' => ['admin.branding' => ['read', 'write']]]));
        $this->actingAs($admin)->post('/instellingen/huisstijl/foto', ['file' => UploadedFile::fake()->image('kantoor.jpg', 1600, 1200)])->assertSessionHasNoErrors();
        $this->post('/instellingen/huisstijl/logo', ['file' => UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('file');
        // Varianten voor de donkere modus (logo en foto, ook voor het portaal)
        $this->post('/instellingen/huisstijl/logo-donker', ['file' => UploadedFile::fake()->image('logo-wit.png', 400, 100)])->assertSessionHasNoErrors();
        $this->post('/instellingen/huisstijl/portaal-foto-donker', ['file' => UploadedFile::fake()->image('nacht.jpg', 1600, 1200)])->assertSessionHasNoErrors();
        auth()->logout();
        $login = $this->get('/portaal/inloggen')->viewData('page')['props']['login'];
        $this->assertStringStartsWith('/huisstijl/logo-donker?v=', $login['logo_dark_url']);
        $this->assertStringStartsWith('/huisstijl/portaal-foto-donker?v=', $login['portal_photo_dark_url']);
        $this->assertNull($login['portal_logo_dark_url']);
        $this->get($login['logo_dark_url'])->assertOk();

        $url = $this->get('/login')->viewData('page')['props']['login']['photo_url'];
        $this->assertStringStartsWith('/huisstijl/foto?v=', $url);
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/huisstijl/logo')->assertNotFound();
    }

    public function test_client_secret_is_encrypted_and_never_sent_to_the_screen()
    {
        $admin = User::factory()->create();
        $admin->permissionGroups()->attach(PermissionGroup::create(['name' => 'Beheer', 'permissions' => ['admin.login' => ['read', 'write']]]));
        $this->actingAs($admin);
        $base = ['sso_enabled' => true, 'sso_label' => 'Microsoft', 'sso_issuer' => self::ISSUER, 'sso_client_id' => 'abc', 'sso_operators' => 'optional', 'sso_portal' => 'off',
            'sso_break_glass' => true, 'require_2fa' => false, 'session_minutes' => 480, 'max_attempts' => 5, 'lockout_minutes' => 3, 'password_min' => 12, 'password_mixed' => true,
            'password_numbers' => true, 'password_symbols' => false, 'password_uncompromised' => true];
        $this->put('/instellingen/inloggen', $base + ['sso_client_secret' => 'super-geheim'])->assertSessionHasNoErrors();
        $stored = Setting::get('auth.settings')['sso_client_secret'];
        $this->assertNotSame('super-geheim', $stored);
        $this->assertSame('super-geheim', Crypt::decryptString($stored));

        // Leeg laten = behouden
        $this->put('/instellingen/inloggen', $base + ['sso_client_secret' => ''])->assertSessionHasNoErrors();
        $this->assertSame('super-geheim', Crypt::decryptString(Setting::get('auth.settings')['sso_client_secret']));
        $this->get('/instellingen/inloggen')->assertInertia(fn (Assert $p) => $p->where('data.values.sso_client_secret', ''));
    }
}
