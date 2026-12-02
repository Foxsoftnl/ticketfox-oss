<?php

namespace Tests\Feature\Relations;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Eenmalig wachtwoord: bij de eerste keer inloggen een eigen wachtwoord kiezen (wens 26 11 27 002). */
class OneTimePasswordTest extends TestCase
{
    use InteractsWithTenant;

    private const ONCE = 'Eenmalig-Wachtwoord-2026!x';

    private const OWN = 'Mijn-Eigen-Wachtwoord-2026!y';

    public function test_one_time_password_forces_choosing_a_new_one()
    {
        $this->actingAs($this->fullRightsUser());
        $op = User::factory()->create();
        $this->post("/behandelaars/{$op->id}/wachtwoord", ['mode' => 'set', 'password' => self::ONCE, 'once' => true])->assertSessionHasNoErrors();
        $this->assertTrue($op->fresh()->password_must_change);

        $this->actingAs($op->fresh());
        $this->get('/dashboard')->assertRedirect('/wachtwoord-kiezen');
        $this->get('/wachtwoord-kiezen')->assertOk()
            ->assertInertia(fn ($p) => $p->component('auth/choose-password')->where('email', $op->email)->has('passwordPolicy.min'));

        // Zelfde als het eenmalige wachtwoord of te zwak: niet goed
        $this->put('/wachtwoord-kiezen', ['password' => self::ONCE, 'password_confirmation' => self::ONCE])->assertSessionHasErrors('password');
        $this->put('/wachtwoord-kiezen', ['password' => 'kort', 'password_confirmation' => 'kort'])->assertSessionHasErrors('password');

        $this->put('/wachtwoord-kiezen', ['password' => self::OWN, 'password_confirmation' => self::OWN])->assertRedirect('/dashboard');
        $fresh = $op->fresh();
        $this->assertFalse($fresh->password_must_change);
        $this->assertTrue(Hash::check(self::OWN, $fresh->password));
        $this->get('/wachtwoord-kiezen')->assertRedirect('/dashboard');
    }

    public function test_without_once_the_password_just_stays()
    {
        $this->actingAs($this->fullRightsUser());
        $op = User::factory()->create();
        $this->post("/behandelaars/{$op->id}/wachtwoord", ['mode' => 'set', 'password' => self::ONCE])->assertSessionHasNoErrors();
        $this->assertFalse($op->fresh()->password_must_change);

        $this->actingAs($op->fresh());
        $this->get('/settings/security')->assertOk();
    }
}
