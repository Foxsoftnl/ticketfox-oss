<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\Change;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\OperatorNotification;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\SettingsSchema;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use InteractsWithTenant;

    private User $piet;

    private User $sam;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        app(SeedTicketDefaults::class)();
        $this->piet = $this->fullRightsUser(['name' => 'Piet']);
        $this->sam = $this->fullRightsUser(['name' => 'Sam']);
        $group->operators()->attach([$this->piet->id, $this->sam->id]);

        $this->ticket = app(TicketService::class)->save(new Ticket, [
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => '1'])->id, 'subject' => 'Printer',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::where('name', 'Team')->value('id'), 'urgency_id' => LookupValue::where('name', 'Laag')->value('id'),
            'operator_group_id' => $group->id,
        ], $this->piet);
    }

    public function test_assignment_and_update_by_someone_else_notify_the_operator()
    {
        app(TicketService::class)->save($this->ticket, ['line' => 1, 'operator_id' => $this->sam->id], $this->piet);
        $this->assertSame('assigned', OperatorNotification::where('user_id', $this->sam->id)->sole()->type);

        app(TicketService::class)->save($this->ticket->fresh(), ['line' => 1, 'action' => '<p>Klant belde opnieuw</p>'], $this->piet);
        $this->assertSame(2, OperatorNotification::where('user_id', $this->sam->id)->count());
        $this->assertStringContainsString('Klant belde opnieuw', OperatorNotification::where('type', 'action')->sole()->body);
    }

    public function test_previous_operator_is_notified_when_someone_else_takes_the_ticket_away()
    {
        $kees = $this->fullRightsUser(['name' => 'Kees']);
        app(TicketService::class)->save($this->ticket, ['line' => 1, 'operator_id' => $this->sam->id], $this->sam);
        app(TicketService::class)->save($this->ticket->fresh(), ['line' => 1, 'operator_id' => null], $kees);

        $n = OperatorNotification::where('user_id', $this->sam->id)->sole();
        $this->assertSame('unassigned', $n->type);
        $this->assertSame('Kees heeft een melding van je naam gehaald', $n->title);
        $this->assertStringContainsString('naar Servicedesk', $n->body);

        // Naar iemand anders overgezet: oude én nieuwe behandelaar krijgen bericht
        app(TicketService::class)->save($this->ticket->fresh(), ['line' => 1, 'operator_id' => $this->sam->id], $this->sam);
        app(TicketService::class)->save($this->ticket->fresh(), ['line' => 1, 'operator_id' => $this->piet->id], $kees);
        $this->assertStringContainsString('naar Piet', OperatorNotification::where('user_id', $this->sam->id)->latest('id')->first()->body);
        $this->assertSame('assigned', OperatorNotification::where('user_id', $this->piet->id)->latest('id')->first()->type);
    }

    public function test_own_changes_do_not_notify_and_preferences_are_respected()
    {
        app(TicketService::class)->save($this->ticket, ['line' => 1, 'operator_id' => $this->sam->id], $this->sam);
        $this->assertSame(0, OperatorNotification::count());

        $this->actingAs($this->sam)->putJson('/notificaties/instellingen', ['assigned' => false])->assertOk();
        app(TicketService::class)->save($this->ticket->fresh(), ['line' => 1, 'operator_id' => $this->piet->id], $this->sam);
        app(TicketService::class)->save($this->ticket->fresh(), ['line' => 1, 'operator_id' => $this->sam->id], $this->piet);
        $this->assertSame(0, OperatorNotification::where('user_id', $this->sam->id)->count());
    }

    public function test_panel_endpoints_only_touch_own_notifications()
    {
        app(TicketService::class)->save($this->ticket, ['line' => 1, 'operator_id' => $this->sam->id], $this->piet);
        $n = OperatorNotification::sole();

        $this->actingAs($this->piet)->postJson("/notificaties/{$n->id}/gelezen")->assertNotFound();
        $this->actingAs($this->sam)->getJson('/notificaties')->assertJsonPath('unread', 1)->assertJsonPath('items.0.url', "/meldingen/{$this->ticket->id}");
        $this->actingAs($this->sam)->postJson('/notificaties/alles-gelezen')->assertOk();
        $this->actingAs($this->sam)->getJson('/notificaties')->assertJsonPath('unread', 0);

        // Eén notificatie wissen: alleen je eigen
        $this->actingAs($this->piet)->deleteJson("/notificaties/{$n->id}")->assertNotFound();
        $this->actingAs($this->sam)->deleteJson("/notificaties/{$n->id}")->assertOk();
        $this->assertModelMissing($n);
    }

    public function test_mentioning_an_operator_notifies_and_persons_only_highlight()
    {
        $person = Person::create(['last_name' => 'Bakker', 'number' => 'K12345']);
        $html = '<p>Kijk even <span data-type="mention" data-id="u:'.$this->sam->id.'" data-label="Sam">@Sam</span> en '
            .'<span data-type="mention" data-id="p:'.$person->id.'" data-label="Bakker">@Bakker</span>, mail naar a@b.nl, klant K12345</p>';

        app(TicketService::class)->save($this->ticket->fresh(), ['line' => 1, 'action' => $html], $this->piet);

        $n = OperatorNotification::where('user_id', $this->sam->id)->where('type', 'mention')->sole();
        $this->assertStringContainsString('getagd', $n->title);
        $body = $this->ticket->actions()->where('type', 'action')->latest('id')->value('body');
        $this->assertStringContainsString('data-id="u:'.$this->sam->id.'"', $body, 'Vermelding blijft na filteren bestaan');

        // Automatische koppeling van bekende nummers
        $links = $this->actingAs($this->piet)->get("/meldingen/{$this->ticket->id}")->viewData('page')['props']['ticket']['links'];
        $this->assertSame('/personen/'.$person->id, ((array) $links)['K12345'] ?? null);

        // Tagbare namen
        $this->getJson('/tagbaar?q=Sam')->assertOk()->assertJsonFragment(['id' => 'u:'.$this->sam->id, 'kind' => 'operator']);

        // Op personeelsnummer: label wordt de naam
        $this->sam->update(['person_id' => Person::create(['last_name' => 'Vos', 'first_name' => 'Sam', 'number' => '0000001'])->id]);
        $this->getJson('/tagbaar?q=0000001')->assertJsonFragment(['id' => 'u:'.$this->sam->id, 'label' => 'Vos, Sam']);
    }

    public function test_browser_notifications_follow_the_environment_setting()
    {
        $this->actingAs($this->sam)->putJson('/notificaties/instellingen', ['browser' => true])->assertJsonPath('preferences.browser', true);

        Setting::put('notifications.settings', [...SettingsSchema::values('takennotificaties'), 'browser' => false]);
        $this->actingAs($this->sam)->getJson('/notificaties')
            ->assertJsonPath('preferences.browser', false)->assertJsonPath('preferences.browser_allowed', false);
        $this->actingAs($this->sam)->putJson('/notificaties/instellingen', ['browser' => true])->assertJsonPath('preferences.browser', false);

        // Weer toegestaan: eigen keuze van de behandelaar telt weer
        Setting::put('notifications.settings', [...SettingsSchema::values('takennotificaties'), 'browser' => true]);
        $this->actingAs($this->sam)->getJson('/notificaties')->assertJsonPath('preferences.browser', true);
    }

    public function test_bookmarked_cards_notify_when_someone_else_updates_them()
    {
        // Melding met ster (niet op mijn naam): bij een actie van iemand anders een notificatie, niet voor mijn eigen
        $this->ticket->bookmarkedBy()->attach($this->sam->id);
        app(TicketService::class)->save($this->ticket->fresh(), ['line' => 1, 'action' => '<p>Onderdeel besteld</p>'], $this->piet);
        $n = OperatorNotification::where('user_id', $this->sam->id)->where('type', 'bookmark')->sole();
        $this->assertSame('Piet heeft een melding met je bladwijzer bijgewerkt', $n->title);
        $this->assertStringContainsString('Onderdeel besteld', $n->body);
        app(TicketService::class)->save($this->ticket->fresh(), ['line' => 1, 'action' => '<p>Zelf gedaan</p>'], $this->sam);
        $this->assertSame(1, OperatorNotification::where('user_id', $this->sam->id)->where('type', 'bookmark')->count());

        // Wijziging en probleem: ster via de kaart, bijwerken door iemand anders
        $change = Change::create(['kind' => 'simple', 'subject' => 'Server vervangen']);
        $problem = Problem::create(['subject' => 'Wifi valt weg']);
        $this->actingAs($this->sam);
        $this->post("/wijzigingen/{$change->id}/bladwijzer")->assertSessionHasNoErrors();
        $this->post("/problemen/{$problem->id}/bladwijzer")->assertSessionHasNoErrors();
        $this->get("/wijzigingen/{$change->id}")->assertInertia(fn ($p) => $p->where('change.bookmarked', true));
        $rows = $this->get('/bladwijzers')->viewData('page')['props']['rows'];
        $this->assertEqualsCanonicalizing(['ticket', 'change', 'problem'], array_column($rows, 'kind'));

        $this->actingAs($this->piet);
        $values = $this->get("/wijzigingen/{$change->id}")->viewData('page')['props']['values'];
        $this->put("/wijzigingen/{$change->id}", array_merge($values, ['subject' => 'Server vervangen (nieuw)']))->assertSessionHasNoErrors();
        $this->assertTrue(OperatorNotification::where('user_id', $this->sam->id)->where('type', 'bookmark')->where('url', "/wijzigingen/{$change->id}")->exists());
        $values = $this->get("/problemen/{$problem->id}")->viewData('page')['props']['values'];
        $this->put("/problemen/{$problem->id}", array_merge($values, ['subject' => 'Wifi valt steeds weg']))->assertSessionHasNoErrors();
        $this->assertTrue(OperatorNotification::where('user_id', $this->sam->id)->where('type', 'bookmark')->where('url', "/problemen/{$problem->id}")->exists());

        // Ster weer uit: geen notificatie meer
        $this->actingAs($this->sam)->post("/problemen/{$problem->id}/bladwijzer");
        $this->assertFalse($problem->bookmarkedBy()->whereKey($this->sam->id)->exists());
    }
}
