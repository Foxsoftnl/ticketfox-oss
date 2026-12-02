<?php

namespace Tests\Feature\Knowledge;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class KnowledgeTest extends TestCase
{
    use InteractsWithTenant;

    private KnowledgeFolder $folder;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $admin = $this->fullRightsUser();
        $admin->operatorGroups()->attach(OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]));
        $this->actingAs($admin);
        $this->folder = KnowledgeFolder::create(['name' => 'Hardware']);
    }

    private function item(array $data = []): KnowledgeItem
    {
        $this->post('/kennis', array_merge([
            'title' => 'Printer geeft papierstoring', 'folder_id' => $this->folder->id, 'status' => 'in_use', 'ssp' => 'hidden',
            'description' => '<p>De printer meldt een papierstoring terwijl er geen papier vastzit.</p>',
            'content' => '<p>Open klep B, verwijder de restjes en herstart de printer.</p>', 'keywords' => 'printer, papier, storing',
        ], $data))->assertSessionHasNoErrors();

        return KnowledgeItem::latest('id')->firstOrFail();
    }

    public function test_item_can_be_deleted_only_with_delete_right()
    {
        $k = $this->item();
        $this->get("/kennis/{$k->id}")->assertInertia(fn ($p) => $p->where('can.delete', true));

        $this->actingAs($this->operatorWith(['knowledge.items' => ['read', 'write', 'archive']]));
        $this->delete("/kennis/{$k->id}")->assertForbidden();
        $this->assertModelExists($k);

        $this->actingAs($this->fullRightsUser());
        $this->delete("/kennis/{$k->id}")->assertRedirect('/kennis');
        $this->assertModelMissing($k);
    }

    private function operatorWith(array $permissions): User
    {
        $user = User::factory()->create();
        $group = OperatorGroup::create(['name' => 'Kennis '.uniqid(), 'tasks' => []]);
        $group->permissionGroups()->attach(PermissionGroup::create(['name' => 'Rechten '.uniqid(), 'permissions' => $permissions]));
        $group->operators()->attach($user);

        return $user;
    }

    public function test_numbering_search_and_suggestions()
    {
        $a = $this->item();
        $b = $this->item(['title' => 'Wachtwoord resetten', 'keywords' => 'wachtwoord, inloggen', 'description' => '<p>Gebruiker kan niet inloggen</p>', 'content' => '<p>Reset via het portaal</p>']);
        $this->assertSame('KI 0001', $a->number);
        $this->assertSame('KI 0002', $b->number);

        $this->getJson('/kennis/suggesties?q=print')->assertJsonFragment(['id' => $a->id])->assertJsonMissing(['id' => $b->id]);
        $this->getJson('/kennis/suggesties?q=ki2')->assertJsonFragment(['id' => $b->id]);
        // Automatisch uit de tekst van een melding (OF-woorden, Nederlandse stam: "printers" → printer)
        $this->getJson('/kennis/suggesties?tekst='.urlencode('De printers op de 2e verdieping geven steeds een storing'))
            ->assertJsonFragment(['id' => $a->id])->assertJsonMissing(['id' => $b->id]);
        $this->getJson('/kennis/suggesties?tekst=')->assertExactJson([]);

        // Verouderd = niet meer voorgesteld
        $this->put("/kennis/{$a->id}", ['status' => 'obsolete'] + $a->only(['title', 'folder_id', 'ssp']))->assertSessionHasNoErrors();
        $this->getJson('/kennis/suggesties?q=printer')->assertJsonMissing(['id' => $a->id]);
    }

    public function test_link_to_ticket_autolink_and_hovercard()
    {
        $k = $this->item();
        $this->post('/meldingen', ['request' => '<p>Verzoek</p>',
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen'])->id, 'subject' => 'Printer storing',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::where('name', 'Team')->value('id'), 'urgency_id' => LookupValue::where('name', 'Laag')->value('id'),
            'operator_group_id' => OperatorGroup::where('name', 'Servicedesk')->value('id'),
        ])->assertSessionHasNoErrors();
        $t = Ticket::sole();

        $this->post("/meldingen/{$t->id}/koppelingen/kennisitems", ['ids' => [$k->id]])->assertRedirect();
        app(TicketService::class)->addAction($t, auth()->user(), '<p>Opgelost volgens ki 0001</p>', false);
        $props = $this->get("/meldingen/{$t->id}")->viewData('page')['props']['ticket'];
        $this->assertSame([$k->id], array_column($props['link_knowledge'], 'id'));
        $this->assertSame('/kennis/'.$k->id, ((array) $props['links'])['ki 0001'] ?? null);
        $this->getJson('/kaartinfo?url='.urlencode('/kennis/'.$k->id))->assertJsonFragment(['title' => 'KI 0001']);
        $this->assertSame([$t->id], array_column($this->get("/kennis/{$k->id}")->viewData('page')['props']['item']['tickets'], 'id'));
    }

    public function test_permissions_and_validation()
    {
        // Bovenliggende map is niet verplicht
        $this->post('/kennis', ['title' => 'Zonder map', 'status' => 'in_use', 'ssp' => 'hidden'])->assertSessionHasNoErrors();
        $this->post('/kennis', ['title' => 'Periode', 'folder_id' => $this->folder->id, 'status' => 'in_use', 'ssp' => 'period'])->assertSessionHasErrors(['ssp_from', 'ssp_until']);
        $k = $this->item(['content' => '<p>Ok</p><script>alert(1)</script>']);
        $this->assertStringNotContainsString('script', (string) $k->content);

        $this->actingAs(User::factory()->create());
        $this->get('/kennis')->assertForbidden();
        $this->getJson('/kennis/suggesties?q=printer')->assertForbidden();
        $this->get("/kennis/{$k->id}")->assertForbidden();
    }

    public function test_news_items_on_dashboard()
    {
        $news = $this->item(['title' => 'Onderhoud vrijdag', 'is_news' => true]);
        $this->item(['title' => 'Verlopen nieuws', 'is_news' => true, 'news_from' => now()->subDays(10)->toDateString(), 'news_until' => now()->subDay()->toDateString()]);
        $this->item(['title' => 'Geen nieuws']);
        $this->item(['title' => 'Nog een concept', 'is_news' => true, 'status' => 'concept']);
        $this->item(['title' => 'Verouderd nieuws', 'is_news' => true, 'status' => 'obsolete']);

        $titles = collect($this->get('/dashboard')->viewData('page')['props']['news'])->pluck('title')->all();
        $this->assertSame(['Onderhoud vrijdag'], $titles);
        $this->get("/nieuws/{$news->id}")->assertOk()->assertInertia(fn ($p) => $p->where('item.title', 'Onderhoud vrijdag'));
    }
}
