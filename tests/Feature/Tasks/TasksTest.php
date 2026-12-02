<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tenants\SeedDefaultLists;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\OperatorGroup;
use App\Models\Setting;
use App\Models\Task;
use App\Models\TaskSeries;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TaskSeriesService;
use App\Services\TaskService;
use App\Support\Modules;
use App\Support\Permissions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/**
 * Taken (operationele activiteiten) en takenreeksen: functie standaard uit, nummering, vooruit aanmaken (nooit dubbel,
 * einddatum vervroegen), afronden met reden, groepstaak Takenbehandelaar, startpagina en melding vanuit een taak.
 */
class TasksTest extends TestCase
{
    use InteractsWithTenant;

    private User $me;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        app(SeedDefaultLists::class)();
        Setting::put('modules.enabled', ['tasks' => true]);
        Modules::flush();
        $this->group = OperatorGroup::create(['name' => 'Systeembeheer', 'tasks' => ['second_line', 'tasks']]);
        $this->me = $this->fullRightsUser(['name' => 'Beheerder']);
        $this->me->forceFill(['tasks' => ['second_line', 'tasks']])->save();
        $this->me->operatorGroups()->attach($this->group);
        $this->actingAs($this->me);
    }

    private function task(array $extra = []): Task
    {
        return app(TaskService::class)->save(new Task, array_merge([
            'subject' => 'Back-up controleren', 'start_at' => now()->subHour(), 'end_at' => now()->addHour(),
            'operator_group_id' => $this->group->id, 'operator_id' => $this->me->id,
        ], $extra), $this->me);
    }

    private function series(array $extra = []): TaskSeries
    {
        return TaskSeries::create(array_merge([
            'subject' => 'Proxmox-updates {maand} {jaar}', 'frequency' => 'monthly', 'month_mode' => 'day', 'month_day' => 1,
            'time' => '08:00', 'start_date' => now()->toDateString(), 'duration_minutes' => 120,
            'operator_group_id' => $this->group->id,
        ], $extra));
    }

    public function test_tasks_function_is_off_by_default()
    {
        Setting::put('modules.enabled', []);
        Modules::flush();
        $this->assertFalse(Modules::enabled('tasks'));
        $this->get('/taken')->assertNotFound();
        $this->get('/taken/nieuw')->assertNotFound();
        $this->get('/takenreeksen')->assertNotFound();
        $this->assertArrayNotHasKey('tasks', Permissions::visibleCatalog());
    }

    public function test_numbering_follows_year_month_sequence_and_can_be_configured()
    {
        $a = $this->task();
        $b = $this->task();
        $prefix = 'T'.now()->format('ym').' ';
        $this->assertSame($prefix.'001', $a->number);
        $this->assertSame($prefix.'002', $b->number);

        Setting::put('tasks.numbering', ['format' => 'OA{YYYY}-{####}', 'reset' => 'yearly']);
        $this->assertSame('OA'.now()->format('Y').'-0001', $this->task()->number);
        $this->get('/instellingen/taken-nummering')->assertOk();
    }

    public function test_card_opens_and_saves_action_with_time()
    {
        $this->get('/taken/nieuw')->assertOk()->assertInertia(fn ($p) => $p->component('taken/card')->where('values.operator_id', $this->me->id));
        $this->post('/taken', ['subject' => 'Printer onderhoud', 'start_at' => now()->format('Y-m-d H:i'), 'end_at' => now()->addHour()->format('Y-m-d H:i'),
            'operator_group_id' => $this->group->id])->assertRedirect();
        $task = Task::query()->where('subject', 'Printer onderhoud')->sole();
        $this->put("/taken/{$task->id}", ['subject' => 'Printer onderhoud', 'operator_group_id' => $this->group->id,
            'action' => '<p>Toner vervangen</p>', 'time_spent' => 25])->assertSessionHasNoErrors();
        $this->assertSame(25, $task->fresh()->timeSpent());
        $this->get("/taken/{$task->id}")->assertOk()->assertInertia(fn ($p) => $p->where('task.time_total', 25));
        $this->get('/taken?status=alle&van=alle')->assertOk()->assertInertia(fn ($p) => $p->has('rows', 1));
    }

    public function test_complete_as_done_skipped_or_anomaly_with_reason()
    {
        $task = $this->task();
        $base = ['subject' => $task->subject, 'operator_group_id' => $this->group->id, 'operator_id' => $this->me->id];

        // Overgeslagen en Afwijking: reden standaard verplicht
        $this->put("/taken/{$task->id}", $base + ['outcome' => 'skipped'])->assertSessionHasErrors('outcome_reason');
        $this->assertNull($task->fresh()->outcome);
        $this->put("/taken/{$task->id}", $base + ['outcome' => 'anomaly', 'outcome_reason' => 'Schijf bijna vol'])->assertSessionHasNoErrors();
        $task->refresh();
        $this->assertSame('anomaly', $task->outcome);
        $this->assertSame('Schijf bijna vol', $task->outcome_reason);
        $this->assertNotNull($task->completed_at);
        $this->assertTrue($task->cardActions()->where('type', 'system')->where('body', 'like', 'Afwijking: Schijf bijna vol%')->exists());

        // Heropenen en Gereed (reden niet verplicht)
        $this->put("/taken/{$task->id}", $base + ['outcome' => null])->assertSessionHasNoErrors();
        $this->assertNull($task->fresh()->completed_at);
        $this->put("/taken/{$task->id}", $base + ['outcome' => 'done'])->assertSessionHasNoErrors();
        $this->assertSame('done', $task->fresh()->outcome);

        // Instelling: reden ook bij Gereed verplicht
        Setting::put('tasks.settings', ['reason_done' => true]);
        $other = $this->task();
        $this->put("/taken/{$other->id}", $base + ['outcome' => 'done'])->assertSessionHasErrors('outcome_reason');
    }

    public function test_only_task_operator_groups_and_operators_can_be_chosen()
    {
        $tickets = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $other = User::factory()->create(['name' => 'Alleen meldingen', 'tasks' => ['first_line']]);
        $this->post('/taken', ['subject' => 'x', 'operator_group_id' => $tickets->id])->assertSessionHasErrors('operator_group_id');
        $this->post('/taken', ['subject' => 'x', 'operator_id' => $other->id])->assertSessionHasErrors('operator_id');
        $this->get('/taken/nieuw')->assertInertia(fn ($p) => $p->has('options.groups', 1)->where('options.groups.0.label', 'Systeembeheer'));
    }

    public function test_series_creates_one_year_ahead_never_twice_and_end_date_removes_future_tasks()
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00', config('app.timezone')));
        $series = $this->series(['start_date' => '2026-11-01']);
        $svc = app(TaskSeriesService::class);

        // In voorbereiding: nog niets
        $this->assertSame(0, $svc->generate($series));
        $this->post("/takenreeksen/{$series->id}/activeren")->assertRedirect();
        $series->refresh();
        $this->assertNotNull($series->activated_at);
        // 1 december 2026 t/m 1 november 2027 (een jaar vooruit, niet terug in de tijd)
        $this->assertSame(12, $series->tasks()->count());
        $first = $series->tasks()->orderBy('start_at')->first();
        $this->assertSame('2026-12-01 08:00', $first->start_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-01 10:00', $first->end_at->format('Y-m-d H:i'));
        $this->assertSame('Proxmox-updates december 2026', $first->subject);

        // Nog een keer (scheduler) en activeren opnieuw: geen dubbele taken
        $this->assertSame(0, $svc->runAll());
        $svc->activate($series->fresh(), $this->me);
        $this->assertSame(12, $series->tasks()->count());
        $this->assertSame(12, $series->tasks()->distinct()->count('occurrence_at'));

        // Een maand later schuift de horizon één taak op
        $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00', config('app.timezone')));
        $this->assertSame(1, $svc->runAll());
        $this->assertSame(13, $series->tasks()->count());

        // Een afgeronde toekomstige taak blijft altijd staan, ook als het patroon verandert
        $kept = $series->tasks()->where('occurrence_at', '2027-02-01 08:00:00')->sole();
        $kept->forceFill(['outcome' => 'skipped', 'outcome_reason' => 'Geen updates', 'completed_at' => now()])->save();

        // Actieve reeks blijft bewerkbaar: eerst vragen hoeveel taken veranderen
        $form = array_merge($this->seriesForm($series), ['subject' => 'Updates {maand}', 'month_day' => 15]);
        $this->postJson("/takenreeksen/{$series->id}/voorbeeld", $form)->assertOk()->assertJson(['count' => 11])
            ->assertJsonPath('message', fn ($m) => str_contains($m, '11 toekomstige taken') && str_contains($m, 'opnieuw ingepland'));
        $this->get("/takenreeksen/{$series->id}")->assertInertia(fn ($p) => $p->where('record.saveCheck', "/takenreeksen/{$series->id}/voorbeeld"));

        // Patroon gewijzigd: toekomstige taken opnieuw ingepland op de 15e, afgeronde en begonnen taken blijven
        $this->put("/takenreeksen/{$series->id}", $form)->assertSessionHasNoErrors();
        $this->assertSame(15, (int) $series->fresh()->month_day);
        $this->assertTrue($series->tasks()->whereKey($first->id)->exists());
        $this->assertTrue($series->tasks()->whereKey($kept->id)->exists());
        $future = $series->tasks()->where('start_at', '>', now())->whereNull('outcome')->orderBy('start_at')->get();
        $this->assertSame('2027-01-15 08:00', $future->first()->start_at->format('Y-m-d H:i'));
        $this->assertSame('Updates januari', $future->first()->subject);
        $this->assertSame(12, $future->count()); // 15 januari t/m 15 december 2027
        $this->assertSame(0, $svc->runAll());

        // Alleen het sjabloon gewijzigd: bestaande toekomstige taken bijgewerkt (zelfde nummers), niet opnieuw aangemaakt
        $ids = $future->pluck('id')->sort()->values()->all();
        $other = OperatorGroup::create(['name' => 'Netwerkbeheer', 'tasks' => ['tasks']]);
        $form = array_merge($this->seriesForm($series), ['operator_group_id' => $other->id, 'duration_minutes' => 30]);
        $this->postJson("/takenreeksen/{$series->id}/voorbeeld", $form)->assertJson(['count' => 12])
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'bijgewerkt'));
        $this->put("/takenreeksen/{$series->id}", $form)->assertSessionHasNoErrors();
        $after = $series->tasks()->where('start_at', '>', now())->whereNull('outcome')->get();
        $this->assertSame($ids, $after->pluck('id')->sort()->values()->all());
        $this->assertTrue($after->every(fn ($t) => $t->operator_group_id === $other->id && $t->start_at->diffInMinutes($t->end_at) == 30));
        $this->assertSame(Task::query()->find($first->id)->operator_group_id, $this->group->id);
        $this->postJson("/takenreeksen/{$series->id}/voorbeeld", $this->seriesForm($series))->assertJson(['message' => null]);

        // Einddatum op vandaag: toekomstige, nog niet gestarte taken verdwijnen; afgeronde blijven
        $this->put("/takenreeksen/{$series->id}", array_merge($this->seriesForm($series), ['end_date' => now()->toDateString()]))->assertSessionHasNoErrors();
        // Over: de taak van 1 december (al begonnen) en de afgeronde taak
        $this->assertEqualsCanonicalizing([$first->id, $kept->id], $series->tasks()->pluck('id')->all());
        $this->assertSame(0, $svc->runAll());
    }

    public function test_plan_ahead_period_is_configurable_and_series_from_task_takes_it_over()
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00', config('app.timezone')));
        Setting::put('tasks.settings', ['plan_ahead_months' => 3]);
        $task = $this->task(['subject' => 'Back-up testen', 'start_at' => '2026-12-07 09:00', 'end_at' => '2026-12-07 10:00']);

        $this->get("/takenreeksen/nieuw?taak={$task->id}")->assertOk()
            ->assertInertia(fn ($p) => $p->where('values.subject', 'Back-up testen')->where('values.time', '09:00')->where('values._from_task', $task->id));
        $this->post('/takenreeksen', ['subject' => 'Back-up testen', 'frequency' => 'weekly', 'weekdays' => ['1'], 'time' => '09:00',
            'start_date' => '2026-12-07', 'duration_minutes' => 60, '_from_task' => $task->id])->assertRedirect();
        $series = TaskSeries::query()->sole();
        $this->assertSame($series->id, $task->fresh()->task_series_id);

        app(TaskSeriesService::class)->activate($series, $this->me);
        // Elke maandag van 7 december 2026 tot en met 28 februari 2027; 7 december bestond al (de oorspronkelijke taak)
        $this->assertSame(12, $series->tasks()->count());
        $this->assertSame(1, $series->tasks()->where('occurrence_at', '2026-12-07 09:00:00')->count());
    }

    public function test_dashboard_counts_per_group_only_when_start_date_reached()
    {
        $this->task();                                                    // mij, begonnen
        $this->task(['operator_id' => null]);                             // groep, niet toegewezen
        $this->task(['start_at' => now()->addDay(), 'end_at' => now()->addDays(2)]); // nog niet aan de beurt
        $this->task(['operator_id' => null])->forceFill(['outcome' => 'done'])->save(); // afgerond

        $this->get('/dashboard')->assertOk()->assertInertia(fn ($p) => $p
            ->where('myTasks.0.name', 'Systeembeheer')
            ->where('myTasks.0.rows.0.label', 'Tweedelijns meldingen')
            ->where('myTasks.0.rows.1.key', '/taken')
            ->where('myTasks.0.rows.1.counts', ['mine' => 1, 'group' => 1])
            ->where('myTasks.0.rows.1.mineUrl', "/taken?bak={$this->group->id}&van=mij&status=te-doen"));
        $this->get("/taken?bak={$this->group->id}&van=niet-toegewezen&status=te-doen")->assertInertia(fn ($p) => $p->has('rows', 1));

        // Ook groepen waar ik geen lid van ben (eigen groepen eerst); groepen zonder bak niet
        OperatorGroup::create(['name' => 'Applicatiebeheer', 'tasks' => ['problems', 'tasks']]);
        OperatorGroup::create(['name' => 'Accountmanagers', 'tasks' => ['account_manager']]);
        $this->get('/dashboard')->assertInertia(fn ($p) => $p->has('myTasks', 2)->where('myTasks.1.name', 'Applicatiebeheer')
            ->where('myTasks.1.rows.0.label', 'Problemen')->where('myTasks.1.rows.1.label', 'Taken'));

        // Groep zonder groepstaak Takenbehandelaar: geen rij Taken
        $this->group->forceFill(['tasks' => ['second_line']])->save();
        $this->get('/dashboard')->assertInertia(fn ($p) => $p->has('myTasks.0.rows', 1));
    }

    public function test_settings_and_series_pages_open()
    {
        $this->get('/takenreeksen/nieuw?subject=Back-up&start_date=2026-12-08&time=09:30&duration_minutes=45')->assertOk()
            ->assertInertia(fn ($p) => $p->where('values.subject', 'Back-up')->where('values.time', '09:30')->where('values.month_day', 8)->where('values.weekdays', ['2']));
        $this->get('/instellingen/taken-algemeen')->assertOk();
        $this->get('/instellingen/opzoeklijst-task-types')->assertOk();
        $series = $this->series();
        $this->get('/takenreeksen')->assertOk()->assertInertia(fn ($p) => $p->has('rows', 1)->where('rows.0.cells.state', 'In voorbereiding'));
        $this->get("/takenreeksen/{$series->id}")->assertOk()->assertInertia(fn ($p) => $p->where('record.actions.0.label', 'Activeren'));
        $this->get('/modules')->assertOk();
    }

    public function test_ticket_from_task_is_linked_and_task_shows_on_asset_events()
    {
        $type = AssetType::create(['name' => 'Server']);
        $asset = Asset::create(['asset_type_id' => $type->id, 'number' => 'SRV-01', 'data' => []]);
        $task = $this->task();
        $this->post("/taken/{$task->id}/objecten", ['ids' => [$asset->id]])->assertRedirect();

        $this->get("/meldingen/nieuw?lijn=2&taak={$task->id}")->assertOk()
            ->assertInertia(fn ($p) => $p->where('values._task', $task->id)->where('values.subject', $task->subject));
        $this->assertSame([], $task->linkedIds(Ticket::class));

        $this->get("/assets/{$asset->id}")->assertOk()->assertInertia(fn ($p) => $p->where('asset.cases.0.kind', 'Taak'));
        $this->assertTrue(DB::table('asset_links')->where('linkable_type', $task->getMorphClass())->exists());
    }

    private function seriesForm(TaskSeries $s): array
    {
        $s->refresh();

        return ['subject' => $s->subject, 'frequency' => $s->frequency, 'month_mode' => $s->month_mode, 'month_day' => $s->month_day,
            'time' => $s->time, 'start_date' => $s->start_date->format('Y-m-d'), 'end_date' => $s->end_date?->format('Y-m-d'),
            'duration_minutes' => $s->duration_minutes, 'operator_group_id' => $s->operator_group_id, 'month_week' => (string) $s->month_week,
            'month_weekday' => (string) $s->month_weekday, 'weekdays' => array_map('strval', $s->weekdays ?? [])];
    }
}
