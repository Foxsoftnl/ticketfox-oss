<?php

namespace Tests\Feature\Planning;

use App\Models\Appointment;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\Person;
use App\Models\Problem;
use App\Models\User;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Afspraak: tabblad Koppelingen (meldingen, problemen, wijzigingen, activiteiten, personen) en omgekeerd zichtbaar. */
class AppointmentLinksTest extends TestCase
{
    use InteractsWithTenant;

    public function test_appointment_links_and_reverse_lists()
    {
        $this->actingAs($this->fullRightsUser());
        $op = User::factory()->create();
        $app = Appointment::create(['user_id' => $op->id, 'title' => 'Server plaatsen', 'starts_at' => now(), 'ends_at' => now()->addHour()]);
        $problem = Problem::create(['subject' => 'Back-up mislukt']);
        $change = Change::create(['kind' => 'extended', 'subject' => 'Back-upserver', 'phase' => 'progress']);
        $act = ChangeActivity::create(['change_id' => $change->id, 'subject' => 'pve05 plaatsen', 'kind' => 'normal', 'phase' => 'progress']);
        $person = Person::create(['first_name' => 'Jan', 'last_name' => 'Jansen']);

        $tabs = collect($this->get("/afspraken/{$app->id}")->assertOk()->viewData('page')['props']['tabs'] ?? []);
        $this->assertTrue($tabs->where('group', 'Koppelingen')->pluck('key')->contains('activiteiten'));

        foreach (['problemen' => $problem, 'wijzigingen' => $change, 'activiteiten' => $act, 'personen' => $person] as $tab => $m) {
            $this->post("/afspraken/{$app->id}/koppelen/{$tab}", ['target_id' => $m->id])->assertSessionHasNoErrors();
        }
        $this->get("/problemen/{$problem->id}")->assertInertia(fn ($p) => $p->where('problem.appointments.0.id', $app->id));
        $this->get("/wijzigingen/{$change->id}")->assertInertia(fn ($p) => $p->where('change.appointments.0.id', $app->id));
        $this->get("/activiteiten/{$act->id}")->assertInertia(fn ($p) => $p->where('activity.appointments.0.id', $app->id));
    }
}
