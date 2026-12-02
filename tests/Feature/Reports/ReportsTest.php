<?php

namespace Tests\Feature\Reports;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\PermissionGroup;
use App\Models\Report;
use App\Models\Setting;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Reports\ReportCatalog;
use App\Reports\ReportEngine;
use App\Services\TaskService;
use App\Support\Modules;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use InteractsWithTenant;

    private User $admin;

    private OperatorGroup $desk;

    private OperatorGroup $net;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        // Taken staat standaard uit; aan voor de rapporten over taken
        Setting::put('modules.enabled', ['tasks' => true]);
        Modules::flush();
        $this->admin = $this->fullRightsUser();
        $this->desk = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $this->net = OperatorGroup::create(['name' => 'Netwerk', 'tasks' => ['second_line']]);
        $this->actingAs($this->admin);
    }

    private function ticket(array $data): Ticket
    {
        static $n = 0;

        return Ticket::query()->forceCreate($data + ['number' => 'R'.(++$n), 'line' => 1, 'subject' => 'Test '.$n, 'reported_at' => now()]);
    }

    private function report(array $def): array
    {
        return ReportEngine::run(ReportEngine::normalize($def, $this->admin), $this->admin);
    }

    public function test_counts_grouped_split_and_filtered()
    {
        $hw = Category::where('name', 'Hardware')->value('id');
        $sw = Category::where('name', 'Software')->value('id') ?? Category::create(['name' => 'Software'])->id;
        $this->ticket(['category_id' => $hw, 'operator_group_id' => $this->desk->id]);
        $this->ticket(['category_id' => $hw, 'operator_group_id' => $this->net->id, 'line' => 2]);
        $this->ticket(['category_id' => $sw, 'operator_group_id' => $this->desk->id, 'completed_at' => now()]);
        $this->ticket(['category_id' => null, 'operator_group_id' => $this->desk->id, 'reported_at' => now()->subYears(2)]);

        $r = $this->report(['source' => 'tickets', 'group' => 'category', 'period' => ['preset' => 'last_90']]);
        $this->assertSame(3, $r['total']);
        $this->assertSame(['Hardware' => 2, 'Software' => 1], collect($r['rows'])->pluck('total', 'label')->all());

        // Gesplitst op lijn, met labels
        $r = $this->report(['source' => 'tickets', 'group' => 'category', 'split' => 'line']);
        $this->assertSame(['Eerstelijns', 'Tweedelijns'], collect($r['splits'])->pluck('label')->all());
        $hwRow = collect($r['rows'])->firstWhere('label', 'Hardware');
        $this->assertSame(['1' => 1, '2' => 1], $hwRow['values']);

        // Filter: alleen open; en "alles" laat de oude melding met lege categorie zien
        $r = $this->report(['source' => 'tickets', 'group' => 'category', 'period' => ['preset' => 'all'], 'filters' => ['state' => ['open']]]);
        $this->assertSame(['Hardware' => 2, '(leeg)' => 1], collect($r['rows'])->pluck('total', 'label')->all());
        $r = $this->report(['source' => 'tickets', 'group' => 'category', 'period' => ['preset' => 'all'], 'hide_empty' => true]);
        $this->assertNotContains('(leeg)', collect($r['rows'])->pluck('label')->all());

        // Top 1 + Overig
        $r = $this->report(['source' => 'tickets', 'group' => 'operator_group', 'limit' => 5]);
        $this->assertSame(['Servicedesk' => 2, 'Netwerk' => 1], collect($r['rows'])->pluck('total', 'label')->all());
    }

    public function test_time_series_lead_time_and_on_time_percentage()
    {
        $start = now()->startOfMonth()->subMonths(2)->addDays(3);
        // Op tijd: 10 uur doorlooptijd, waarvan 2 uur on hold
        $this->ticket(['reported_at' => $start, 'completed_at' => $start->copy()->addHours(10), 'deadline_at' => $start->copy()->addDay(), 'on_hold_minutes' => 120]);
        // Te laat: 30 uur
        $this->ticket(['reported_at' => $start, 'completed_at' => $start->copy()->addHours(30), 'deadline_at' => $start->copy()->addDay()]);

        $r = $this->report(['source' => 'tickets', 'group' => 'time:month', 'measure' => 'lead', 'date' => 'completed', 'period' => ['preset' => 'last_12m']]);
        $this->assertCount(12, $r['rows'], 'Alle maanden, ook zonder gegevens');
        $month = collect($r['rows'])->firstWhere('key', $start->copy()->startOfMonth()->toDateString());
        $this->assertEquals(19.0, $month['total']); // (8 + 30) / 2
        $this->assertNull(collect($r['rows'])->last()['total'], 'Gemiddelde zonder gegevens is leeg, niet 0');

        $r = $this->report(['source' => 'tickets', 'group' => 'operator_group', 'measure' => 'on_time', 'date' => 'completed', 'period' => ['preset' => 'all']]);
        $this->assertEquals(50.0, $r['total']);
    }

    public function test_line_permissions_limit_the_data_and_reports_need_rights()
    {
        $this->ticket(['line' => 1]);
        $this->ticket(['line' => 2]);
        $first = User::factory()->create();
        $rights = PermissionGroup::create(['name' => 'Eerstelijn', 'permissions' => ['tickets.first_line' => ['read'], 'reports.reports' => ['read']]]);
        $this->desk->permissionGroups()->attach($rights);
        $this->desk->operators()->attach($first);

        $r = ReportEngine::run(ReportEngine::normalize(['source' => 'tickets', 'group' => 'line'], $first), $first);
        $this->assertSame(1, $r['total']);
        $this->assertSame(['tickets', 'time'], collect(ReportEngine::sourcesFor($first))->keys()->all());

        $nobody = User::factory()->create();
        $this->actingAs($nobody)->get('/rapportages')->assertForbidden();
        $this->actingAs($first)->get('/rapportages')->assertOk()->assertInertia(fn ($p) => $p->component('rapportages/index')->where('can.create', false));
        $this->actingAs($first)->post('/rapportages', ['name' => 'X', 'definition' => json_encode(['source' => 'tickets'])])->assertForbidden();
    }

    public function test_spent_time_per_organisation_operator_and_month()
    {
        $org = Organisation::create(['name' => 'Bakkerij De Korst']);
        $other = $this->fullRightsUser();
        $t = $this->ticket(['operator_group_id' => $this->desk->id, 'caller_organisation_id' => $org->id]);
        $t->actions()->create(['type' => 'action', 'body' => '', 'author_id' => $this->admin->id, 'time_spent_minutes' => 90, 'time_reason' => 'Installatie']);
        $t->actions()->create(['type' => 'action', 'body' => '', 'author_id' => $other->id, 'time_spent_minutes' => 30]);
        $t->actions()->create(['type' => 'action', 'body' => '<p>zonder tijd</p>', 'author_id' => $other->id]);

        $byOrg = $this->report(['source' => 'time', 'measure' => 'time_spent', 'group' => 'organisation', 'period' => ['preset' => 'this_year']]);
        $this->assertEquals(2.0, $byOrg['total']);
        $this->assertSame('Bakkerij De Korst', $byOrg['rows'][0]['label']);

        $byOperator = $this->report(['source' => 'time', 'measure' => 'time_spent', 'group' => 'operator', 'period' => ['preset' => 'this_year']]);
        $this->assertEqualsCanonicalizing([1.5, 0.5], array_map(fn ($r) => (float) $r['total'], $byOperator['rows']));

        $byMonth = $this->report(ReportCatalog::all()['bestede-tijd-per-maand']['definition']);
        $this->assertEquals(2.0, $byMonth['total']);

        $def = ['source' => 'time', 'measure' => 'time_spent', 'group' => 'organisation'];
        $csv = $this->get('/rapportages/exporteren?'.http_build_query(['definition' => $def, 'naam' => 'Bestede tijd']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Bakkerij De Korst', $csv);
    }

    public function test_tasks_source_counts_outcomes_overdue_and_time_and_hides_when_function_off()
    {
        $svc = app(TaskService::class);
        $mk = fn (array $d) => $svc->save(new Task, $d + ['subject' => 'Controle', 'start_at' => now()->subDays(2), 'end_at' => now()->subDay(),
            'operator_group_id' => $this->net->id, 'operator_id' => $this->admin->id], $this->admin);
        $done = $mk([]);
        $svc->save($done, ['outcome' => 'done', 'time_spent' => 90, 'action' => '<p>Gedaan</p>'], $this->admin);
        $anomaly = $mk([]);
        $svc->save($anomaly, ['outcome' => 'anomaly', 'outcome_reason' => 'Schijf vol'], $this->admin);
        $skipped = $mk([]);
        $svc->save($skipped, ['outcome' => 'skipped', 'outcome_reason' => 'Vakantie'], $this->admin);
        $mk([]);                                                                  // verlopen
        $mk(['start_at' => now()->addDay(), 'end_at' => now()->addDays(2)]);    // gepland

        $r = $this->report(ReportCatalog::all()['taken-uitgevoerd-per-behandelaar']['definition']);
        $this->assertSame(2, $r['total']);
        $this->assertEquals(['done' => 1, 'anomaly' => 1], array_filter($r['rows'][0]['values']));

        $r = $this->report(['source' => 'tasks', 'group' => 'outcome', 'date' => 'start', 'period' => ['preset' => 'all']]);
        $this->assertEqualsCanonicalizing(['Gereed' => 1, 'Afwijking' => 1, 'Overgeslagen' => 1, 'Niet afgerond' => 2], collect($r['rows'])->pluck('total', 'label')->all());

        $r = $this->report(ReportCatalog::all()['taken-verlopen-per-groep']['definition']);
        $this->assertSame(['Netwerk' => 1], collect($r['rows'])->pluck('total', 'label')->all());

        $r = $this->report(['source' => 'tasks', 'measure' => 'time_spent', 'group' => 'operator', 'date' => 'start', 'period' => ['preset' => 'all']]);
        $this->assertEquals(1.5, $r['total']);

        // Functie Taken uit: bron en standaardrapporten verdwijnen
        Setting::put('modules.enabled', ['tasks' => false]);
        Modules::flush();
        $this->get('/rapportages')->assertInertia(fn ($p) => $p->where('reports', fn ($reports) => collect($reports)->where('source', 'tasks')->isEmpty()));
        $this->get('/rapportages/standaard/taken-per-afronding')->assertNotFound();
    }

    public function test_every_standard_report_runs_and_pages_render()
    {
        $this->ticket(['operator_group_id' => $this->desk->id, 'completed_at' => now(), 'deadline_at' => now()->addDay()]);
        foreach (ReportCatalog::all() as $key => $r) {
            $this->get("/rapportages/standaard/{$key}")->assertOk()->assertInertia(fn ($p) => $p->component('rapportages/report')->has('result.rows'));
        }
        $this->get('/rapportages')->assertOk()->assertInertia(fn ($p) => $p->has('reports', count(ReportCatalog::all())));
        $this->get('/rapportages/nieuw?bron=changes')->assertOk()->assertInertia(fn ($p) => $p->where('definition.source', 'changes'));
    }

    public function test_save_share_run_details_and_export()
    {
        $t = $this->ticket(['operator_group_id' => $this->desk->id]);
        $def = json_encode(['source' => 'tickets', 'group' => 'operator_group', 'chart' => 'pie']);

        $this->post('/rapportages', ['name' => 'Per bak', 'definition' => $def, 'shared' => true])->assertRedirect();
        $report = Report::firstOrFail();
        $this->assertTrue($report->shared);
        $this->assertSame('pie', $report->definition['chart']);

        // Collega ziet het gedeelde rapport, maar mag het niet aanpassen zonder schrijfrecht
        $colleague = User::factory()->create();
        $rights = PermissionGroup::create(['name' => 'Lezen', 'permissions' => ['tickets.first_line' => ['read'], 'reports.reports' => ['read', 'create']]]);
        $this->desk->permissionGroups()->attach($rights);
        $this->desk->operators()->attach($colleague);
        $this->actingAs($colleague)->get("/rapportages/{$report->id}")->assertOk()->assertInertia(fn ($p) => $p->where('can.update', false));
        $this->actingAs($colleague)->put("/rapportages/{$report->id}", ['name' => 'Weg', 'definition' => $def])->assertForbidden();
        $this->actingAs($colleague)->delete("/rapportages/{$report->id}")->assertForbidden();

        $this->actingAs($this->admin);
        $this->postJson('/rapportages/uitvoeren', ['definition' => ['source' => 'tickets', 'group' => 'operator_group']])
            ->assertOk()->assertJsonPath('result.total', 1)->assertJsonPath('result.rows.0.label', 'Servicedesk');
        $this->getJson('/rapportages/opties?'.http_build_query(['definition' => json_encode(['source' => 'tickets']), 'dimensie' => 'operator_group']))
            ->assertOk()->assertJsonFragment(['value' => (string) $this->desk->id, 'label' => 'Servicedesk']);
        $this->get('/rapportages/details?'.http_build_query(['definition' => $def, 'g' => (string) $this->desk->id]))
            ->assertOk()->assertInertia(fn ($p) => $p->has('rows', 1)->where('rows.0.url', "/meldingen/{$t->id}")->where('context.0', 'Behandelaarsgroep: Servicedesk'));
        $csv = $this->get('/rapportages/exporteren?'.http_build_query(['definition' => $def, 'naam' => 'Per bak']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Servicedesk;1', $csv);

        $this->put("/rapportages/{$report->id}", ['name' => 'Per behandelaarsgroep', 'definition' => $def, 'shared' => false])->assertRedirect();
        $this->assertSame('Per behandelaarsgroep', $report->fresh()->name);
        $this->delete("/rapportages/{$report->id}")->assertRedirect('/rapportages');
        $this->assertSame(0, Report::count());
    }
}
