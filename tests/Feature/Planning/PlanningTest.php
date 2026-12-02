<?php

namespace Tests\Feature\Planning;

use App\Actions\Tenants\SeedPlanningDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Appointment;
use App\Models\Category;
use App\Models\DaySchedule;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\RosterDay;
use App\Models\RosterPattern;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class PlanningTest extends TestCase
{
    use InteractsWithTenant;

    private User $planner;

    private User $piet;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        app(SeedPlanningDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'planning']]);
        $this->planner = $this->fullRightsUser(['name' => 'Planner']);
        $this->piet = User::factory()->create(['name' => 'Piet Post']);
        $this->group->operators()->attach([$this->planner->id, $this->piet->id]);
    }

    private function ticket(array $extra = []): Ticket
    {
        return app(TicketService::class)->save(new Ticket, [
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => uniqid()])->id, 'subject' => 'Printer',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $this->group->id,
        ] + $extra, $this->planner);
    }

    public function test_board_shows_groups_operators_default_roster_and_unassigned_tasks()
    {
        $this->ticket();

        $page = $this->actingAs($this->planner)->get('/planbord?datum=2026-11-25&dagen=7')->assertOk()->viewData('page')['props'];

        $this->assertSame('2026-11-23', $page['range']['start']);
        $group = collect($page['groups'])->firstWhere('name', 'Servicedesk');
        $piet = collect($group['operators'])->firstWhere('name', 'Piet Post');
        $this->assertTrue($piet['days']['2026-11-23']['default']);
        $this->assertNotEmpty($piet['days']['2026-11-23']['segments'], 'Werkdag krijgt de standaarddagindeling');
        $this->assertEmpty($piet['days']['2026-11-28']['segments'], 'Zaterdag is standaard niet ingeroosterd');
        $this->assertNotEmpty($page['dispatch']['items'], 'Melding zonder behandelaar staat in het dispatch-panel');
    }

    public function test_roster_schedule_custom_clear_and_default()
    {
        $this->actingAs($this->planner);
        $vrij = DaySchedule::where('name', 'Vrij')->firstOrFail();
        $cell = ['user_id' => $this->piet->id, 'date' => '2026-11-26'];

        $this->post('/planbord/rooster', ['cells' => [$cell], 'mode' => 'schedule', 'day_schedule_id' => $vrij->id])->assertRedirect();
        $this->assertSame($vrij->segments, RosterDay::sole()->segments);

        $role = $vrij->segments[0]['role_id'];
        $this->post('/planbord/rooster', ['cells' => [$cell], 'mode' => 'custom', 'segments' => [['start' => '13:00', 'end' => '17:00', 'role_id' => $role], ['start' => '09:00', 'end' => '12:00', 'role_id' => $role]]]);
        $this->assertSame('09:00', RosterDay::sole()->segments[0]['start'], 'Segmenten worden gesorteerd');

        $this->post('/planbord/rooster', ['cells' => [$cell], 'mode' => 'custom', 'segments' => [['start' => '09:00', 'end' => '12:00', 'role_id' => $role], ['start' => '11:00', 'end' => '13:00', 'role_id' => $role]]])
            ->assertSessionHasErrors('segments');

        $this->post('/planbord/rooster', ['cells' => [$cell], 'mode' => 'clear']);
        $this->assertSame([], RosterDay::sole()->segments);

        $this->post('/planbord/rooster', ['cells' => [$cell], 'mode' => 'default']);
        $this->assertSame(0, RosterDay::count());
    }

    public function test_appointments_crud()
    {
        $this->actingAs($this->planner);
        $this->post('/planbord/afspraken', ['user_id' => $this->piet->id, 'title' => 'Werkplek', 'starts_at' => '2026-11-25 09:00', 'ends_at' => '2026-11-25 10:00'])->assertSessionHasNoErrors();
        $a = Appointment::sole();
        $this->assertSame($this->planner->id, $a->created_by);

        $this->put("/planbord/afspraken/{$a->id}", ['user_id' => $this->piet->id, 'title' => 'Werkplek 2', 'starts_at' => '2026-11-25 10:00', 'ends_at' => '2026-11-25 09:00'])
            ->assertSessionHasErrors('ends_at');
        $this->delete("/planbord/afspraken/{$a->id}");
        $this->assertSame(0, Appointment::count());
    }

    public function test_appointment_number_and_moving_keeps_duration()
    {
        $this->actingAs($this->planner);
        $this->post('/planbord/afspraken', ['user_id' => $this->piet->id, 'title' => 'Werkplek', 'starts_at' => '2026-11-25 09:00', 'ends_at' => '2026-11-25 10:30']);
        $a = Appointment::sole();
        $this->assertMatchesRegularExpression('/^AP\d{4} \d{4}$/', $a->number);

        // Weekweergave: andere behandelaar en dag, tijd blijft
        $this->post("/planbord/afspraken/{$a->id}/verplaatsen", ['user_id' => $this->planner->id, 'date' => '2026-11-26'])->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertSame($this->planner->id, $a->user_id);
        $this->assertSame('2026-11-26 09:00', $a->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-11-26 10:30', $a->ends_at->format('Y-m-d H:i'));

        // Dagweergave: nieuwe begintijd, duur blijft 1,5 uur
        $this->post("/planbord/afspraken/{$a->id}/verplaatsen", ['user_id' => $this->planner->id, 'date' => '2026-11-26', 'start' => '13:15']);
        $this->assertSame('14:45', $a->fresh()->ends_at->format('H:i'));
    }

    public function test_dragging_a_ticket_assigns_operator_and_moves_deadline()
    {
        $ticket = $this->ticket();
        $this->actingAs($this->planner)->post('/planbord/plannen', ['ticket_id' => $ticket->id, 'user_id' => $this->piet->id, 'group_id' => $this->group->id, 'date' => '2026-11-27'])
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame($this->piet->id, $ticket->operator_id);
        $this->assertSame('2026-11-27', $ticket->deadline_at->toDateString());
        $this->assertTrue($ticket->history()->where('field', 'deadline_at')->exists(), 'Wijziging staat in de historie');
    }

    public function test_operator_without_planning_rights_is_blocked()
    {
        $this->actingAs($this->piet)->get('/planbord')->assertForbidden();
        $this->post('/planbord/rooster', ['cells' => [['user_id' => $this->piet->id, 'date' => '2026-11-26']], 'mode' => 'clear'])->assertForbidden();
    }

    public function test_four_week_block_roster_repeats_with_exceptions()
    {
        $a = DaySchedule::create(['name' => 'Vroeg', 'segments' => [['start' => '07:00', 'end' => '15:00', 'role_id' => null]]]);
        $b = DaySchedule::create(['name' => 'Laat', 'segments' => [['start' => '12:00', 'end' => '20:00', 'role_id' => null]]]);
        $this->actingAs($this->planner);

        // Week 1 (vanaf ma 2 nov 2026) maandag = Vroeg, week 2 maandag = Laat, week 3 vrij, week 4 maandag = Vroeg
        $this->put("/planbord/blokrooster/{$this->piet->id}", ['weeks' => 4, 'start_date' => '2026-11-04', 'days' => ['1-1' => $a->id, '2-1' => $b->id, '4-1' => $a->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame('2026-11-02', RosterPattern::sole()->start_date->toDateString(), 'Start = maandag van die week');

        $mon = fn (string $date) => collect(collect($this->get("/planbord?datum={$date}&dagen=7")->viewData('page')['props']['groups'])->firstWhere('name', 'Servicedesk')['operators'])
            ->firstWhere('name', 'Piet Post')['days'][$date];
        $this->assertSame($a->id, $mon('2026-11-02')['schedule_id']);   // week 1
        $this->assertSame($b->id, $mon('2026-11-09')['schedule_id']);   // week 2
        $this->assertEmpty($mon('2026-11-16')['segments']);             // week 3: vrij
        $this->assertSame($a->id, $mon('2026-11-30')['schedule_id']);   // week 1 van de volgende cyclus

        // Uitzondering op één dag gaat voor, "standaard" zet terug naar het blokrooster
        $this->post('/planbord/rooster', ['cells' => [['user_id' => $this->piet->id, 'date' => '2026-11-30']], 'mode' => 'schedule', 'day_schedule_id' => $b->id]);
        $this->assertSame($b->id, $mon('2026-11-30')['schedule_id']);
        $this->post('/planbord/rooster', ['cells' => [['user_id' => $this->piet->id, 'date' => '2026-11-30']], 'mode' => 'default']);
        $this->assertSame($a->id, $mon('2026-11-30')['schedule_id']);
    }

    public function test_appointment_card_read_only_for_board_viewers_and_linked_to_ticket()
    {
        $t = $this->ticket(['subject' => 'Printer op locatie bekijken']);
        $this->actingAs($this->planner);

        // Inplannen vanuit de melding: onderwerp en aanmelder vooraf ingevuld
        $values = $this->get("/afspraken/nieuw?ticket_id={$t->id}")->viewData('page')['props']['values'];
        $this->assertSame($t->subject, $values['title']);
        $this->assertSame($t->caller_id, $values['person_id']);

        $this->post('/afspraken', ['title' => 'Meekijken op locatie', 'user_id' => $this->piet->id, 'starts_at' => '2026-11-26 10:00', 'ends_at' => '2026-11-26 11:00', 'ticket_id' => $t->id, 'person_id' => $t->caller_id])
            ->assertSessionHasNoErrors();
        $ap = Appointment::where('title', 'Meekijken op locatie')->sole();
        $this->assertTrue($t->actions()->where('type', 'system')->where('body', 'like', "%{$ap->number}%")->exists(), 'Regel in de melding');
        $props = $this->get("/meldingen/{$t->id}")->viewData('page')['props']['ticket'];
        $this->assertSame([$ap->id], array_column($props['link_appointments'], 'id'));

        // Alleen planbord lezen: kaart openen mag, wijzigen niet
        $viewer = User::factory()->create();
        $viewer->permissionGroups()->attach(PermissionGroup::create(['name' => 'Planbord lezen', 'permissions' => ['planning.board' => ['read']]]));
        $this->actingAs($viewer);
        $this->get("/afspraken/{$ap->id}")->assertOk()->assertInertia(fn ($p) => $p->where('meta.can.write', false));
        $this->put("/afspraken/{$ap->id}", ['title' => 'Gewijzigd', 'user_id' => $this->piet->id, 'starts_at' => '2026-11-26 10:00', 'ends_at' => '2026-11-26 11:00'])->assertForbidden();
    }

    public function test_shift_of_operator_on_a_day()
    {
        $this->actingAs($this->planner);
        $this->getJson("/planbord/dienst?user={$this->piet->id}&datum=2026-11-24")->assertOk()->assertJsonPath('source', 'standaard')
            ->assertJsonCount(1, 'segments');
        $vroeg = DaySchedule::create(['name' => 'Vroeg', 'segments' => [['start' => '07:00', 'end' => '15:00', 'role_id' => null]]]);
        $this->post('/planbord/rooster', ['cells' => [['user_id' => $this->piet->id, 'date' => '2026-11-24']], 'mode' => 'schedule', 'day_schedule_id' => $vroeg->id]);
        $this->getJson("/planbord/dienst?user={$this->piet->id}&datum=2026-11-24")->assertJsonPath('schedule', 'Vroeg')->assertJsonPath('source', 'uitzondering')
            ->assertJsonPath('segments.0.start', '07:00');
    }

    public function test_default_service_windows_are_shown_on_the_board()
    {
        Setting::put('planning.general', []);
        Setting::put('service_windows', ['windows' => [
            ['name' => 'Patchen', 'days' => ['3'], 'from' => '06:00', 'to' => '08:00', 'default' => true],
            ['name' => 'Alleen op aanvraag', 'days' => ['3'], 'from' => '20:00', 'to' => '22:00', 'default' => false],
        ]]);
        // 25-11-2026 is een woensdag
        $dates = collect($this->actingAs($this->planner)->get('/planbord?datum=2026-11-23&dagen=7')->viewData('page')['props']['range']['dates'])->keyBy('date');
        $this->assertSame([['name' => 'Patchen', 'from' => '06:00', 'to' => '08:00']], $dates['2026-11-25']['windows']);
        $this->assertSame([], $dates['2026-11-24']['windows']);

        Setting::put('planning.general', ['show_service_windows' => false]);
        $dates = collect($this->get('/planbord?datum=2026-11-23&dagen=7')->viewData('page')['props']['range']['dates'])->keyBy('date');
        $this->assertSame([], $dates['2026-11-25']['windows']);
    }

    public function test_visible_time_follows_the_service_window_unless_set()
    {
        Setting::put('planning.general', []);
        Setting::put('service_windows', ['windows' => [
            ['name' => 'Openingstijden', 'days' => ['1', '2', '3', '4', '5'], 'from' => '08:30', 'to' => '17:00', 'default' => true],
            ['name' => 'Alleen op aanvraag', 'days' => ['3'], 'from' => '20:00', 'to' => '22:00', 'default' => false],
        ]]);
        $prefs = $this->actingAs($this->planner)->get('/planbord?datum=2026-11-23&dagen=7')->viewData('page')['props']['prefs'];
        $this->assertSame(['08:30', '17:00'], [$prefs['from'], $prefs['to']]);

        Setting::put('planning.general', ['visible_from' => '07:00', 'visible_to' => '18:00']);
        $prefs = $this->get('/planbord?datum=2026-11-23&dagen=7')->viewData('page')['props']['prefs'];
        $this->assertSame(['07:00', '18:00'], [$prefs['from'], $prefs['to']]);
    }
}
