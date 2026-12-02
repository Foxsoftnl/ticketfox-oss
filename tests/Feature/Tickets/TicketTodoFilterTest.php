<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\OperatorGroup;
use App\Models\Ticket;
use App\Models\User;
use App\Resources\TicketResource;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class TicketTodoFilterTest extends TestCase
{
    use InteractsWithTenant;

    public function test_assignment_variants_match_todo_lists()
    {
        app(SeedTicketDefaults::class)();
        $me = $this->fullRightsUser();
        $colleague = User::factory()->create();
        $mine = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $other = OperatorGroup::create(['name' => 'Netwerk', 'tasks' => ['first_line']]);
        $me->operatorGroups()->attach($mine);
        $this->actingAs($me);

        $make = fn (string $subject, ?int $group, ?int $operator) => Ticket::query()->forceCreate([
            'number' => uniqid(), 'line' => 1, 'subject' => $subject, 'operator_group_id' => $group, 'operator_id' => $operator,
        ])->subject;
        $make('eigen', $mine->id, $me->id);
        $make('groep', $mine->id, null);
        $make('collega', $mine->id, $colleague->id);
        $make('niemand', null, null);
        $make('ander', $other->id, null);

        $expect = [
            'mij' => ['eigen'],
            'groepen' => ['groep'],
            'eigen-groepen' => ['eigen', 'groep'],
            'mijn-bakken' => ['collega', 'eigen', 'groep'],
            'niet-toegewezen' => ['niemand'],
            'eigen-groepen-niet' => ['eigen', 'groep', 'niemand'],
            'mijn-bakken-niet' => ['collega', 'eigen', 'groep', 'niemand'],
            'alle' => ['ander', 'collega', 'eigen', 'groep', 'niemand'],
        ];
        foreach ($expect as $van => $subjects) {
            $q = Ticket::query();
            (new TicketResource)->applyFilters($q, ['van' => $van, 'status' => 'alle']);
            $this->assertSame($subjects, $q->orderBy('subject')->pluck('subject')->all(), $van);
        }

        // To do-knoppen in de zijbalk zijn toegestaan
        $this->patch('/settings/preferences', ['rail' => ['todo_first_eigen_groepen_niet', 'tickets_all', 'new_news'], 'rail_expanded' => false, 'shortcuts' => []])
            ->assertSessionHasNoErrors();
        $this->assertSame(['todo_first_eigen_groepen_niet', 'tickets_all', 'new_news'], $me->fresh()->preference('rail'));
    }
}
