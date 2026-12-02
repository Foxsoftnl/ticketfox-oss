<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TaskService;
use App\Services\TicketService;
use App\Support\Modules;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Taken in TicketFox Mobiel: per weergave meldingen, taken of beide; taak openen, actie toevoegen en afronden met reden. */
class MobileTasksTest extends TestCase
{
    use InteractsWithTenant;

    private User $me;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        Setting::put('modules.enabled', ['tasks' => true]);
        Modules::flush();
        $this->group = OperatorGroup::create(['name' => 'Beheer', 'tasks' => ['first_line', 'second_line', 'tasks']]);
        $this->me = $this->fullRightsUser(['name' => 'Monteur']);
        $this->me->forceFill(['tasks' => ['first_line', 'second_line', 'tasks']])->save();
        $this->me->operatorGroups()->attach($this->group);
        $this->actingAs($this->me);
        Setting::put('mobile.settings', ['device_choice' => false]);
    }

    private function task(array $extra = []): Task
    {
        return app(TaskService::class)->save(new Task, array_merge([
            'subject' => 'Proxmox-updates', 'start_at' => now()->subHour(), 'end_at' => now()->addHour(),
            'operator_group_id' => $this->group->id, 'operator_id' => $this->me->id,
        ], $extra), $this->me);
    }

    private function ticket(): Ticket
    {
        return app(TicketService::class)->save(new Ticket, [
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => uniqid()])->id, 'subject' => 'Printer stuk',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $this->group->id, 'operator_id' => $this->me->id,
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id'),
        ], $this->me);
    }

    public function test_view_chooses_tickets_tasks_or_both()
    {
        $ticket = $this->ticket();
        $task = $this->task();
        // Nog niet begonnen: telt pas mee als de begindatum bereikt is
        $this->task(['start_at' => now()->addDays(3), 'end_at' => now()->addDays(3)->addHour()]);

        $items = fn (string $view) => collect($this->get('/m?weergave='.$view)->assertOk()->viewData('page')['props']['items'])
            ->map(fn ($i) => ($i['kind'] ?? 'ticket').':'.$i['id'])->sort()->values()->all();

        // Standaard: alleen meldingen (er verandert niets)
        $this->assertSame(['ticket:'.$ticket->id], $items('mijn'));

        $this->post('/m/weergaven', ['id' => 'mijn', 'name' => 'Mijn taken', 'wie' => 'mijn', 'toon' => 'taken'])->assertRedirect();
        $this->assertSame('taken', collect($this->me->fresh()->preference('mobile_views'))->firstWhere('id', 'mijn')['toon']);
        $this->assertSame(['task:'.$task->id], $items('mijn'));

        $this->post('/m/weergaven', ['id' => 'mijn', 'name' => 'Alles', 'wie' => 'mijn', 'toon' => 'beide'])->assertRedirect();
        $this->assertSame(['task:'.$task->id, 'ticket:'.$ticket->id], $items('mijn'));

        // Functie Taken uit: geen keuze en weer alleen meldingen
        Setting::put('modules.enabled', ['tasks' => false]);
        Modules::flush();
        $props = $this->get('/m?weergave=mijn')->assertOk()->viewData('page')['props'];
        $this->assertNull($props['shows']);
        $this->assertSame([$ticket->id], collect($props['items'])->pluck('id')->all());
    }

    public function test_open_task_add_action_and_complete_with_reason()
    {
        $task = $this->task();
        $this->get('/m/taken/'.$task->id)->assertOk()->assertInertia(fn ($p) => $p->component('mobiel/taak')->where('task.number', $task->number));

        $this->post('/m/taken/'.$task->id, ['action' => '<p>Updates gedraaid</p>', 'time_spent' => 20])->assertRedirect();
        $this->assertSame(20, $task->fresh()->timeSpent());

        // Overgeslagen zonder reden: reden verplicht (standaardinstelling)
        $this->post('/m/taken/'.$task->id, ['outcome' => 'skipped'])->assertSessionHasErrors('outcome_reason');
        $this->assertNull($task->fresh()->outcome);

        $this->post('/m/taken/'.$task->id, ['outcome' => 'done', 'outcome_reason' => 'Alles bijgewerkt'])->assertRedirect();
        $this->assertSame('done', $task->fresh()->outcome);
        $this->assertSame('Alles bijgewerkt', $task->fresh()->outcome_reason);

        // Heropenen
        $this->post('/m/taken/'.$task->id, ['outcome' => null])->assertRedirect();
        $this->assertNull($task->fresh()->outcome);
    }

    public function test_task_pages_are_not_found_when_tasks_are_off()
    {
        $task = $this->task();
        Setting::put('modules.enabled', ['tasks' => false]);
        Modules::flush();
        $this->get('/m/taken/'.$task->id)->assertNotFound();
        $this->post('/m/taken/'.$task->id, ['action' => '<p>x</p>'])->assertNotFound();
    }
}
