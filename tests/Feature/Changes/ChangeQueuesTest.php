<?php

namespace Tests\Feature\Changes;

use App\Actions\Tenants\SeedChangeTemplates;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\ChangeTemplate;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\OperatorNotification;
use App\Models\Person;
use App\Models\PortalApproval;
use App\Models\Setting;
use App\Models\User;
use App\Services\ChangeService;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Wijzigingen per bak (zoals meldingen), doorzetten naar een andere bak en noodwijzigingen bovenaan. */
class ChangeQueuesTest extends TestCase
{
    use InteractsWithTenant;

    public function test_queues_forwarding_and_emergency_first()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $sd = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'changes']]);
        $auth = OperatorGroup::create(['name' => 'Autorisaties', 'tasks' => ['changes']]);
        $svc = app(ChangeService::class);
        $a = $svc->save(new Change, ['subject' => 'Rechten S-schijf', 'operator_group_id' => $sd->id], $me);
        $b = $svc->save(new Change, ['subject' => 'Firewall-regel', 'operator_group_id' => $auth->id, 'emergency' => true], $me);
        $svc->save(new Change, ['subject' => 'Nieuwe printer', 'operator_group_id' => $sd->id], $me);

        // Noodwijziging staat bovenaan, ook al is hij niet de nieuwste
        $this->get('/wijzigingen')->assertInertia(fn (Assert $p) => $p->where('rows.0.id', $b->id)->where('rows.0.flags.danger', true));
        $this->get("/wijzigingen?bak={$sd->id}")->assertInertia(fn (Assert $p) => $p->has('rows', 2));
        $this->get('/wijzigingen?spoed=nood')->assertInertia(fn (Assert $p) => $p->has('rows', 1));

        // Doorzetten naar Autorisaties met reden
        $this->post("/wijzigingen/{$a->id}/doorzetten", ['operator_group_id' => $auth->id])->assertSessionHasErrors('reason');
        $this->post("/wijzigingen/{$a->id}/doorzetten", ['operator_group_id' => $auth->id, 'reason' => 'AD-groep nodig'])->assertSessionHasNoErrors();
        $this->assertSame($auth->id, $a->fresh()->operator_group_id);
        $this->assertTrue($a->cardActions()->where('body', 'like', '%Doorgezet van Servicedesk naar Autorisaties%AD-groep nodig%')->exists());
        $this->get("/wijzigingen?bak={$auth->id}")->assertInertia(fn (Assert $p) => $p->has('rows', 2));

        // Dashboard telt wijzigingen per bak en noodwijzigingen
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('myTasks.0.name', 'Autorisaties')
            ->where('myTasks.0.rows.0.label', 'Wijzigingen (1 noodwijziging)')->where('myTasks.0.rows.0.counts', ['mine' => 0, 'group' => 2]));
    }

    public function test_forward_back_and_activity_notifications()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $owner = User::factory()->create(['name' => 'Eigenaar']);
        $helper = User::factory()->create(['name' => 'Autorisatiebeheerder']);
        $sd = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['changes']]);
        $auth = OperatorGroup::create(['name' => 'Autorisaties', 'tasks' => ['changes']]);
        $auth->operators()->attach($helper);
        $c = app(ChangeService::class)->save(new Change, ['subject' => 'Rechten', 'operator_group_id' => $sd->id, 'operator_id' => $owner->id], $me);

        // Doorzetten onthoudt de herkomst; terugzetten brengt hem terug en wist de herkomst
        $this->post("/wijzigingen/{$c->id}/doorzetten", ['operator_group_id' => $auth->id, 'reason' => 'AD-groep'])->assertSessionHasNoErrors();
        $this->assertTrue(OperatorNotification::where('user_id', $helper->id)->exists(), 'Groep krijgt een notificatie');
        $this->get("/wijzigingen/{$c->id}")->assertInertia(fn (Assert $p) => $p->where('change.forwarded.from', 'Servicedesk'));
        $this->post("/wijzigingen/{$c->id}/terugzetten", ['note' => 'Klaar'])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame($sd->id, $c->operator_group_id);
        $this->assertNull($c->forwarded_from_group_id);

        // Activiteit uitzetten: toegewezene krijgt notificatie; afgerond → eigenaar krijgt notificatie
        $c->update(['operator_id' => $owner->id, 'phase' => 'progress']);
        $a = app(ChangeService::class)->saveActivity(new ChangeActivity(['change_id' => $c->id]), ['subject' => 'AD-groep toevoegen', 'kind' => 'normal',
            'phase' => 'progress', 'operator_id' => $helper->id], $me);
        $this->assertTrue(OperatorNotification::where('user_id', $helper->id)->where('url', "/activiteiten/{$a->id}")->exists());
        app(ChangeService::class)->saveActivity($a->fresh(), ['completed' => true], $helper);
        $this->assertTrue(OperatorNotification::where('user_id', $owner->id)->where('title', 'like', "Activiteit {$a->number} afgerond")->exists());
    }

    public function test_authorization_activity_is_approved_by_manager_in_portal()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        Setting::put('portal.settings', ['access' => 'all']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $boss = Person::create(['first_name' => 'Bas', 'last_name' => 'Baas', 'email' => 'bas@example.com']);
        $c = app(ChangeService::class)->save(new Change, ['subject' => 'Rechten Exact', 'operator_id' => $me->id], $me);
        $this->post("/wijzigingen/{$c->id}/activiteiten", ['subject' => 'Akkoord leidinggevende', 'kind' => 'authorization', 'phase' => 'request',
            'approvers' => [['person_id' => $boss->id]]])->assertSessionHasNoErrors();
        $a = $c->activities()->sole();
        $this->assertSame($boss->id, $a->approvers()->value('person_id'));

        $this->actingAs($boss, 'portal');
        $approval = PortalApproval::sole();
        $this->get('/portaal/goedkeuringen')->assertInertia(fn (Assert $p) => $p->where('pending.0.number', $a->number)->where('pending.0.subject', 'Akkoord leidinggevende')->where('pending.0.context.number', $c->number));
        $this->post("/portaal/goedkeuringen/{$approval->id}", ['decision' => 'approve', 'note' => 'Akkoord'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $a->fresh()->approval);
        $this->assertSame('request', $c->fresh()->phase, 'Wijziging van een behandelaar gaat niet vanzelf verder');
        $this->assertTrue(OperatorNotification::where('user_id', $me->id)->where('title', 'like', '%akkoord gegeven')->exists());
    }

    public function test_as_soon_as_possible_planning()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $svc = app(ChangeService::class);
        $later = $svc->save(new Change, ['subject' => 'Gepland', 'planned_start_at' => now()->addWeek()], $me);
        $asap = $svc->save(new Change, ['subject' => 'Spoedje', 'asap' => true, 'planned_start_at' => now()->addDay()], $me);
        $svc->save(new Change, ['subject' => 'Nieuwste'], $me);
        $this->assertNull($asap->fresh()->planned_start_at, 'Z.s.m. wist de geplande datum');
        $this->get('/wijzigingen')->assertInertia(fn (Assert $p) => $p->where('rows.0.id', $asap->id)->where('rows.0.cells.planned', 'Z.s.m.'));
        $this->assertNotNull($later->fresh()->planned_start_at);
    }

    public function test_portal_authorization_waits_until_its_phase_starts()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $boss = Person::create(['first_name' => 'Bas', 'last_name' => 'Baas', 'email' => 'bas@example.com']);
        $svc = app(ChangeService::class);
        $c = $svc->save(new Change, ['subject' => 'Update', 'coordinator_id' => $me->id], $me);
        $svc->saveActivity(new ChangeActivity(['change_id' => $c->id]), ['subject' => 'Akkoord herstart', 'kind' => 'authorization',
            'phase' => 'progress', 'approvers' => [['person_id' => $boss->id]]], $me);
        $this->assertSame(0, PortalApproval::count(), 'Nog niet vragen: fase In uitvoering is niet begonnen');
        $svc->advance($c->fresh(), $me);
        $this->assertSame(1, PortalApproval::where('status', 'pending')->where('approver_id', $boss->id)->count());
    }

    public function test_acceptance_template_chains_test_before_production()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        app(SeedChangeTemplates::class)();
        $tpl = ChangeTemplate::where('name', 'like', '%acceptatie%productie%')->sole();
        $c = app(ChangeService::class)->save(new Change, ['subject' => 'Upgrade HiX', 'kind' => 'extended', 'template_id' => $tpl->id], $me);
        $acts = $c->activities()->orderBy('position')->get();
        $this->assertSame(['Akkoord wijzigingsaanvraag', 'Installeren op acceptatie', 'Testen in acceptatie', 'Akkoord acceptatietest', 'Implementeren in productie', 'Controle in productie'],
            $acts->pluck('subject')->all());
        $prod = $acts->firstWhere('subject', 'Implementeren in productie');
        $this->assertSame($acts->firstWhere('subject', 'Akkoord acceptatietest')->id, $prod->depends_on_id, 'Productie pas na akkoord op de acceptatietest');
    }

    public function test_acceptance_phase_runs_before_production()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        app(SeedChangeTemplates::class)();
        $tpl = ChangeTemplate::where('name', 'like', '%acceptatie%productie%')->sole();
        $svc = app(ChangeService::class);
        $c = $svc->save(new Change, ['subject' => 'TicketFox: live chat', 'kind' => 'extended', 'template_id' => $tpl->id, 'acceptance' => true, 'evaluation' => true], $me);

        $this->assertSame(['request', 'acceptance', 'acceptance', 'acc_eval', 'progress', 'progress'], $c->activities()->pluck('phase')->all());
        $steps = [];
        foreach ($c->activities as $a) {
            $a->forceFill($a->kind === 'authorization' ? ['approval' => 'approved'] : ['completed_at' => now()])->save();
        }
        while ($c->fresh()->isOpen()) {
            $svc->advance($c = $c->fresh(), $me, force: true);
            $steps[] = $c->phase;
        }
        $this->assertSame(['acceptance', 'acc_eval', 'progress', 'evaluation', 'closed'], $steps);

        // Al voorbij de acceptatie / in de evaluatie: vinkje uitzetten heeft geen effect
        $busy = $svc->save(new Change, ['subject' => 'Lopend', 'kind' => 'extended', 'acceptance' => true, 'evaluation' => true], $me);
        $busy->forceFill(['phase' => 'evaluation'])->save();
        $svc->save($busy->fresh(), ['subject' => 'Lopend', 'acceptance' => false, 'evaluation' => false], $me);
        $this->assertTrue($busy->fresh()->acceptance);
        $this->assertTrue($busy->fresh()->evaluation);

        // Zonder vinkje: gewone fasen, acceptatie-activiteiten gaan naar In uitvoering
        $plain = $svc->save(new Change, ['subject' => 'Switch vervangen', 'kind' => 'extended', 'template_id' => $tpl->id, 'acceptance' => false], $me);
        $this->assertSame('progress', $plain->fresh()->nextPhase());
        $this->assertNotContains('acceptance', $plain->activities()->pluck('phase')->all());
    }

    public function test_status_follows_phase()
    {
        app(SeedTicketDefaults::class)();
        foreach (['Nieuw', 'In behandeling', 'Uitgevoerd'] as $n) {
            LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => $n]);
        }
        LookupValue::updateOrCreate(['list' => 'change_statuses', 'name' => 'Afgesloten'], ['meta' => ['closes' => true]]);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $svc = app(ChangeService::class);
        $name = fn (Change $c) => LookupValue::find($c->fresh()->status_id)?->name;

        $c = $svc->save(new Change, ['subject' => 'Statustest', 'kind' => 'extended', 'acceptance' => true, 'evaluation' => true], $me);
        $this->assertSame('Nieuw', $name($c));
        $seen = [];
        while ($c->fresh()->isOpen()) {
            $svc->advance($c = $c->fresh(), $me, force: true);
            $seen[$c->phase] = $name($c);
        }
        $this->assertSame(['acceptance' => 'In behandeling', 'acc_eval' => 'In behandeling', 'progress' => 'In behandeling',
            'evaluation' => 'Uitgevoerd', 'closed' => 'Afgesloten'], $seen);

        $svc->reopen($c->fresh(), $me, 'Terugdraaien', 'progress');
        $this->assertSame('In behandeling', $name($c));
    }

    public function test_multiple_approvers_all_must_agree_and_one_rejection_rejects()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        Setting::put('portal.settings', ['access' => 'all']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $jan = User::factory()->create(['name' => 'Jan']);
        $piet = User::factory()->create(['name' => 'Piet']);
        $katrien = Person::create(['first_name' => 'Katrien', 'last_name' => 'Klant', 'email' => 'k@example.com']);
        $c = app(ChangeService::class)->save(new Change, ['subject' => 'Grote upgrade', 'kind' => 'extended', 'operator_id' => $me->id], $me);

        $this->post("/wijzigingen/{$c->id}/activiteiten", ['subject' => 'CAB-akkoord', 'kind' => 'authorization', 'phase' => 'request', 'approval_mode' => 'all',
            'approvers' => [['user_id' => $jan->id], ['user_id' => $piet->id], ['person_id' => $katrien->id]]])->assertSessionHasNoErrors();
        $a = $c->activities()->sole();
        $this->assertCount(3, $a->approvers);
        $this->assertTrue(OperatorNotification::where('user_id', $jan->id)->where('url', "/activiteiten/{$a->id}")->exists());
        $this->assertSame(1, PortalApproval::where('approver_id', $katrien->id)->where('status', 'pending')->count());

        // Jan akkoord, Katrien akkoord via SSP → nog niet klaar (Piet ontbreekt)
        $this->actingAs($jan)->post("/activiteiten/{$a->id}/besluit", ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->actingAs($katrien, 'portal')->post('/portaal/goedkeuringen/'.PortalApproval::where('approver_id', $katrien->id)->value('id'), ['decision' => 'approve']);
        $this->assertNull($a->fresh()->approval);
        // Iemand die geen goedkeurder is mag niet
        $this->actingAs($me)->post("/activiteiten/{$a->id}/besluit", ['decision' => 'approve'])->assertForbidden();
        // Piet wijst af → activiteit afgewezen
        $this->actingAs($piet)->post("/activiteiten/{$a->id}/besluit", ['decision' => 'reject'])->assertSessionHasErrors('note');
        $this->post("/activiteiten/{$a->id}/besluit", ['decision' => 'reject', 'note' => 'Te risicovol'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $a->fresh()->approval);
        $this->assertSame(3, $a->cardActions()->where('type', 'decision')->count());
    }

    public function test_one_approval_is_enough_in_any_mode()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $jan = User::factory()->create(['name' => 'Jan']);
        $piet = User::factory()->create(['name' => 'Piet']);
        $c = app(ChangeService::class)->save(new Change, ['subject' => 'Kleine wijziging'], $me);
        $a = app(ChangeService::class)->saveActivity(new ChangeActivity(['change_id' => $c->id]), ['subject' => 'Akkoord', 'kind' => 'authorization',
            'phase' => 'request', 'approval_mode' => 'any', 'approvers' => [['user_id' => $jan->id], ['user_id' => $piet->id]]], $me);
        $this->actingAs($piet)->post("/activiteiten/{$a->id}/besluit", ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $a->fresh()->approval);
    }

    public function test_close_change_without_implementation()
    {
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $me = $this->fullRightsUser();
        $this->actingAs($me);
        $c = app(ChangeService::class)->save(new Change, ['subject' => 'Overbodige aanvraag'], $me);
        $this->post("/wijzigingen/{$c->id}/vervallen", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/wijzigingen/{$c->id}/vervallen", ['reason' => 'Overbodig'])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('rejected', $c->phase);
        $this->assertNull($c->implemented_at);
        $this->assertTrue($c->cardActions()->where('body', 'like', '%Afgesloten zonder implementatie: Overbodig%')->exists());
    }
}
