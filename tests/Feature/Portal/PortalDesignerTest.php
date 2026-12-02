<?php

namespace Tests\Feature\Portal;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Http\Controllers\PortalDesignerController;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\PersonGroup;
use App\Models\PortalLayout;
use App\Models\PortalService;
use App\Models\PortalTile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class PortalDesignerTest extends TestCase
{
    use InteractsWithTenant;

    private Person $eva;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        Setting::put('portal.settings', ['access' => 'all']);
        $this->eva = Person::create(['first_name' => 'Eva', 'last_name' => 'Jansen', 'email' => 'eva@acme.test', 'ssp_access' => true,
            'organisation_id' => Organisation::create(['name' => 'Acme'])->id]);
    }

    private function portalTitles(string $url = '/portaal'): array
    {
        $tiles = $this->actingAs($this->eva, 'portal')->get($url)->assertOk()->viewData('page')['props']['tiles'];

        return array_column($tiles, 'title');
    }

    /** Concept zoals de designer het opstuurt. */
    private function tile(string $type, array $extra = []): array
    {
        return $extra + ['id' => null, 'type' => $type, 'title' => '', 'subtitle' => '', 'icon' => '', 'target_id' => '', 'url' => '', 'new_tab' => false,
            'body' => '', 'active' => true, 'wide' => false, 'organisations' => [], 'children' => []];
    }

    public function test_designer_saves_whole_draft_at_once_on_the_live_layout()
    {
        $this->actingAs($this->fullRightsUser());
        $this->get('/portaaldesigner')->assertOk(); // standaardindeling
        // Nieuwe dienst komt vanzelf als tegel op de startpagina
        $this->post('/portaaldiensten', ['name' => 'Hardware aanvragen', 'icon' => 'laptop', 'active' => true])->assertRedirect();
        $service = PortalService::where('name', 'Hardware aanvragen')->sole();

        $props = $this->get('/portaaldesigner')->assertOk()->viewData('page')['props'];
        $live = PortalLayout::where('is_live', true)->sole();
        $this->assertSame($live->id, $props['layout']['id']);
        $tiles = $props['draft']['tiles'];
        $this->assertCount(5, $tiles); // 4 standaardtegels + de dienst
        $newTicket = collect($tiles)->firstWhere('type', 'new_ticket');

        // Fout in het concept: niets opgeslagen, duidelijke melding
        $bad = ['home' => $props['draft']['home'], 'tiles' => [$this->tile('link', ['title' => 'Intranet', 'url' => 'javascript:alert(1)'])]];
        $this->put("/portaaldesigner/indelingen/{$live->id}", ['name' => 'Huidige indeling', 'draft' => $bad])->assertSessionHasErrors('draft');
        $this->assertSame(5, PortalTile::count());

        // Alles in één keer: kopje, bestaande tegel (houdt zijn id), brede dienst, subpagina met snelkoppeling en tekst
        $draft = ['home' => ['welcome' => 'Welkom bij Acme IT', 'subtitle' => 'Op werkdagen bereikbaar', 'search_placeholder' => 'Zoek iets', 'tab_title' => 'Acme IT',
            'tile_size' => 'small', 'columns' => 4, 'hero' => 'light', 'show_major' => true, 'show_knowledge' => true, 'show_requests' => false],
            'tiles' => [
                $this->tile('heading', ['title' => 'Melden & aanvragen']),
                $newTicket,
                $this->tile('service', ['target_id' => (string) $service->id, 'wide' => true]),
                $this->tile('page', ['title' => 'Werkplek', 'children' => [
                    $this->tile('link', ['title' => 'Intranet', 'url' => 'https://intranet.example', 'new_tab' => true]),
                    $this->tile('text', ['title' => 'Tekst', 'body' => 'Hallo']),
                ]]),
            ]];
        $this->put("/portaaldesigner/indelingen/{$live->id}", ['name' => 'Huidige indeling', 'draft' => $draft])->assertSessionHasNoErrors();
        $this->assertTrue(PortalTile::whereKey($newTicket['id'])->exists(), 'Bestaande tegel houdt zijn id');
        $page = PortalTile::where('type', 'page')->sole();

        // Portaal: precies het concept
        $props = $this->actingAs($this->eva, 'portal')->get('/portaal')->viewData('page')['props'];
        $this->assertSame(['Melden & aanvragen', 'Maak een melding', 'Hardware aanvragen', 'Werkplek'], array_column($props['tiles'], 'title'));
        $this->assertTrue($props['tiles'][2]['wide']);
        $this->assertSame(['small', 4, 'light', 'Op werkdagen bereikbaar', false], [$props['home']['tile_size'], $props['home']['columns'], $props['home']['hero'],
            $props['home']['subtitle'], $props['home']['show_requests']]);
        $sub = $this->get("/portaal/pagina/{$page->id}")->assertOk()->viewData('page')['props'];
        $this->assertSame(['Intranet', 'Tekst'], array_column($sub['tiles'], 'title'));
        $this->assertTrue($sub['tiles'][0]['new_tab']);
    }

    public function test_prepared_layout_goes_live_and_previous_is_kept()
    {
        $this->actingAs($this->fullRightsUser());
        $this->get('/portaaldesigner')->assertOk();
        $live = PortalLayout::where('is_live', true)->sole();

        // Nieuwe indeling als kopie van de live indeling; aanpassen raakt het portaal niet
        $this->post('/portaaldesigner/indelingen', ['name' => 'Lancering app', 'copy_of' => $live->id])->assertRedirect();
        $prep = PortalLayout::where('name', 'Lancering app')->sole();
        $draft = $this->get("/portaaldesigner?indeling={$prep->id}")->viewData('page')['props']['draft'];
        $this->assertNull($draft['tiles'][0]['id'], 'Kopie: nieuwe tegels bij live zetten');
        $draft['tiles'][] = $this->tile('link', ['title' => 'Download de app', 'url' => 'https://app.example']);
        $this->put("/portaaldesigner/indelingen/{$prep->id}", ['name' => 'Lancering app', 'draft' => $draft])->assertSessionHasNoErrors();
        $this->assertNotContains('Download de app', $this->portalTitles());

        // Live zetten: portaal toont hem, de oude indeling blijft bewaard en kan terug
        $this->actingAs($this->fullRightsUser())->post("/portaaldesigner/indelingen/{$prep->id}/live")->assertRedirect();
        $this->assertContains('Download de app', $this->portalTitles());
        $this->assertFalse($live->fresh()->is_live);
        $this->assertNotEmpty($live->fresh()->data['tiles']);
        $this->actingAs($this->fullRightsUser())->delete("/portaaldesigner/indelingen/{$prep->id}")->assertStatus(422); // live: niet verwijderen
        $this->post("/portaaldesigner/indelingen/{$live->id}/live")->assertRedirect();
        $this->assertNotContains('Download de app', $this->portalTitles());
        $this->actingAs($this->fullRightsUser())->delete("/portaaldesigner/indelingen/{$prep->id}")->assertRedirect();
        $this->assertNull(PortalLayout::find($prep->id));
    }

    public function test_concurrent_changes_are_not_overwritten_and_new_services_survive()
    {
        $this->actingAs($this->fullRightsUser());
        $load = fn (?int $id = null) => $this->get('/portaaldesigner'.($id ? "?indeling={$id}" : ''))->viewData('page')['props'];
        $props = $load();
        $live = PortalLayout::where('is_live', true)->sole();
        $this->post('/portaaldesigner/indelingen', ['name' => 'Voorbereid', 'copy_of' => $live->id]);
        $prep = PortalLayout::where('name', 'Voorbereid')->sole();
        $prepProps = $load($prep->id);

        // Intussen komt er een dienst bij: in de live indeling én in de voorbereide
        $this->post('/portaaldiensten', ['name' => 'Nieuwe app', 'icon' => 'phone', 'active' => true]);
        $service = PortalService::where('name', 'Nieuwe app')->sole();
        $this->assertContains((string) $service->id, array_column($prep->fresh()->data['tiles'], 'target_id'));

        // Opslaan met het oude concept: de nieuwe dienst blijft staan (live en voorbereid)
        $save = fn ($l, $p) => $this->put("/portaaldesigner/indelingen/{$l->id}", ['name' => $l->name, 'draft' => $p['draft'], 'version' => $p['version'],
            'known_max' => $p['known_max'], 'loaded_at' => $p['loaded_at']]);
        $save($live, $props)->assertSessionHasNoErrors();
        $this->assertTrue(PortalTile::where('type', 'service')->where('target_id', $service->id)->exists());
        $save($prep, $prepProps)->assertSessionHasNoErrors();
        $this->assertContains((string) $service->id, array_column($prep->fresh()->data['tiles'], 'target_id'));

        // Twee mensen tegelijk, A voegt alleen iets toe: B's opslaan voegt samen, A's tegel blijft staan
        $a = $load();
        $b = $load();
        $a['draft']['tiles'][] = $this->tile('heading', ['title' => 'Van A']);
        $save($live, $a)->assertSessionHasNoErrors();
        $b['draft']['tiles'][] = $this->tile('heading', ['title' => 'Van B']);
        $save($live, $b)->assertSessionHasNoErrors();
        $this->assertTrue(PortalTile::where('title', 'Van A')->exists());
        $this->assertTrue(PortalTile::where('title', 'Van B')->exists());

        // A wijzigt een bestaande tegel of de startpagina: B krijgt een melding en overschrijft niets
        $a = $load();
        $b = $load();
        $a['draft']['home']['welcome'] = 'Welkom van A';
        $save($live, $a)->assertSessionHasNoErrors();
        $b['draft']['home']['welcome'] = 'Welkom van B';
        $save($live, $b)->assertSessionHasErrors('version');
        $this->assertSame('Welkom van A', PortalDesignerController::homeSettings()['welcome']);
    }

    public function test_heading_without_visible_tiles_is_hidden()
    {
        PortalTile::create(['type' => 'heading', 'title' => 'Leeg kopje', 'position' => 0]);
        PortalTile::create(['type' => 'heading', 'title' => 'Links', 'position' => 1]);
        PortalTile::create(['type' => 'link', 'title' => 'Intranet', 'url' => 'https://x.example', 'position' => 2]);
        $this->assertSame(['Links', 'Intranet'], $this->portalTitles());
    }

    public function test_visibility_per_organisation_and_hidden_targets()
    {
        $this->actingAs($this->fullRightsUser());
        $other = Organisation::create(['name' => 'Ander BV']);
        $only = PortalTile::create(['type' => 'link', 'title' => 'Alleen Ander', 'url' => 'https://x.example', 'organisation_ids' => [$other->id], 'position' => 10]);
        $archived = PortalService::create(['name' => 'Weg', 'icon' => 'ticket']);
        PortalTile::create(['type' => 'service', 'target_id' => $archived->id, 'position' => 11]);
        $archived->archive();
        PortalTile::create(['type' => 'page', 'title' => 'Verborgen', 'active' => false, 'position' => 12]);

        $titles = $this->portalTitles();
        $this->assertNotContains('Alleen Ander', $titles);
        $this->assertNotContains('Weg', $titles);
        $this->assertNotContains('Verborgen', $titles);
        $this->get('/portaal/pagina/'.PortalTile::where('title', 'Verborgen')->value('id'))->assertNotFound();

        $this->eva->forceFill(['organisation_id' => $other->id])->save();
        $this->assertContains('Alleen Ander', $this->portalTitles());
        $this->assertNotNull($only);

        $viewer = User::factory()->create();
        $this->actingAs($viewer)->get('/portaaldesigner')->assertForbidden();
    }

    public function test_grid_layout_with_sizes_widgets_and_rich_text()
    {
        $this->actingAs($this->fullRightsUser());
        $this->get('/portaaldesigner')->assertOk();
        $live = PortalLayout::where('is_live', true)->sole();
        $home = $this->get('/portaaldesigner')->viewData('page')['props']['draft']['home'];

        // Widgets alleen in het raster
        $classic = ['home' => $home, 'tiles' => [$this->tile('w_requests', ['title' => 'Lopend'])]];
        $this->put("/portaaldesigner/indelingen/{$live->id}", ['name' => 'Huidige indeling', 'draft' => $classic])->assertSessionHasErrors('draft');

        $draft = ['home' => ['mode' => 'grid', 'columns' => 6] + $home, 'tiles' => [
            $this->tile('text', ['title' => '', 'size' => '2x1', 'body' => '<p>Let op: <strong>vet</strong> en <u>onderstreept</u><script>alert(1)</script></p>']),
            $this->tile('w_requests', ['title' => 'Lopend', 'size' => '1x2', 'options' => ['limit' => 50]]),
            $this->tile('announcement', ['title' => 'Verlopen', 'size' => 'full', 'options' => ['style' => 'warning', 'until' => now()->subDay()->toDateString()]]),
            $this->tile('announcement', ['title' => 'Nu', 'size' => 'bestaat-niet', 'body' => 'Onderhoud', 'options' => ['from' => now()->toDateString()]]),
            $this->tile('w_search', ['title' => 'Zoek', 'size' => '4x2']),
        ]];
        $this->put("/portaaldesigner/indelingen/{$live->id}", ['name' => 'Huidige indeling', 'draft' => $draft])->assertSessionHasNoErrors();
        $text = PortalTile::where('type', 'text')->sole();
        $this->assertStringContainsString('<strong>vet</strong>', $text->body);
        $this->assertStringNotContainsString('script', $text->body);
        $this->assertSame(['limit' => 10], PortalTile::where('type', 'w_requests')->sole()->options);

        $props = $this->actingAs($this->eva, 'portal')->get('/portaal')->assertOk()->viewData('page')['props'];
        $this->assertSame(['grid', 6], [$props['home']['mode'], $props['home']['columns']]);
        // Verlopen aankondiging niet; grootte zoals ingesteld, onbekende grootte = 1x1
        $this->assertSame(['', 'Lopend', 'Nu', 'Zoek'], array_column($props['tiles'], 'title'));
        $this->assertSame(['2x1', '1x2', '1x1', '4x2'], array_column($props['tiles'], 'size'));
        $this->assertSame('warning', PortalTile::where('title', 'Verlopen')->sole()->options['style']);
    }

    public function test_design_for_organisation_or_person_group_with_own_tiles_and_subpages()
    {
        $this->actingAs($this->fullRightsUser());
        $this->get('/portaaldesigner')->assertOk();
        $this->post('/portaaldesigner/indelingen', ['name' => 'Acme'])->assertRedirect();
        $acme = PortalLayout::where('name', 'Acme')->sole();
        $props = $this->get('/portaaldesigner?indeling='.$acme->id)->viewData('page')['props'];
        $draft = ['home' => ['welcome' => 'Welkom Acme'] + $props['draft']['home'], 'tiles' => [
            $this->tile('page', ['title' => 'Acme-pagina', 'children' => [$this->tile('link', ['title' => 'Acme intranet', 'url' => 'https://acme.example'])]]),
        ]];
        $org = Organisation::where('name', 'Acme')->sole();

        // Live voor een doelgroep zonder doelgroep: niet toegestaan
        $this->put("/portaaldesigner/indelingen/{$acme->id}", ['name' => 'Acme', 'draft' => $draft, 'audience_live' => true])->assertSessionHasErrors('audience');
        $r = $this->put("/portaaldesigner/indelingen/{$acme->id}", ['name' => 'Acme', 'draft' => $draft, 'audience_live' => true, 'priority' => 1,
            'organisations' => [['id' => $org->id, 'label' => 'Acme']], 'person_groups' => []]);
        $r->assertSessionHasNoErrors();
        $this->assertSame([$org->id], $acme->fresh()->organisation_ids);

        // Eva (Acme) ziet het eigen ontwerp, iemand anders het standaardontwerp
        $props = $this->actingAs($this->eva, 'portal')->get('/portaal')->viewData('page')['props'];
        $this->assertSame(['Acme-pagina'], array_column($props['tiles'], 'title'));
        $this->assertSame('Welkom Acme', $props['home']['welcome']);
        $href = $props['tiles'][0]['href'];
        $this->assertStringStartsWith("/portaal/ontwerp/{$acme->id}/", $href);
        $sub = $this->get($href)->assertOk()->viewData('page')['props'];
        $this->assertSame(['Acme intranet'], array_column($sub['tiles'], 'title'));
        // Subpagina blijft hetzelfde adres na opnieuw opslaan
        $again = $this->actingAs($this->fullRightsUser())->get('/portaaldesigner?indeling='.$acme->id)->viewData('page')['props'];
        $this->put("/portaaldesigner/indelingen/{$acme->id}", ['name' => 'Acme', 'draft' => $again['draft'], 'audience_live' => true, 'priority' => 1,
            'organisations' => [['id' => $org->id]], 'person_groups' => []])->assertSessionHasNoErrors();
        $this->actingAs($this->eva, 'portal')->get($href)->assertOk();

        $bob = Person::create(['first_name' => 'Bob', 'last_name' => 'Bakker', 'email' => 'bob@other.test', 'ssp_access' => true]);
        $this->assertNotContains('Acme-pagina', array_column($this->actingAs($bob, 'portal')->get('/portaal')->viewData('page')['props']['tiles'], 'title'));
        $this->actingAs($bob, 'portal')->get($href)->assertNotFound();

        // Via een persoonsgroep
        $group = PersonGroup::create(['name' => 'Beta-testers']);
        $bob->personGroups()->attach($group);
        $this->actingAs($this->fullRightsUser())->put("/portaaldesigner/indelingen/{$acme->id}", ['name' => 'Acme', 'draft' => $again['draft'], 'audience_live' => true,
            'organisations' => [], 'person_groups' => [['id' => $group->id]]])->assertSessionHasNoErrors();
        $this->assertSame(['Acme-pagina'], array_column($this->actingAs(Person::find($bob->id), 'portal')->get('/portaal')->viewData('page')['props']['tiles'], 'title'));
    }

    public function test_designer_image_upload_is_served()
    {
        Storage::fake('local');
        $this->actingAs($this->fullRightsUser());
        $r = $this->postJson('/portaaldesigner/afbeeldingen', ['files' => [UploadedFile::fake()->image('banner.png', 40, 20)]])->assertOk()->json();
        $this->assertMatchesRegularExpression('#^/ssp-afbeelding/[A-Za-z0-9]{24}\.png$#', $r[0]['url']);
        $this->get($r[0]['url'])->assertOk();
        $this->postJson('/portaaldesigner/afbeeldingen', ['files' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]])->assertStatus(422);
    }
}
