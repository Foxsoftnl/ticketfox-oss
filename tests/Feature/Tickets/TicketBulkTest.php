<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class TicketBulkTest extends TestCase
{
    use InteractsWithTenant;

    private User $admin;

    private OperatorGroup $first;

    private OperatorGroup $second;

    private Person $caller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->first = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $this->second = OperatorGroup::create(['name' => 'Tweede lijn', 'tasks' => ['second_line']]);
        app(SeedTicketDefaults::class)();
        $this->admin = $this->fullRightsUser();
        $this->admin->operatorGroups()->attach([$this->first->id, $this->second->id]);
        $this->caller = Person::create(['last_name' => 'Jansen', 'first_name' => 'Sanne', 'number' => '0000042', 'email' => 'sanne@example.test']);
        $this->actingAs($this->admin);
    }

    private function lv(string $name): int
    {
        return LookupValue::where('name', $name)->value('id');
    }

    private function ticket(array $extra = []): Ticket
    {
        return app(TicketService::class)->save(new Ticket, array_merge([
            'line' => 1, 'caller_id' => $this->caller->id, 'subject' => 'Kassa start niet',
            'ticket_type_id' => $this->lv('Storing'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => $this->lv('Team'), 'urgency_id' => $this->lv('Kritiek'),
            'operator_group_id' => $this->first->id, 'request' => '<p>Hij doet het niet</p>',
        ], $extra), $this->admin);
    }

    private function operatorWith(array $permissions): User
    {
        $user = User::factory()->create();
        $rights = PermissionGroup::create(['name' => 'Test '.uniqid(), 'permissions' => $permissions]);
        $group = OperatorGroup::create(['name' => 'Bak '.uniqid(), 'tasks' => ['first_line']]);
        $group->permissionGroups()->attach($rights);
        $group->operators()->attach($user);

        return $user;
    }

    public function test_bulk_complete_with_action_text_and_skips_missing_required_fields()
    {
        $a = $this->ticket();
        $b = $this->ticket(['subject' => 'Printer']);
        $incomplete = $this->ticket(['subject' => 'Zonder categorie', 'category_id' => null]);

        $res = $this->postJson('/meldingen/bulk', ['action' => 'gereed', 'ids' => [$a->id, $b->id, $incomplete->id], 'text' => 'Opgelost in bulk', 'internal' => false])
            ->assertOk()->assertJson(['done' => 2, 'skipped' => 1]);

        $this->assertNotNull($a->fresh()->completed_at);
        $this->assertNotNull($b->fresh()->completed_at);
        $this->assertNull($incomplete->fresh()->completed_at);
        $this->assertSame('Gereed', $a->fresh()->status->name);
        $this->assertTrue($a->actions()->where('type', 'action')->where('body', 'like', '%Opgelost in bulk%')->exists());
        $this->assertTrue($a->history()->where('field', 'completed_at')->exists());

        $skipped = collect($res->json('results'))->firstWhere('id', $incomplete->id);
        $this->assertFalse($skipped['ok']);
        $this->assertStringContainsString('Categorie', $skipped['reason']);

        // Nogmaals: al gereed → overgeslagen
        $this->postJson('/meldingen/bulk', ['action' => 'gereed', 'ids' => [$a->id]])->assertJson(['done' => 0, 'skipped' => 1]);

        // Afmelden in bulk mag wel met lege verplichte velden
        $this->postJson('/meldingen/bulk', ['action' => 'afmelden', 'ids' => [$incomplete->id]])->assertOk()->assertJson(['done' => 1, 'skipped' => 0]);
        $this->assertNotNull($incomplete->fresh()->closed_at);
    }

    public function test_bulk_close_archive_and_basket()
    {
        $a = $this->ticket();
        $b = $this->ticket(['subject' => 'Printer']);

        $this->postJson('/meldingen/bulk', ['action' => 'afmelden', 'ids' => [$a->id]])->assertJson(['done' => 1]);
        $this->assertNotNull($a->fresh()->closed_at);
        $this->assertNotNull($a->fresh()->completed_at);

        $this->postJson('/meldingen/bulk', ['action' => 'archiveren', 'ids' => [$a->id, $b->id]])->assertJson(['done' => 2]);
        $this->assertTrue($a->fresh()->isArchived());
        $this->assertTrue($b->fresh()->history()->where('field', 'archief')->exists());

        $this->postJson('/meldingen/bulk', ['action' => 'mandje', 'ids' => [$a->id, $b->id]])->assertJson(['done' => 2]);
        $this->postJson('/meldingen/bulk', ['action' => 'mandje', 'ids' => [$a->id]])->assertJson(['done' => 0, 'skipped' => 1]);
        $this->assertSame(2, $this->admin->fresh()->belongsToMany(Ticket::class, 'ticket_bookmarks')->count());
        $this->get('/bladwijzers')->assertOk()->assertInertia(fn ($p) => $p->has('rows', 2));

        $this->postJson('/meldingen/bulk', ['action' => 'onbekend', 'ids' => [$a->id]])->assertUnprocessable();
    }

    public function test_bulk_respects_line_and_close_rights()
    {
        $first = $this->ticket();
        $second = $this->ticket(['line' => 2, 'operator_group_id' => $this->second->id, 'subject' => 'Server']);
        $user = $this->operatorWith(['tickets.first_line' => ['read', 'write']]);
        $this->actingAs($user);

        $res = $this->postJson('/meldingen/bulk', ['action' => 'afmelden', 'ids' => [$first->id, $second->id]])
            ->assertOk()->assertJson(['done' => 0, 'skipped' => 2]);
        $this->assertStringContainsString('af te melden', collect($res->json('results'))->firstWhere('id', $first->id)['reason']);
        $this->assertNull($first->fresh()->closed_at);
        $this->assertNull($second->fresh()->closed_at);

        $this->postJson('/meldingen/bulk', ['action' => 'archiveren', 'ids' => [$first->id]])->assertJson(['done' => 0, 'skipped' => 1]);
        $this->postJson('/meldingen/bulk', ['action' => 'gereed', 'ids' => [$first->id, $second->id]])->assertJson(['done' => 1, 'skipped' => 1]);
        $this->assertNotNull($first->fresh()->completed_at);
        $this->assertNull($second->fresh()->completed_at);

        // Het overzicht toont alleen de acties waarvoor je rechten hebt
        $this->get('/meldingen/eerstelijns')->assertOk()->assertInertia(fn ($p) => $p
            ->where('meta.bulk.actions', fn ($actions) => collect($actions)->pluck('key')->all() === ['gereed', 'mandje', 'afdrukken']));
    }

    public function test_print_page_shows_tickets_with_actions_for_readable_tickets_only()
    {
        $a = $this->ticket(['action' => '<p>Eerste actie</p>']);
        app(TicketService::class)->addAction($a, $this->admin, '<p>Geheime notitie</p>', true);
        $second = $this->ticket(['line' => 2, 'operator_group_id' => $this->second->id, 'subject' => 'Serverstoring']);

        $this->get('/meldingen/afdrukken?ids='.$a->id.','.$second->id)->assertOk()
            ->assertSee($a->number)->assertSee('Kassa start niet')->assertSee('Serverstoring')
            ->assertSee('Sanne')->assertSee('sanne@example.test')->assertSee('Servicedesk')
            ->assertSee('Hij doet het niet', false)->assertSee('Eerste actie', false)->assertSee('Geheime notitie', false)
            ->assertSee('Intern')->assertSee('window.print()', false);

        $user = $this->operatorWith(['tickets.first_line' => ['read']]);
        $this->actingAs($user);
        $this->get('/meldingen/afdrukken?ids='.$a->id.','.$second->id)->assertOk()
            ->assertSee('Kassa start niet')->assertDontSee('Serverstoring');
        $this->get('/meldingen/afdrukken?ids='.$second->id)->assertForbidden();
        $this->get('/meldingen/afdrukken')->assertNotFound();
    }
}
