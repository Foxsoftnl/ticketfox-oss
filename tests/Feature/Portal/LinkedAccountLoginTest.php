<?php

namespace Tests\Feature\Portal;

use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\User;
use App\Support\LoginThrottle;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class LinkedAccountLoginTest extends TestCase
{
    use InteractsWithTenant;

    private Person $person;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::put('auth.settings', ['max_attempts' => 3, 'lockout_minutes' => 3]);
        Setting::put('portal.settings', ['access' => 'all']);
        $this->person = Person::create(['first_name' => 'Kees', 'last_name' => 'Behandelaar', 'number' => 'B000777', 'email' => 'kees@example.com', 'ssp_access' => true]);
        // Oud, los portaalwachtwoord telt niet meer zodra er een behandelaar aan hangt
        $this->person->forceFill(['ssp_password' => Hash::make('Oud-Portaal-2026!')])->save();
        $this->operator = User::factory()->create(['email' => 'kees@example.com', 'person_id' => $this->person->id, 'password' => Hash::make('Behandelaar-2026!x'), 'can_login' => true]);
    }

    protected function tearDown(): void
    {
        LoginThrottle::reset($this->operator, $this->person);
        parent::tearDown();
    }

    public function test_portal_uses_the_operator_credentials()
    {
        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'b000777', 'password' => 'Oud-Portaal-2026!'])->assertSessionHasErrors('login');
        $this->assertGuest('portal');
        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'B000777', 'password' => 'Behandelaar-2026!x'])->assertRedirect('/portaal');
        $this->assertAuthenticatedAs($this->person, 'portal');
        auth('portal')->logout();
        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'KEES@example.com', 'password' => 'Behandelaar-2026!x'])->assertRedirect('/portaal');

        // Wachtwoord wijzigen in het portaal = behandelaarswachtwoord wijzigen
        $this->put('/portaal/profiel/wachtwoord', ['current' => 'Behandelaar-2026!x', 'password' => 'Nieuw-Gedeeld-2026!', 'password_confirmation' => 'Nieuw-Gedeeld-2026!'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Nieuw-Gedeeld-2026!', $this->operator->fresh()->password));
        auth('portal')->logout();
        $this->post('/login', ['email' => 'kees@example.com', 'password' => 'Nieuw-Gedeeld-2026!']);
        $this->assertAuthenticatedAs($this->operator->fresh(), 'web');
    }

    public function test_failed_attempts_block_both_logins_until_reset()
    {
        foreach (range(1, 3) as $i) {
            $this->post('/login', ['email' => 'kees@example.com', 'password' => 'fout'])->assertSessionHasErrors('email');
        }
        // Geblokkeerd: ook met het goede wachtwoord niet, en ook niet in het portaal met dezelfde inlognaam
        $this->post('/login', ['email' => 'kees@example.com', 'password' => 'Behandelaar-2026!x'])
            ->assertSessionHasErrors(['email' => LoginThrottle::message(LoginThrottle::blockedFor('kees@example.com'))]);
        $this->assertGuest('web');
        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'kees@example.com', 'password' => 'Behandelaar-2026!x'])->assertSessionHasErrors('login');
        $this->assertGuest('portal');

        // Beheerder ziet de blokkade op de kaart en reset via Meer
        $admin = User::factory()->create();
        $admin->permissionGroups()->attach(PermissionGroup::create(['name' => 'Beheer', 'permissions' => ['relations.persons' => ['read', 'write'], 'admin.operators' => ['read', 'write']]]));
        $this->actingAs($admin)->get("/personen/{$this->person->id}")->assertInertia(fn ($p) => $p
            ->where('record.actions', fn ($a) => collect($a)->contains(fn ($x) => str_starts_with($x['label'], 'Inlogpogingen resetten (geblokkeerd'))));
        $this->post("/behandelaars/{$this->operator->id}/inlogpogingen-resetten")->assertRedirect()->assertSessionHas('success');
        auth()->logout();

        $this->post('/login', ['email' => 'kees@example.com', 'password' => 'Behandelaar-2026!x']);
        $this->assertAuthenticatedAs($this->operator, 'web');
    }

    public function test_reset_requires_rights()
    {
        $nobody = User::factory()->create();
        $this->actingAs($nobody)->post("/personen/{$this->person->id}/inlogpogingen-resetten")->assertForbidden();
        $this->actingAs($nobody)->post("/behandelaars/{$this->operator->id}/inlogpogingen-resetten")->assertForbidden();
        $this->assertFalse(RateLimiter::tooManyAttempts(LoginThrottle::key('x'), 3));
    }
}
