<?php

namespace Tests\Feature\Assets;

use App\Actions\Tenants\SeedAssetDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetDataset;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\Change;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class AssetsTest extends TestCase
{
    use InteractsWithTenant;

    private AssetType $pc;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedAssetDefaults::class)();
        $this->pc = AssetType::where('name', 'PC / laptop')->firstOrFail();
        $this->actingAs($this->fullRightsUser());
    }

    private function create(array $data = []): Asset
    {
        $this->post('/assets', ['asset_type_id' => $this->pc->id, 'data' => ['merk' => 'Lenovo', 'type' => 'T14', 'serienummer' => 'ABC'] + $data])->assertSessionHasNoErrors();

        return Asset::latest('id')->firstOrFail();
    }

    public function test_asset_can_be_assigned_to_an_organisation_and_deleted()
    {
        $a = $this->create();
        $b = $this->create(['serienummer' => 'DEF']);
        $org = Organisation::create(['name' => 'TechlabAlblas']);
        $this->post("/assets/{$a->id}/toewijzen", ['kind' => 'organisation', 'id' => $org->id])->assertRedirect();
        $this->get("/assets/{$a->id}")->assertInertia(fn ($p) => $p->where('asset.assignments.0.kind', 'organisation')
            ->where('asset.assignments.0.url', "/organisaties/{$org->id}")->where('can.delete', true));
        // Organisatiekaart: Koppelingen → Middelen (aan de organisatie of een van haar vestigingen)
        $vestiging = Location::create(['name' => 'Alblasserdam', 'organisation_id' => $org->id]);
        $this->post("/assets/{$b->id}/toewijzen", ['kind' => 'location', 'id' => $vestiging->id])->assertRedirect();
        $tabs = collect($this->get("/organisaties/{$org->id}")->viewData('page')['props']['tabs'])->keyBy('key');
        $this->assertSame(2, $tabs['middelen']['count']);
        $this->assertSame('Koppelingen', $tabs['middelen']['group']);
        $this->assertSame(1, $tabs['vestigingen']['count']);
        $this->assertArrayHasKey('meldingen', $tabs->all());

        // Verplaatsen: van alleen organisatie naar een vestiging en weer terug (één paneel organisatie → vestiging → locatie)
        $as = $a->assignments()->sole();
        $this->put("/assets/{$a->id}/toewijzingen/{$as->id}", ['organisation_id' => $org->id, 'id' => $vestiging->id])->assertRedirect();
        $this->assertSame([Location::class, $vestiging->id], [$as->fresh()->assignable_type, $as->fresh()->assignable_id]);
        $this->get("/assets/{$a->id}")->assertInertia(fn ($p) => $p->where('asset.assignments.0.organisation.label', 'TechlabAlblas'));
        $this->put("/assets/{$a->id}/toewijzingen/{$as->id}", ['organisation_id' => $org->id, 'id' => null])->assertRedirect();
        $this->assertSame([Organisation::class, $org->id], [$as->fresh()->assignable_type, $as->fresh()->assignable_id]);
        $this->post("/assets/{$a->id}/relaties", ['related_id' => $b->id, 'kind' => 'child'])->assertRedirect();
        app(SeedTicketDefaults::class)();
        $ticket = app(TicketService::class)->save(new Ticket, ['line' => 1, 'subject' => 'Kapot', 'asset_id' => $a->id,
            'operator_group_id' => OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']])->id], $this->fullRightsUser());

        // Zonder recht Verwijderen: geweigerd
        $reader = User::factory()->create();
        $reader->permissionGroups()->attach(PermissionGroup::create(['name' => 'Assets', 'permissions' => ['assets.assets' => ['read', 'write', 'archive']]]));
        $this->actingAs($reader)->delete("/assets/{$a->id}")->assertForbidden();

        $this->actingAs($this->fullRightsUser())->delete("/assets/{$a->id}")->assertRedirect();
        $this->assertNull(Asset::find($a->id));
        $this->assertNotNull(Asset::find($b->id), 'Gekoppelde middelen blijven bestaan');
        $this->assertNull($ticket->fresh()->asset_id, 'Melding blijft bestaan, zonder object');
    }

    public function test_new_field_without_lookup_values_accepts_empty_options()
    {
        // Editor stuurt bij een veld zonder opzoeklijst één lege regel mee; die wordt null en mag geen fout geven
        $this->post('/assets/velden', ['label' => 'Notities beheer', 'type' => 'textarea', 'options' => ['']])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('textarea', AssetField::where('label', 'Notities beheer')->sole()->type);

        $this->post('/assets/velden', ['label' => 'Behuizingkleur', 'type' => 'lookup', 'options' => ['Zwart', '', ' Wit ']])->assertSessionHasNoErrors();
        $this->assertSame(['Zwart', 'Wit'], AssetField::where('label', 'Behuizingkleur')->sole()->options);
    }

    public function test_number_summary_and_required_fields()
    {
        $this->post('/assets', ['asset_type_id' => $this->pc->id, 'data' => ['merk' => 'Lenovo']])->assertSessionHasErrors(['data.type', 'data.serienummer']);
        $this->post('/assets', ['asset_type_id' => $this->pc->id, 'data' => ['merk' => 'Onbekend merk', 'type' => 'x', 'serienummer' => 'y']])->assertSessionHasErrors('data.merk');

        $a = $this->create();
        $this->assertSame('PC-'.now()->format('y').'0001', $a->number, 'Prefix PC-{YY} + volgnummer');
        $this->assertSame('Lenovo T14', $a->summary);
        $this->assertSame('PC-'.now()->format('y').'0002', $this->create()->number);
    }

    public function test_changes_are_logged_and_assignments_and_relations_work()
    {
        $a = $this->create();
        $this->put("/assets/{$a->id}", ['data' => ['type' => 'T16']])->assertSessionHasNoErrors();
        $this->assertTrue($a->history()->where('field', 'Type')->where('old', 'T14')->where('new', 'T16')->exists());

        $person = Person::create(['last_name' => 'Jansen', 'number' => 'K1']);
        $this->post("/assets/{$a->id}/toewijzen", ['kind' => 'person', 'id' => $person->id])->assertRedirect();
        $this->assertSame(1, $a->assignments()->count());

        // Verplaatsen: vestiging + ruimte in één stap
        $loc1 = Location::create(['name' => 'Alkmaar']);
        $loc2 = Location::create(['name' => 'Den Helder']);
        $r1 = Room::create(['location_id' => $loc1->id, 'name' => 'A2.05']);
        $r2 = Room::create(['location_id' => $loc2->id, 'name' => 'B1.10']);
        $this->post("/assets/{$a->id}/toewijzen", ['kind' => 'location', 'id' => $loc1->id, 'room_id' => $r1->id]);
        $as = $a->assignments()->where('assignable_type', Location::class)->sole();
        $this->put("/assets/{$a->id}/toewijzingen/{$as->id}", ['id' => $loc2->id, 'room_id' => $r2->id])->assertRedirect();
        $this->assertSame([$loc2->id, $r2->id], [$as->fresh()->assignable_id, $as->fresh()->room_id]);

        // Vestigingkaart: Koppelingen → Locaties en Middelen
        $tabs = collect($this->get("/vestigingen/{$loc2->id}")->viewData('page')['props']['tabs'])->keyBy('key');
        $this->assertSame(1, $tabs['locaties']['count']);
        $this->assertSame(1, $tabs['middelen']['count']);
        $this->assertSame('Koppelingen', $tabs['middelen']['group']);
        $this->assertTrue($a->history()->where('event', 'moved')->where('old', 'Alkmaar – A2.05')->where('new', 'Den Helder – B1.10')->exists());

        $monitor = $this->create(['serienummer' => 'MON1']);
        $this->post("/assets/{$a->id}/relaties", ['related_id' => $monitor->id])->assertRedirect();
        $this->assertSame([$monitor->id], $a->relatedAssets()->pluck('id')->all());
        $this->assertSame([$a->id], $monitor->relatedAssets()->pluck('id')->all(), 'Relatie werkt in beide richtingen');

        $this->getJson('/assets/zoeken?q='.urlencode(str_replace('-', '', $a->number)))->assertJsonFragment(['id' => $a->id]);
    }

    public function test_parent_child_relations_tree_and_no_cycles()
    {
        $rack = $this->create(['serienummer' => 'RACK']);
        $server = $this->create(['serienummer' => 'SRV']);
        [$vm1, $vm2] = [$this->create(['serienummer' => 'VM1']), $this->create(['serienummer' => 'VM2'])];
        $pc = $this->create(['serienummer' => 'PC']);

        $this->post("/assets/{$server->id}/relaties", ['ids' => [$vm1->id, $vm2->id], 'kind' => 'child'])->assertSessionHasNoErrors();
        $this->post("/assets/{$server->id}/relaties", ['ids' => [$rack->id], 'kind' => 'parent'])->assertSessionHasNoErrors();
        $this->post("/assets/{$server->id}/relaties", ['ids' => [$pc->id], 'kind' => 'related'])->assertSessionHasNoErrors();

        $related = collect($this->get("/assets/{$server->id}")->viewData('page')['props']['asset']['related'])->pluck('relation', 'id');
        $this->assertSame(['parent', 'child', 'child', 'related'], [$related[$rack->id], $related[$vm1->id], $related[$vm2->id], $related[$pc->id]]);

        $g = $this->getJson("/assets/{$server->id}/boom")->assertOk()->json();
        $nodes = collect($g['nodes'])->keyBy('id');
        $this->assertEqualsCanonicalizing([$server->id, $rack->id, $vm1->id, $vm2->id, $pc->id], $nodes->keys()->all());
        $this->assertContains([$rack->id, $server->id], $g['edges']);
        $this->assertContains([$server->id, $vm1->id], $g['edges']);
        $this->assertSame([$pc->id], $g['related']);

        // Storing: rack niet operationeel → server en VM's geraakt, rack ziet storing bij zichzelf
        $this->put("/assets/{$rack->id}", ['operational' => false, 'auto_status' => false])->assertSessionHasNoErrors();
        $nodes = collect($this->getJson("/assets/{$vm1->id}/boom")->json('nodes'))->keyBy('id');
        $this->assertTrue($nodes[$rack->id]['down']);
        $this->assertSame([$rack->number], $nodes[$vm1->id]['affected_by']);
        // Alleen wat eronder hangt wordt geraakt: niet de ouder en niet de broer/zus
        $this->put("/assets/{$rack->id}", ['operational' => true, 'auto_status' => false]);
        $this->put("/assets/{$vm1->id}", ['operational' => false, 'auto_status' => false]);
        $nodes = collect($this->getJson("/assets/{$vm1->id}/boom")->json('nodes'))->keyBy('id');
        $this->assertSame([], $nodes[$server->id]['affected_by']);
        $this->assertSame([], collect($this->getJson("/assets/{$vm2->id}/boom")->json('nodes'))->firstWhere('id', $vm2->id)['affected_by']);
        $this->put("/assets/{$vm1->id}", ['operational' => true, 'auto_status' => false]);

        $this->put("/assets/{$vm2->id}", ['operational' => false, 'auto_status' => false]);
        $this->assertSame(1, collect($this->getJson("/assets/{$rack->id}/boom")->json('nodes'))->firstWhere('id', $server->id)['down_below'], 'Storing eronder');

        // Geen kringen: het rack kan geen kind worden van een VM eronder
        $this->post("/assets/{$vm1->id}/relaties", ['ids' => [$rack->id], 'kind' => 'child'])->assertStatus(422);

        // Soort wijzigen vervangt de bestaande koppeling; ontkoppelen haalt hem weg
        $this->post("/assets/{$server->id}/relaties", ['ids' => [$pc->id], 'kind' => 'child']);
        $children = fn () => collect($this->getJson("/assets/{$server->id}/boom")->json('edges'))->where(0, $server->id)->pluck(1)->sort()->values()->all();
        $this->assertCount(3, $children());
        $this->post("/assets/{$server->id}/relaties", ['ids' => [$vm1->id, $pc->id], 'unlink' => true]);
        $this->assertSame([$vm2->id], $children());
    }

    public function test_operator_without_rights_is_blocked()
    {
        $this->actingAs(User::factory()->create());
        $this->get('/assets')->assertForbidden();
    }

    public function test_ticket_object_links_the_asset_and_logs_history()
    {
        app(SeedTicketDefaults::class)();
        $a = $this->create();
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $this->post('/meldingen', ['request' => '<p>Verzoek</p>',
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => 'K9'])->id, 'subject' => 'Laptop start niet',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::where('name', 'Team')->value('id'), 'urgency_id' => LookupValue::where('name', 'Laag')->value('id'),
            'operator_group_id' => $group->id, 'asset_id' => $a->id,
        ])->assertSessionHasNoErrors();

        $t = Ticket::sole();
        $this->assertSame($a->id, $t->asset_id);
        $this->assertTrue($a->tickets()->whereKey($t->id)->exists());
        $this->assertTrue($a->history()->where('event', 'ticket')->exists());
        $this->get("/assets/{$a->id}")->assertOk()->assertInertia(fn ($p) => $p->where('asset.tickets.0.id', $t->id));

        // Aanvullen op middel-ID (zoals de andere velden)
        $this->getJson('/meldingen/aanvullen?veld=object&begin='.strtolower(substr($a->number, 0, 4)))->assertJsonFragment(['id' => $a->id, 'text' => $a->number]);

        // Middel-ID in een actie wordt klikbaar, ook in kleine letters
        app(TicketService::class)->addAction($t, auth()->user(), '<p>Zie '.strtolower($a->number).'</p>', false);
        $links = (array) $this->get("/meldingen/{$t->id}")->viewData('page')['props']['ticket']['links'];
        $this->assertSame('/assets/'.$a->id, $links[strtolower($a->number)] ?? null);
    }

    public function test_template_layout_columns_and_movable_widgets()
    {
        $layout = $this->pc->cardLayout();
        $this->assertSame('general', $layout[0]['kind'], 'Oude layout krijgt Algemeen + widgets');
        $this->assertContains('history', array_column($layout, 'kind'));

        // Relaties naar links, Geschiedenis weg, verhouding breed-smal
        $new = collect($layout)->reject(fn ($b) => $b['kind'] === 'history')
            ->map(fn ($b) => $b['kind'] === 'relations' ? [...$b, 'column' => 'left'] : $b)->values()->all();
        $payload = fn ($l) => [
            'name' => $this->pc->name, 'icon' => 'laptop', 'number_prefix' => $this->pc->number_prefix, 'number_length' => 4, 'number_next' => 1,
            'auto_number' => true, 'summary_fields' => $this->pc->summary_fields, 'layout' => $l, 'layout_columns' => 'wide-narrow',
        ];
        $this->put("/assets/sjablonen/{$this->pc->id}", $payload($new))->assertSessionHasNoErrors();
        $type = $this->pc->fresh();
        $this->assertSame('wide-narrow', $type->layout_columns);
        $this->assertNotContains('history', array_column($type->cardLayout(), 'kind'));
        $this->assertSame('left', collect($type->cardLayout())->firstWhere('kind', 'relations')['column']);

        // Een widget mag maar één keer voorkomen
        $dup = [...$new, ['kind' => 'relations', 'column' => 'right', 'title' => 'Relaties', 'fields' => []]];
        $this->put("/assets/sjablonen/{$this->pc->id}", $payload($dup))->assertSessionHasErrors('layout');

        $a = $this->create();
        $this->get("/assets/{$a->id}")->assertInertia(fn ($p) => $p->where('type.layout_columns', 'wide-narrow'));
    }

    public function test_summary_template_with_own_text_drops_empty_fields()
    {
        $payload = fn ($template) => [
            'name' => $this->pc->name, 'icon' => 'laptop', 'number_prefix' => $this->pc->number_prefix, 'number_length' => 4, 'number_next' => 1,
            'auto_number' => true, 'summary_template' => $template, 'layout' => $this->pc->cardLayout(),
        ];
        $this->put("/assets/sjablonen/{$this->pc->id}", $payload('SN: {serienummer} - {type}'))->assertSessionHasNoErrors();
        $this->assertSame(['serienummer', 'type'], $this->pc->fresh()->summary_fields);

        $this->assertSame('SN: ABC - T14', $this->create()->summary);
        $this->post('/assets', ['asset_type_id' => $this->pc->id, 'data' => ['merk' => 'Lenovo', 'type' => 'T14', 'serienummer' => 'X']])->assertSessionHasNoErrors();
        $a = Asset::latest('id')->firstOrFail();
        $a->update(['data' => [...$a->data, 'serienummer' => null]]);
        $a->refresh()->refreshSummary();
        $this->assertSame('T14', $a->summary, 'Leeg serienummer: "SN:" valt ook weg');

        // Onbekend veld: geweigerd
        $this->put("/assets/sjablonen/{$this->pc->id}", $payload('{bestaatniet}'))->assertSessionHasErrors('summary_template');
    }

    public function test_dataset_block_is_reusable_and_rows_are_saved_cleanly()
    {
        $payload = fn ($layout, $datasets) => [
            'name' => $this->pc->name, 'icon' => 'laptop', 'number_prefix' => $this->pc->number_prefix, 'number_length' => 4, 'number_next' => 1,
            'auto_number' => true, 'summary_fields' => $this->pc->summary_fields, 'layout' => $layout, 'datasets' => $datasets,
        ];
        $columns = [
            ['key' => 'software', 'label' => 'Software', 'type' => 'text', 'options' => []],
            ['key' => 'licentie', 'label' => 'Licentie', 'type' => 'lookup', 'options' => ['Gratis', 'Betaald']],
            ['key' => 'aantal', 'label' => 'Aantal', 'type' => 'number', 'options' => []],
        ];
        // Nieuwe dataset (negatief id) wordt aangemaakt en het blok wijst naar het echte id
        $layout = [...$this->pc->cardLayout(), ['kind' => 'dataset', 'column' => 'left', 'title' => 'Software', 'fields' => [], 'dataset_id' => -1]];
        $this->put("/assets/sjablonen/{$this->pc->id}", $payload($layout, [['id' => -1, 'name' => 'Software', 'columns' => $columns]]))->assertSessionHasNoErrors();
        $ds = AssetDataset::sole();
        $this->assertSame([$ds->id], $this->pc->fresh()->datasetIds());

        // Twee keer dezelfde dataset in één sjabloon: niet toegestaan
        $twice = [...$this->pc->fresh()->cardLayout(), ['kind' => 'dataset', 'column' => 'right', 'title' => 'Software', 'fields' => [], 'dataset_id' => $ds->id]];
        $this->put("/assets/sjablonen/{$this->pc->id}", $payload($twice, []))->assertSessionHasErrors('layout');

        // Regels: onbekende kolommen weg, keuzelijst alleen geldige waarde, lege regels weg
        $this->post('/assets', ['asset_type_id' => $this->pc->id, 'data' => ['merk' => 'Lenovo', 'type' => 'T14', 'serienummer' => 'DS1'], 'datasets' => ['@ds:'.$ds->id => [
            ['software' => ' Office ', 'licentie' => 'Betaald', 'aantal' => '3', 'hack' => 'x'],
            ['software' => 'Reader', 'licentie' => 'Onzin'],
            ['software' => '', 'licentie' => null],
        ]]])->assertSessionHasNoErrors();
        $a = Asset::latest('id')->firstOrFail();
        $this->assertEquals([
            ['software' => 'Office', 'licentie' => 'Betaald', 'aantal' => 3],
            ['software' => 'Reader', 'licentie' => null, 'aantal' => null],
        ], $a->data['@ds:'.$ds->id]);
        $this->get("/assets/{$a->id}")->assertInertia(fn ($p) => $p->where('datasets.0.name', 'Software')->where('type.layout', fn ($l) => collect($l)->contains('dataset_id', $ds->id)));

        // Wijziging komt in de geschiedenis als aantal regels
        $this->put("/assets/{$a->id}", ['data' => [], 'datasets' => ['@ds:'.$ds->id => [['software' => 'Office']]]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('asset_history', ['asset_id' => $a->id, 'field' => 'Software', 'old' => '2 regels', 'new' => '1 regel']);
    }

    public function test_hovercard_shows_basic_info_with_permission_checks()
    {
        $a = $this->create();
        $p = Person::create(['last_name' => 'Jansen', 'first_name' => 'Sanne', 'number' => 'K7', 'email' => 'sanne@example.com']);
        $this->getJson('/kaartinfo?url='.urlencode("/assets/{$a->id}"))->assertOk()->assertJsonFragment(['title' => $a->number]);
        $this->getJson('/kaartinfo?url='.urlencode("/personen/{$p->id}"))->assertOk()->assertJsonFragment(['subtitle' => 'K7']);
        $this->getJson('/kaartinfo?url='.urlencode('/elders/1'))->assertNotFound();

        $this->actingAs(User::factory()->create());
        $this->getJson('/kaartinfo?url='.urlencode("/assets/{$a->id}"))->assertForbidden();
        $this->getJson('/kaartinfo?url='.urlencode("/personen/{$p->id}"))->assertForbidden();
    }

    public function test_object_info_shows_filled_fields_for_the_ticket_tab()
    {
        $a = $this->create();
        $rows = $this->getJson("/assets/{$a->id}/info")->assertOk()->assertJsonPath('number', $a->number)->json('blocks.0.rows');
        $this->assertContains(['Merk', 'Lenovo'], $rows);
        $this->assertContains(['Serienummer', 'ABC'], $rows);

        $this->actingAs(User::factory()->create());
        $this->getJson("/assets/{$a->id}/info")->assertForbidden();
    }

    public function test_global_search_finds_assets_by_id_name_and_serial()
    {
        $a = $this->create(['naam' => 'WS-POLI-01']); // serienummer ABC
        foreach ([str_replace('-', '', $a->number), 'poli-01', 'ABC'] as $q) {
            $groups = collect($this->getJson('/zoeken?q='.urlencode($q))->assertOk()->json())->keyBy('resource');
            $this->assertSame("/assets/{$a->id}", $groups['assets']['items'][0]['url'] ?? null, "Zoeken op {$q}");
        }

        $this->actingAs(User::factory()->create());
        $this->assertArrayNotHasKey('assets', collect($this->getJson('/zoeken?q=poli-01')->json())->keyBy('resource')->all());
    }

    public function test_rights_per_asset_type()
    {
        $phoneType = AssetType::where('name', 'Mobiele telefoon')->firstOrFail();
        $pc = $this->create();
        $this->post('/assets', ['asset_type_id' => $phoneType->id, 'data' => ['merk' => 'Apple', 'type' => 'iPhone 15', 'serienummer' => 'X1']])->assertSessionHasNoErrors();
        $phone = Asset::where('asset_type_id', $phoneType->id)->sole();

        // Telefoniebeheerder: alles bekijken, alleen telefoons wijzigen/aanmaken
        $tel = User::factory()->create();
        $tel->permissionGroups()->attach(PermissionGroup::create(['name' => 'Telefonie', 'permissions' => [
            'assets.assets' => ['read'], 'assets.type.'.$phoneType->id => ['read', 'write', 'create'],
        ]]));
        $this->actingAs($tel);

        $this->get("/assets/{$pc->id}")->assertOk()->assertInertia(fn ($p) => $p->where('can.write', false));
        $this->put("/assets/{$pc->id}", ['data' => ['type' => 'Hack']])->assertForbidden();
        $this->get("/assets/{$phone->id}")->assertInertia(fn ($p) => $p->where('can.write', true));
        $this->put("/assets/{$phone->id}", ['data' => ['type' => 'iPhone 16']])->assertSessionHasNoErrors();
        $this->post('/assets', ['asset_type_id' => $this->pc->id, 'data' => ['merk' => 'Lenovo', 'type' => 'X', 'serienummer' => 'Y']])->assertForbidden();

        // Alleen-telefoon-rechten (zonder algemeen recht): pc's zijn niet eens zichtbaar
        $only = User::factory()->create();
        $only->permissionGroups()->attach(PermissionGroup::create(['name' => 'Alleen telefoons', 'permissions' => ['assets.type.'.$phoneType->id => ['read']]]));
        $this->actingAs($only);
        $this->get("/assets/{$pc->id}")->assertForbidden();
        $ids = collect($this->get('/assets')->assertOk()->viewData('page')['props']['rows'])->pluck('id')->all();
        $this->assertSame([$phone->id], $ids);
    }

    public function test_open_changes_and_problems_with_this_asset_are_current_events()
    {
        $a = $this->create();
        $open = Change::create(['kind' => 'simple', 'subject' => 'Nieuwe versie uitrollen', 'phase' => 'progress', 'asset_id' => $a->id]);
        Change::create(['kind' => 'simple', 'subject' => 'Oude update', 'phase' => 'closed', 'asset_id' => $a->id]);
        Problem::create(['subject' => 'Valt steeds uit', 'asset_id' => $a->id]);

        $this->get("/assets/{$a->id}")->assertOk()->assertInertia(fn ($p) => $p->has('asset.cases', 3)
            ->where('asset.cases', fn ($rows) => collect($rows)->where('closed', false)->pluck('subject')->sort()->values()->all() === ['Nieuwe versie uitrollen', 'Valt steeds uit']
                && collect($rows)->firstWhere('subject', 'Nieuwe versie uitrollen')['url'] === "/wijzigingen/{$open->id}"));
    }
}
