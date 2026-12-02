<?php

namespace Tests\Feature\Live;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Wie heeft deze kaart open: presence-kanaal per kaart, alleen voor behandelaars van dezelfde omgeving. */
class CardPresenceTest extends TestCase
{
    use InteractsWithTenant;

    private function authorize(User $user, string $tenant): mixed
    {
        $callback = Broadcast::driver()->getChannels()->get('tf.{tenant}.kaart.{kind}.{id}');
        $this->assertNotNull($callback, 'Kanaal is geregistreerd');

        return $callback($user, $tenant, 'meldingen', '12');
    }

    public function test_operator_joins_with_id_and_name_only_in_own_environment()
    {
        $user = $this->fullRightsUser()->fresh();
        $this->assertSame(['id' => $user->id, 'name' => $user->name], $this->authorize($user, tenant('id')));
        $this->assertFalse($this->authorize($user, 'andere-omgeving'));

        $user->forceFill(['can_login' => false])->save();
        $this->assertFalse($this->authorize($user, tenant('id')));
    }

    public function test_setting_concurrent_editing_off_hides_who_has_a_card_open()
    {
        $user = $this->fullRightsUser()->fresh();
        $this->actingAs($user);
        $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('ui.concurrent_warning', true));

        Setting::put('general', ['concurrent_warning' => false]);
        $this->assertFalse($this->authorize($user, tenant('id')), 'Uit: niemand doet mee aan het kanaal');
        $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('ui.concurrent_warning', false));
    }
}
