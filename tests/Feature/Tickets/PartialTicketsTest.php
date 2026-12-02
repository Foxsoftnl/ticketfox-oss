<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\OperatorNotification;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Resources\TicketResource;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class PartialTicketsTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    private OperatorGroup $wp;

    private User $owner;

    private Person $caller;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line']]);
        $this->wp = OperatorGroup::create(['name' => 'Werkplekbeheer', 'tasks' => ['second_line']]);
        $this->owner = $this->fullRightsUser();
        $this->owner->operatorGroups()->attach([$this->group->id, $this->wp->id]);
        $this->actingAs($this->owner);
        $this->caller = Person::create(['last_name' => 'Jansen', 'number' => 'K1']);
    }

    private function lv(string $name): int
    {
        return LookupValue::where('name', $name)->value('id');
    }

    private function ticket(array $extra = []): Ticket
    {
        $this->post('/meldingen', array_merge([
            'line' => 2, 'caller_id' => $this->caller->id, 'subject' => 'Nieuwe medewerker', 'ticket_type_id' => $this->lv('Storing'),
            'category_id' => Category::where('name', 'Hardware')->value('id'), 'impact_id' => $this->lv('Team'), 'urgency_id' => $this->lv('Laag'),
            'operator_group_id' => $this->group->id, 'operator_id' => $this->owner->id, 'request' => '<p>Indienst</p>',
        ], $extra))->assertSessionHasNoErrors()->assertRedirect();

        return Ticket::latest('id')->firstOrFail();
    }

    public function test_partials_are_numbered_under_the_main_ticket_and_report_back()
    {
        $main = $this->ticket();
        $this->get("/meldingen/nieuw?deel={$main->id}")->assertInertia(fn (Assert $p) => $p
            ->where('values.parent_ticket_id', $main->id)->where('values.caller_id', $this->caller->id)->where('values.line', 2)
            ->where('values.reserved_number', null));
        // Via Aanmaken → Melding → Deelmelding: alleen de gekozen onderdelen (hier: aanmelder)
        $this->get("/meldingen/nieuw?lijn=2&kopie={$main->id}&mee=aanmelder&deel={$main->id}")->assertInertia(fn (Assert $p) => $p
            ->where('values.parent_ticket_id', $main->id)->where('values.caller_id', $this->caller->id)->where('values.subject', '')->missing('values.category_id'));

        $a = $this->ticket(['parent_ticket_id' => $main->id, 'subject' => 'Laptop klaarzetten', 'operator_group_id' => $this->wp->id, 'operator_id' => null]);
        $b = $this->ticket(['parent_ticket_id' => $main->id, 'subject' => 'Account aanmaken', 'operator_group_id' => $this->wp->id, 'operator_id' => null]);
        $this->assertSame(["{$main->number}-1", "{$main->number}-2"], [$a->number, $b->number]);
        $this->assertSame(2, $a->line);
        $this->assertTrue($main->actions()->where('type', 'system')->where('body', 'like', "Deelmelding {$a->number} aangemaakt%")->exists());

        $card = $this->get("/meldingen/{$main->id}")->viewData('page')['props']['ticket'];
        $this->assertSame([$a->id, $b->id], array_column($card['partials'], 'id'));
        $this->assertSame($main->id, $this->get("/meldingen/{$a->id}")->viewData('page')['props']['ticket']['parent']['id']);

        // Eerste gereed: alleen een regel; laatste gereed: ook notificatie aan de behandelaar van de hoofdmelding
        $done = fn (Ticket $t) => $this->put("/meldingen/{$t->id}", ['line' => 2, 'caller_id' => $t->caller_id, 'subject' => $t->subject, 'ticket_type_id' => $t->ticket_type_id,
            'category_id' => $t->category_id, 'impact_id' => $t->impact_id, 'urgency_id' => $t->urgency_id, 'operator_group_id' => $t->operator_group_id,
            'completed' => true, 'action' => '<p>Klaar</p>'])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($other = $this->fullRightsUser());
        $other->operatorGroups()->attach($this->wp);
        $done($a);
        $this->assertSame(0, OperatorNotification::where('user_id', $this->owner->id)->where('title', 'like', 'Alle deelmeldingen%')->count());
        $done($b);
        $this->assertSame(1, OperatorNotification::where('user_id', $this->owner->id)->where('title', "Alle deelmeldingen van {$main->number} zijn gereed")->count());

        // Overzicht: filter Deelmeldingen
        $this->actingAs($this->owner);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], Ticket::query()->tap(fn ($q) => (new TicketResource)->applyFilters($q, ['soort' => 'deelmeldingen', 'status' => 'alle']))->pluck('id')->all());
    }

    public function test_partials_only_under_second_line_and_use_default_duration()
    {
        $first = $this->ticket(['line' => 1]);
        $this->get("/meldingen/nieuw?deel={$first->id}")->assertStatus(422);
        $this->post('/meldingen', ['line' => 2, 'caller_id' => $this->caller->id, 'subject' => 'X', 'parent_ticket_id' => $first->id,
            'ticket_type_id' => $this->lv('Storing'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => $this->lv('Team'), 'urgency_id' => $this->lv('Laag'),
            'operator_group_id' => $this->wp->id, 'request' => '<p>x</p>'])->assertSessionHasErrors('parent_ticket_id');

        $duration = LookupValue::query()->list('durations')->value('id');
        Setting::put('tickets.partials', ['duration_id' => (string) $duration]);
        $main = $this->ticket();
        $p = $this->ticket(['parent_ticket_id' => $main->id, 'operator_group_id' => $this->wp->id, 'operator_id' => null]);
        $this->assertSame($duration, $p->duration_id);
        $this->assertNotNull($p->deadline_at);

        // Een deelmelding kan zelf geen deelmeldingen hebben
        $this->get("/meldingen/nieuw?deel={$p->id}")->assertStatus(422);
    }

    public function test_setting_allows_partials_under_first_line_tickets()
    {
        $first = $this->ticket(['line' => 1]);
        Setting::put('tickets.partials', ['allow_first_line' => true]);
        $this->get("/meldingen/nieuw?deel={$first->id}")->assertOk();
        $p = $this->ticket(['parent_ticket_id' => $first->id, 'operator_group_id' => $this->wp->id, 'operator_id' => null]);
        $this->assertSame("{$first->number}-1", $p->number);
        $this->assertSame(2, $p->line, 'Deelmelding zelf is altijd tweedelijns');
        $this->assertSame([$p->id], array_column($this->get("/meldingen/{$first->id}")->viewData('page')['props']['ticket']['partials'], 'id'));
    }
}
