<?php

namespace Tests\Feature\Problems;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class ProblemsTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        // De migratie zaait deze opzoeklijsten; na het legen van de tabellen in de test opnieuw
        foreach (['Geregistreerd' => null, 'In onderzoek' => null, 'Opgelost' => ['completes' => true], 'Afgemeld' => ['closes' => true]] as $i => $meta) {
            LookupValue::updateOrCreate(['list' => 'problem_statuses', 'name' => $i], ['meta' => $meta]);
        }
        LookupValue::firstOrCreate(['list' => 'problem_types', 'name' => 'Reactief']);
        LookupValue::firstOrCreate(['list' => 'known_error_statuses', 'name' => 'Geregistreerd']);
        $this->group = OperatorGroup::create(['name' => 'Netwerkbeheer', 'tasks' => ['first_line', 'second_line']]);
        $this->actingAs($this->fullRightsUser());
    }

    private function ticket(): Ticket
    {
        return app(TicketService::class)->save(new Ticket, [
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'first_name' => 'Sanne'])->id, 'subject' => 'Wifi valt weg',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $this->group->id, 'request' => '<p>Op de 2e verdieping valt de wifi steeds weg</p>',
        ], auth()->user());
    }

    public function test_create_problem_with_timeline_status_and_number()
    {
        $this->post('/problemen', ['subject' => 'Wifi instabiel', 'operator_group_id' => $this->group->id, 'action' => '<p>Logs van de controller opgevraagd</p>',
            'cause' => '<p>Firmware access points</p>', 'known_error' => false])->assertSessionHasNoErrors()->assertRedirect();

        $p = Problem::sole();
        $this->assertMatchesRegularExpression('/^P\d{4} 001$/', $p->number);
        $this->assertSame('<p>Firmware access points</p>', $p->cause);
        $this->assertSame(['system', 'action'], $p->cardActions()->oldest('id')->pluck('type')->all());

        $done = LookupValue::where('list', 'problem_statuses')->where('name', 'Opgelost')->value('id');
        $this->put("/problemen/{$p->id}", ['subject' => 'Wifi instabiel', 'status_id' => $done, 'known_error' => true, 'workaround' => '<p>Gebruik de kabel</p>'])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertNotNull($p->completed_at);
        $this->assertTrue($p->known_error);
        $this->assertNotNull($p->known_error_at);
        $this->assertTrue($p->cardActions()->where('body', 'Bekende fout geregistreerd')->exists());
        $this->assertSame('Wifi instabiel', $p->ke_subject, 'Bekende fout neemt de gegevens van het probleem over');
        $this->assertNotNull($p->ke_status_id);

        $this->get("/problemen/{$p->id}")->assertOk();
        $this->get('/problemen?status=bekend')->assertOk();
        $this->assertSame('P'.now()->format('ym').' 002', Problem::create(['subject' => 'Tweede'])->number);
    }

    public function test_new_ticket_from_problem_is_prefilled_and_linked_on_save()
    {
        $cat = Category::where('name', 'Hardware')->value('id');
        $p = Problem::create(['subject' => 'Printer offline na update', 'category_id' => $cat,
            'known_error' => true, 'workaround' => '<p>Printer opnieuw toevoegen</p>']);

        $page = $this->get("/meldingen/nieuw?lijn=1&probleem={$p->id}")->assertOk()->viewData('page')['props'];
        $this->assertSame('Printer offline na update', $page['values']['subject']);
        $this->assertSame($cat, $page['values']['category_id']);
        $this->assertSame($p->id, $page['values']['_problem']);
        $this->assertSame(LookupValue::where('list', 'ticket_types')->where('name', 'Storing')->value('id'), $page['values']['ticket_type_id'], 'Melding bij een probleem = storing');
        $this->assertSame($this->group->id, $page['values']['operator_group_id'], 'Standaardgroep van de eerste lijn');
        $this->assertSame('<p>Printer opnieuw toevoegen</p>', $page['pendingProblem']['workaround']);

        $lv = fn (string $list) => LookupValue::where('list', $list)->value('id');
        $this->post('/meldingen', array_merge($page['values'], ['caller_id' => Person::create(['last_name' => 'Bakker'])->id,
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'operator_group_id' => $this->group->id,
            'impact_id' => $page['values']['impact_id'] ?? $lv('impacts'), 'urgency_id' => $page['values']['urgency_id'] ?? $lv('urgencies'),
            'request' => '<p>Printer doet niets</p>']))->assertSessionHasNoErrors();
        $this->assertSame($p->id, Ticket::sole()->problem_id, 'Bij opslaan direct gekoppeld aan het probleem');

        $this->get('/dashboard')->assertInertia(fn ($a) => $a->where('canTicketFromProblem.1', true)->where('canTicketFromProblem.2', true)
            ->where('openProblems.0.tickets', 1));
    }

    public function test_create_from_ticket_links_and_ticket_shows_workaround()
    {
        $t = $this->ticket();
        $values = $this->get("/problemen/nieuw?melding={$t->id}")->assertOk()->viewData('page')['props']['values'];
        $this->assertSame('Wifi valt weg', $values['subject']);
        $this->assertSame($t->id, $values['_ticket']);
        $this->assertStringContainsString('2e verdieping', $values['description']);

        $this->post('/problemen', ['subject' => $values['subject'], '_ticket' => $t->id, 'known_error' => true, 'workaround' => '<p>Herstart de AP</p>'])->assertSessionHasNoErrors();
        $p = Problem::sole();
        $this->assertSame($p->id, $t->fresh()->problem_id);
        $this->assertTrue($t->actions()->where('body', 'like', "Gekoppeld aan probleem {$p->number}%")->exists());

        $problem = $this->get("/meldingen/{$t->id}")->viewData('page')['props']['ticket']['problem'];
        $this->assertSame($p->number, $problem['number']);
        $this->assertSame('<p>Herstart de AP</p>', $problem['workaround']);

        $this->delete("/meldingen/{$t->id}/probleem")->assertSessionHasNoErrors();
        $this->assertNull($t->fresh()->problem_id);
        $this->post("/meldingen/{$t->id}/probleem", ['problem_id' => $p->id])->assertSessionHasNoErrors();
        $this->assertSame($p->id, $t->fresh()->problem_id);
        $this->assertCount(1, $this->get("/problemen/{$p->id}")->viewData('page')['props']['problem']['tickets']);

        // Koppelmagiër vanaf het probleem + ontkoppelen
        $t2 = $this->ticket();
        $this->post("/problemen/{$p->id}/meldingen", ['ids' => [$t2->id]])->assertSessionHasNoErrors();
        $this->assertSame(2, $p->tickets()->count());
        $this->delete("/problemen/{$p->id}/meldingen/{$t2->id}")->assertRedirect();
        $this->assertSame(1, $p->tickets()->count());
    }

    public function test_rights_and_operator_lookup()
    {
        $g = PermissionGroup::create(['name' => 'Probleembehandelaars', 'permissions' => ['problems.problems' => ['read', 'write', 'create']]]);
        $u = User::factory()->create();
        $u->permissionGroups()->attach($g);
        $this->actingAs($u);
        $this->get('/problemen')->assertOk();
        $this->getJson('/zoek/behandelaars?q=a')->assertOk(); // behandelaar kiezen zonder beheerrecht

        $this->actingAs(User::factory()->create());
        $this->get('/problemen')->assertForbidden();
    }
}
