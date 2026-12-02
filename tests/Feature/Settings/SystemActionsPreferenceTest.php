<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Persoonlijke voorkeur "Systeemacties tonen" (standaard aan). */
class SystemActionsPreferenceTest extends TestCase
{
    use InteractsWithTenant;

    public function test_system_actions_preference_defaults_on_and_can_be_turned_off()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/settings/appearance')->assertOk()
            ->assertInertia(fn ($p) => $p->where('preferences.system_actions', true));

        $this->patch('/settings/preferences', ['system_actions' => false])->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->preference('system_actions'));
        $this->get('/settings/appearance')->assertInertia(fn ($p) => $p->where('preferences.system_actions', false));
    }
}
