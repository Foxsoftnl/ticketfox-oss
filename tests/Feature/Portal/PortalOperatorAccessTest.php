<?php

namespace Tests\Feature\Portal;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\PortalTile;
use App\Models\Setting;
use App\Models\User;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Selfserviceportal met het behandelaarsaccount; nooit meekijken als een andere persoon. */
class PortalOperatorAccessTest extends TestCase
{
    use InteractsWithTenant;

    private Person $eva;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        Setting::put('portal.settings', ['access' => 'all']);
        $this->eva = Person::create(['first_name' => 'Eva', 'last_name' => 'Jansen', 'email' => 'eva@acme.test', 'ssp_access' => true]);
        PortalTile::ensureDefaults();
    }

    public function test_operator_with_person_card_goes_straight_into_the_portal_with_a_banner()
    {
        $me = Person::create(['first_name' => 'Sam', 'last_name' => 'Vos', 'email' => 'sam@acme.test', 'ssp_access' => true]);
        $user = User::factory()->create(['person_id' => $me->id, 'can_login' => true]);

        $props = $this->actingAs($user, 'web')->get('/portaal')->assertOk()->viewData('page')['props'];
        $this->assertSame(['kind' => 'operator'], $props['portal']['via']);
        $this->assertSame('Sam', $props['portal']['person']['first_name']);
        $this->assertNull($me->fresh()->ssp_last_login_at, 'Geen echte portaal-login');

        // Uitloggen uit het portaal: terug naar de werkplek, nog steeds behandelaar
        $this->post('/portaal/uitloggen')->assertRedirect('/werkplek');
        $this->assertAuthenticatedAs($user, 'web');

        // Behandelaar zonder persoonskaart: gewoon het inlogscherm
        $other = User::factory()->create(['can_login' => true]);
        auth('portal')->logout();
        $this->actingAs($other, 'web')->get('/portaal')->assertRedirect('/portaal/inloggen');
    }

    public function test_no_support_login_and_no_viewing_the_portal_as_someone_else()
    {
        // Geen supportlink en geen keuzescherm "bekijken als"
        $this->get('/support/inloggen/'.str_repeat('a', 64))->assertNotFound();
        $user = User::factory()->create(['can_login' => true]);
        $this->actingAs($user, 'web')->get('/portaal/support')->assertNotFound();

        // ?als=<persoon> doet niets: zonder eigen persoonskaart gewoon het inlogscherm
        $this->get('/portaal?als='.$this->eva->id)->assertRedirect('/portaal/inloggen');
        $this->assertGuest('portal');
    }

    public function test_session_of_an_archived_or_blocked_operator_ends()
    {
        $user = User::factory()->create(['can_login' => true]);
        $this->actingAs($user, 'web')->get('/dashboard')->assertOk();

        $user->forceFill(['can_login' => false])->saveQuietly();
        $this->get('/dashboard')->assertRedirect();
        $this->assertGuest('web');

        $other = User::factory()->create(['can_login' => true]);
        $this->actingAs($other, 'web');
        $other->forceFill(['archived_at' => now()])->saveQuietly();
        $this->get('/dashboard')->assertRedirect();
        $this->assertGuest('web');
    }
}
