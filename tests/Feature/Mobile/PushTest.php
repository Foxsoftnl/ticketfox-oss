<?php

namespace Tests\Feature\Mobile;

use App\Actions\Tenants\SeedPlanningDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Jobs\SendPushNotification;
use App\Models\OperatorGroup;
use App\Models\PlanningRole;
use App\Models\PushSubscription;
use App\Models\RosterDay;
use App\Models\Setting;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Duty;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class PushTest extends TestCase
{
    use InteractsWithTenant;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        app(SeedPlanningDefaults::class)();
        $this->me = $this->fullRightsUser(['name' => 'Monteur']);
        $this->actingAs($this->me);
        Setting::put('mobile.settings', ['device_choice' => false]);
    }

    public function test_on_duty_only_during_a_present_shift()
    {
        $present = PlanningRole::where('presence', 'present')->value('id');
        $absent = PlanningRole::where('presence', 'absent')->value('id');
        RosterDay::create(['user_id' => $this->me->id, 'date' => '2026-11-26', 'segments' => [
            ['start' => '08:00', 'end' => '12:00', 'role_id' => $present],
            ['start' => '13:00', 'end' => '17:00', 'role_id' => $absent],
        ]]);
        $this->assertTrue(Duty::onDuty($this->me, CarbonImmutable::parse('2026-11-26 09:30')));
        $this->assertFalse(Duty::onDuty($this->me, CarbonImmutable::parse('2026-11-26 14:00')), 'Afwezige rol (vrij/ziek) telt niet');
        $this->assertFalse(Duty::onDuty($this->me, CarbonImmutable::parse('2026-11-26 19:00')));
    }

    public function test_subscribe_settings_and_push_only_queued_with_a_subscription()
    {
        $this->getJson('/m/push')->assertOk()->assertJsonPath('shift_only', true)->assertJsonStructure(['publicKey', 'on_duty']);
        $endpoint = 'https://push.example.test/abc';
        $this->postJson('/m/push', ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'BPkey', 'auth' => 'authkey']])->assertOk();
        $this->assertSame(1, PushSubscription::where('user_id', $this->me->id)->count());
        $this->putJson('/m/push/instellingen', ['shift_only' => false])->assertOk();
        $this->assertFalse($this->me->fresh()->preference('push')['shift_only']);

        Queue::fake();
        $other = User::factory()->create();
        app(NotificationService::class)->notify($this->me->id, null, 'assigned', $other, 'Melding opgepakt', 'Test', '/meldingen/1');
        Queue::assertPushed(SendPushNotification::class);

        $this->deleteJson('/m/push', ['endpoint' => $endpoint])->assertOk();
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_push_waits_for_shift_by_default()
    {
        // Geen rooster en vandaag geen standaardwerkdag: geen dienst → geen push
        Setting::put('planning.general', ['default_weekdays' => [], 'default_segments' => []]);
        $this->assertFalse(SendPushNotification::wanted($this->me));
        $this->me->forceFill(['preferences' => ['push' => ['shift_only' => false]]])->save();
        $this->assertTrue(SendPushNotification::wanted($this->me->fresh()));
    }

    public function test_mobile_planbord_shows_shifts_of_chosen_groups()
    {
        $group = OperatorGroup::create(['name' => 'Werkplekbeheer', 'tasks' => ['first_line', 'planning']]);
        $group->operators()->attach($this->me->id);
        $present = PlanningRole::where('presence', 'present')->value('id');
        RosterDay::create(['user_id' => $this->me->id, 'date' => '2026-11-26', 'segments' => [['start' => '08:00', 'end' => '16:30', 'role_id' => $present]]]);

        $page = $this->get('/m/planbord?datum=2026-11-26&groepen='.$group->id)->assertOk()->viewData('page');
        $this->assertSame('mobiel/planbord', $page['component']);
        $me = collect($page['props']['operators'])->firstWhere('id', $this->me->id);
        $this->assertSame('08:00', $me['segments'][0]['start']);
        // Gekozen groepen worden onthouden
        $this->assertSame([$group->id], $this->get('/m/planbord')->viewData('page')['props']['chosen']);
    }
}
