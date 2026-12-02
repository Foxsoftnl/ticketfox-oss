<?php

namespace Tests\Feature\Changes;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\ChangeTemplate;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class ChangesTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        foreach (['Nieuw' => null, 'Gereed' => ['completes' => true]] as $n => $m) {
            LookupValue::updateOrCreate(['list' => 'activity_statuses', 'name' => $n], ['meta' => $m]);
        }
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $this->group = OperatorGroup::create(['name' => 'Applicatiebeheer', 'tasks' => ['first_line', 'second_line']]);
        $this->actingAs($this->fullRightsUser());
    }

    private function ticket(): Ticket
    {
        return app(TicketService::class)->save(new Ticket, [
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'first_name' => 'Sanne'])->id, 'subject' => 'Nieuwe printer nodig',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $this->group->id, 'request' => '<p>Graag een printer op de 2e</p>',
        ], auth()->user());
    }

    public function test_simple_change_from_ticket_and_close()
    {
        $t = $this->ticket();
        $values = $this->get("/wijzigingen/nieuw?melding={$t->id}")->assertOk()->viewData('page')['props']['values'];
        $this->assertSame('simple', $values['kind']);
        $this->assertSame($t->caller_id, $values['caller_id']);
        $this->assertStringContainsString("Gekopieerd van melding {$t->number}", $values['request']);

        $this->post('/wijzigingen', array_merge($values, ['operator_group_id' => $this->group->id]))->assertSessionHasNoErrors();
        $c = Change::sole();
        $this->assertMatchesRegularExpression('/^W\d{4} 001$/', $c->number);
        $this->assertSame('request', $c->phase);
        $this->assertSame('solves', $c->tickets()->sole()->pivot->relation);
        $this->assertTrue($t->actions()->where('body', 'like', "Wordt opgelost met wijziging {$c->number}%")->exists());

        $this->put("/wijzigingen/{$c->id}", ['subject' => $c->subject, 'started' => true, 'implemented' => true, 'closed' => true])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('closed', $c->phase);
        $this->assertNotNull($c->closed_at);
        $this->assertSame(['progress', 'closed'], $c->phaseLogs()->reorder('id')->pluck('to_phase')->all());
        $this->get("/wijzigingen/{$c->id}")->assertOk();
        $this->get('/wijzigingen?fase=alle')->assertOk();
    }

    public function test_extended_change_with_template_phases_activities_and_authorization()
    {
        $tpl = ChangeTemplate::create(['name' => 'Major applicatiewijziging', 'kind' => 'extended', 'subject' => 'Upgrade HiX', 'evaluation' => true, 'activities' => [
            ['subject' => 'Review', 'phase' => 'request'],
            ['subject' => 'Goedkeuring CAB', 'phase' => 'request', 'kind' => 'authorization', 'after_previous' => true],
            ['subject' => 'Uitvoeren upgrade', 'phase' => 'progress', 'operator_group_id' => $this->group->id],
            ['subject' => 'Evalueren', 'phase' => 'evaluation'],
        ]]);
        $values = $this->get("/wijzigingen/nieuw?sjabloon={$tpl->id}")->viewData('page')['props']['values'];
        $this->assertSame('extended', $values['kind']);
        $this->post('/wijzigingen', $values)->assertSessionHasNoErrors();
        $c = Change::sole();
        $this->assertSame(4, $c->activities()->count());
        [$review, $cab, $upgrade, $eval] = $c->activities()->get()->all();
        $this->assertSame($review->id, $cab->depends_on_id);
        $this->assertMatchesRegularExpression('/^A\d{4} \d{3}$/', $review->number);

        // Fase kan nog niet: activiteiten open
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'approve'])->assertSessionHasErrors('phase');
        // Activiteit uit een latere fase kan nog niet worden afgerond
        $this->put("/activiteiten/{$upgrade->id}", $this->act($upgrade, ['completed' => true]))->assertSessionHasErrors('phase');
        // Autorisatie wacht op de review (afhankelijkheid)
        $this->put("/activiteiten/{$cab->id}", $this->act($cab, ['approval' => 'approved']))->assertSessionHasErrors('depends_on_id');

        $this->put("/activiteiten/{$review->id}", $this->act($review, ['completed' => true]))->assertSessionHasNoErrors();
        $this->put("/activiteiten/{$cab->id}", $this->act($cab, ['approval' => 'approved']))->assertSessionHasNoErrors();
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('progress', $c->fresh()->phase);
        $this->assertNotNull($c->fresh()->authorized_at);

        $this->put("/activiteiten/{$upgrade->id}", $this->act($upgrade, ['completed' => true]))->assertSessionHasNoErrors();
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('evaluation', $c->fresh()->phase);
        $this->put("/activiteiten/{$eval->id}", $this->act($eval, ['skipped' => true, 'skip_reason' => 'Niet nodig']))->assertSessionHasNoErrors();
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'approve', 'note' => 'Alles goed gegaan'])->assertSessionHasNoErrors();
        $this->assertSame('closed', $c->fresh()->phase);
        $this->assertSame(3, $c->phaseLogs()->count());

        $this->get("/wijzigingen/{$c->id}")->assertOk();
        $this->get("/activiteiten/{$upgrade->id}")->assertOk();
        $this->get('/activiteiten?status=alle&van=alle')->assertOk();
    }

    public function test_reject_and_approval_rights()
    {
        $c = Change::create(['subject' => 'Firewallregel', 'kind' => 'extended']);
        $u = User::factory()->create();
        $u->permissionGroups()->attach(PermissionGroup::create(['name' => 'Wijzigingen', 'permissions' => ['changes.changes' => ['read', 'write']]]));
        $this->actingAs($u);
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'approve'])->assertForbidden();
        $c->update(['approver_id' => $u->id]);
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'reject'])->assertSessionHasErrors('note');
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'reject', 'note' => 'Te veel risico'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $c->fresh()->phase);
        $this->assertSame('Behandelaar', $c->phaseLogs()->sole()->approved_as);
    }

    private function act(ChangeActivity $a, array $extra): array
    {
        return array_merge(['subject' => $a->subject, 'kind' => $a->kind, 'phase' => $a->phase, 'depends_on_id' => $a->depends_on_id], $extra);
    }

    public function test_manage_templates()
    {
        $this->post('/wijzigingssjablonen', ['name' => 'Serverpatch', 'kind' => 'simple', 'evaluation' => false, 'activities' => [
            ['subject' => 'Patch installeren', 'kind' => 'normal', 'phase' => 'progress', 'offset_days' => 1, 'duration_days' => 0, 'after_previous' => false],
        ]])->assertSessionHasNoErrors();
        $t = ChangeTemplate::sole();
        $this->assertSame('Patch installeren', $t->activities[0]['subject']);
        $this->post('/wijzigingssjablonen', ['name' => 'Leeg', 'kind' => 'simple', 'activities' => [['subject' => '', 'kind' => 'normal', 'phase' => 'progress']]])
            ->assertSessionHasErrors('activities.0.subject');
        $this->get('/wijzigingssjablonen')->assertOk();
        $this->get("/wijzigingssjablonen/{$t->id}")->assertOk();

        $values = $this->get("/wijzigingen/nieuw?sjabloon={$t->id}")->viewData('page')['props']['values'];
        $this->post('/wijzigingen', array_merge($values, ['subject' => 'Patch januari']))->assertSessionHasNoErrors();
        $this->assertSame('Patch installeren', Change::sole()->activities()->sole()->subject);
    }

    public function test_closed_change_stays_editable_and_can_be_reopened_for_reimplementation()
    {
        LookupValue::updateOrCreate(['list' => 'change_statuses', 'name' => 'Afgesloten'], ['meta' => ['closes' => true]]);
        $c = Change::create(['subject' => 'Upgrade', 'kind' => 'extended', 'evaluation' => false]);
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'approve'])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('closed', $c->phase);
        $this->assertSame('Afgesloten', $c->status->name);

        // Gesloten blijft bewerkbaar
        $this->put("/wijzigingen/{$c->id}", ['subject' => 'Upgrade HiX', 'action' => '<p>Nazorg</p>'])->assertSessionHasNoErrors();
        $this->assertSame('Upgrade HiX', $c->fresh()->subject);
        $this->assertTrue($this->get("/wijzigingen/{$c->id}")->viewData('page')['props']['can']['write']);

        // Veroorzaakt toch problemen → heropenen naar In uitvoering (terugdraaien en opnieuw implementeren)
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'reopen', 'phase' => 'progress', 'note' => 'Storingen na implementatie'])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('progress', $c->phase);
        $this->assertNull($c->closed_at);
        $this->assertNull($c->implemented_at);
        $this->assertNotSame('Afgesloten', $c->status?->name);
        $this->assertSame('reopened', $c->phaseLogs()->first()->decision);
    }

    public function test_new_rail_items_can_be_saved()
    {
        $this->patch('/settings/preferences', ['rail' => ['change_calendar', 'changes', 'change_activities', 'known_errors', 'problems']])->assertSessionHasNoErrors();
    }

    public function test_planner_drag_and_dependency()
    {
        $c = Change::create(['subject' => 'Migratie', 'kind' => 'extended']);
        $a = ChangeActivity::create(['change_id' => $c->id, 'subject' => 'Voorbereiden', 'phase' => 'progress', 'planned_start_at' => now(), 'planned_end_at' => now()->addDay()]);
        $b = ChangeActivity::create(['change_id' => $c->id, 'subject' => 'Uitvoeren', 'phase' => 'progress', 'planned_start_at' => now(), 'planned_end_at' => now()->addDay()]);

        $this->patch("/activiteiten/{$a->id}/planning", ['planned_start_at' => '2026-12-01T09:00', 'planned_end_at' => '2026-12-02T17:00'])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-02 17:00', $a->fresh()->planned_end_at->format('Y-m-d H:i'));
        $this->patch("/activiteiten/{$b->id}/planning", ['depends_on_id' => $a->id])->assertSessionHasNoErrors();
        $this->assertSame($a->id, $b->fresh()->depends_on_id);
        $this->patch("/activiteiten/{$a->id}/planning", ['depends_on_id' => $b->id])->assertSessionHasErrors('depends_on_id');
        $this->assertTrue($c->cardActions()->where('body', 'like', '%komt na%')->exists());
    }
}
