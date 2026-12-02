<?php

namespace Tests\Feature\Portal;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Eenmalig portaalwachtwoord: bij de eerste keer inloggen op de SSP een eigen wachtwoord kiezen (wens 26 11 27 002). */
class PortalOneTimePasswordTest extends TestCase
{
    use InteractsWithTenant;

    private const ONCE = 'Eenmalig-Portaal-2026!x';

    private const OWN = 'Eigen-Portaal-2026!y';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app(SeedTicketDefaults::class)();
    }

    public function test_person_with_one_time_password_must_choose_own_password()
    {
        $p = Person::create(['first_name' => 'Sanne', 'last_name' => 'Jansen', 'email' => 'sanne@example.com', 'ssp_access' => true, 'ssp_login' => 'sanne']);
        $op = User::factory()->create();
        $op->permissionGroups()->attach(PermissionGroup::create(['name' => 'Relaties', 'permissions' => ['relations.persons' => ['read', 'write']]]));
        $this->actingAs($op)->post("/personen/{$p->id}/portaalwachtwoord", ['mode' => 'set', 'password' => self::ONCE, 'once' => true])->assertSessionHasNoErrors();
        $this->assertTrue($p->fresh()->ssp_password_must_change);
        auth()->logout();

        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'sanne', 'password' => self::ONCE]);
        $this->assertAuthenticatedAs($p, 'portal');
        $this->get('/portaal')->assertRedirect('/portaal/wachtwoord-kiezen');
        $this->get('/portaal/wachtwoord-kiezen')->assertOk()
            ->assertInertia(fn (Assert $a) => $a->component('portaal/wachtwoord-kiezen')->where('login', 'sanne')->has('passwordPolicy.min'));

        $this->put('/portaal/wachtwoord-kiezen', ['password' => self::ONCE, 'password_confirmation' => self::ONCE])->assertSessionHasErrors('password');
        $this->put('/portaal/wachtwoord-kiezen', ['password' => self::OWN, 'password_confirmation' => self::OWN])->assertRedirect('/portaal');
        $fresh = $p->fresh();
        $this->assertFalse($fresh->ssp_password_must_change);
        $this->assertTrue(Hash::check(self::OWN, $fresh->ssp_password));
        $this->get('/portaal')->assertOk();
    }

    public function test_without_once_portal_password_just_stays()
    {
        $p = Person::create(['first_name' => 'Storing', 'last_name' => 'Klant', 'email' => 'it@klant.test', 'ssp_access' => true]);
        $op = User::factory()->create();
        $op->permissionGroups()->attach(PermissionGroup::create(['name' => 'Relaties', 'permissions' => ['relations.persons' => ['read', 'write']]]));
        $this->actingAs($op)->post("/personen/{$p->id}/portaalwachtwoord", ['mode' => 'set', 'password' => self::ONCE])->assertSessionHasNoErrors();
        $this->assertFalse($p->fresh()->ssp_password_must_change);
    }
}
