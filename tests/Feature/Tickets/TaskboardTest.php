<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class TaskboardTest extends TestCase
{
    use InteractsWithTenant;

    private User $me;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $this->me = $this->fullRightsUser(['name' => 'Ik']);
        $this->group->operators()->attach($this->me);
    }

    private function ticket(array $extra): Ticket
    {
        return app(TicketService::class)->save(new Ticket, $extra + [
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => uniqid()])->id, 'subject' => 'Printer',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $this->group->id,
        ], $this->me);
    }

    public function test_default_filter_shows_mine_and_my_groups_and_filters_work()
    {
        $mine = $this->ticket(['subject' => 'Van mij', 'operator_id' => $this->me->id, 'deadline_manual' => true, 'deadline_at' => now()->subDay()->toDateTimeString()]);
        $groupTicket = $this->ticket(['subject' => 'Van de bak', 'deadline_manual' => true, 'deadline_at' => null]);
        $other = OperatorGroup::create(['name' => 'Anders', 'tasks' => ['first_line']]);
        $this->ticket(['subject' => 'Andere bak', 'operator_group_id' => $other->id]);

        $rows = fn ($q = []) => collect($this->actingAs($this->me)->get('/takenbord?'.http_build_query($q))->assertOk()->viewData('page')['props']['rows'])->pluck('subject')->sort()->values()->all();

        $this->assertSame(['Van de bak', 'Van mij'], $rows());
        $this->assertSame(['Van mij'], $rows(['f' => ['assigned' => ['me'], 'due' => ['overdue'], 'open' => 1]]));
        $this->assertSame(['Van de bak'], $rows(['f' => ['assigned' => ['me', 'groups'], 'due' => ['none'], 'open' => 1]]));

        $this->post("/meldingen/{$groupTicket->id}/bladwijzer");
        $this->assertSame(['Van de bak'], $rows(['opgeslagen' => 'bookmarks']));
    }

    public function test_saved_filters_and_preview()
    {
        $t = $this->ticket(['operator_id' => $this->me->id, 'action' => '<p>Graag snel</p>']);
        $this->actingAs($this->me)->post('/takenbord/filters', ['name' => 'Alleen ik', 'f' => ['assigned' => ['me'], 'due' => ['none'], 'open' => 1]])->assertRedirect();
        $saved = $this->me->fresh()->preference('taskboard.saved');
        $this->assertSame('Alleen ik', $saved[0]['name']);

        $this->getJson("/takenbord/{$t->id}/voorbeeld")->assertOk()->assertJsonPath('number', $t->number);
        $this->delete("/takenbord/filters/{$saved[0]['id']}");
        $this->assertSame([], $this->me->fresh()->preference('taskboard.saved'));
    }
}
