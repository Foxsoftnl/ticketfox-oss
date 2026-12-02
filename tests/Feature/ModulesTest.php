<?php

namespace Tests\Feature;

use App\Actions\Tenants\SeedAssetDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\PortalForm;
use App\Models\PortalService;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\Modules;
use App\Support\Permissions;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Instellingen → Functies: een uitgeschakelde functie is overal weg. */
class ModulesTest extends TestCase
{
    use InteractsWithTenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        app(SeedAssetDefaults::class)();
        $this->admin = $this->fullRightsUser(['name' => 'Sam']);
        $this->actingAs($this->admin);
    }

    private function switch(array $off): void
    {
        $values = array_fill_keys(array_keys(Modules::ALL), true);
        foreach ($off as $m) {
            $values[$m] = false;
        }
        $this->put('/instellingen/functies', $values)->assertSessionHasNoErrors();
        // Nieuw verzoek = nieuwe gebruiker (rechten worden per object onthouden)
        $this->admin = $this->admin->fresh();
        $this->actingAs($this->admin);
    }

    public function test_existing_functions_are_on_and_new_functions_off_by_default()
    {
        // Nieuwe functies staan standaard uit, zodat een update bij klanten niets aanzet wat niet is ingericht
        $this->assertSame(['changes' => true, 'problems' => true, 'knowledge' => true, 'assets' => true, 'contracts' => false, 'tasks' => false, 'mobile' => true, 'portal' => true], Modules::states());
        $this->get('/contracten')->assertNotFound();
        $this->get('/taken')->assertNotFound();
        $this->get('/takenreeksen')->assertNotFound();
        $this->get('/assets')->assertOk();
        $this->get('/kennis')->assertOk();
        $this->get('/auditlog')->assertInertia(fn ($p) => $p->where('modules.assets', true));
    }

    public function test_disabled_module_is_gone_everywhere_and_comes_back()
    {
        $pc = AssetType::where('name', 'PC / laptop')->firstOrFail();
        $asset = Asset::create(['asset_type_id' => $pc->id, 'number' => 'PC-1', 'data' => ['merk' => 'Lenovo', 'type' => 'T14', 'serienummer' => 'X']]);
        $this->switch(['assets']);

        // Adressen: overzicht, kaart, sjablonen, instellingen en portaal
        foreach (['/assets', "/assets/{$asset->id}", '/assets/nieuw', '/assets/sjablonen', '/instellingen/assets-algemeen'] as $url) {
            $this->get($url)->assertNotFound();
        }
        // Rechten vervallen (ook voor applicatiebeheerders), dus ook geen knoppen/zoekresultaten
        $this->assertEmpty(array_filter(array_keys($this->admin->permissions()), fn ($k) => str_starts_with($k, 'assets.')));
        $this->assertArrayNotHasKey('assets', Permissions::visibleCatalog());
        $this->assertNotContains('assets', collect($this->getJson('/zoeken?q=PC')->json())->pluck('resource')->all());
        $this->get('/auditlog')->assertInertia(fn ($p) => $p->where('modules.assets', false)->where('modules.changes', true));

        // Weer aan: alles terug
        $this->switch([]);
        $this->get("/assets/{$asset->id}")->assertOk();
    }

    public function test_object_on_ticket_is_ignored_when_assets_are_off()
    {
        $pc = AssetType::where('name', 'PC / laptop')->firstOrFail();
        $asset = Asset::create(['asset_type_id' => $pc->id, 'number' => 'PC-1', 'data' => ['merk' => 'Lenovo', 'type' => 'T14', 'serienummer' => 'X']]);
        $this->switch(['assets']);

        $ticket = app(TicketService::class)->save(new Ticket, [
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => '1'])->id, 'subject' => 'Printer',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::where('name', 'Team')->value('id'), 'urgency_id' => LookupValue::where('name', 'Laag')->value('id'),
            'operator_group_id' => OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']])->id, 'asset_id' => $asset->id,
        ], $this->admin);

        $this->assertNull($ticket->fresh()->asset_id);
        $this->get("/meldingen/{$ticket->id}")->assertInertia(fn ($p) => $p->where('asset', null)->where('canAssets', false));
    }

    public function test_changes_problems_and_knowledge_can_be_switched_off()
    {
        $this->switch(['changes', 'problems', 'knowledge']);

        foreach (['/wijzigingen', '/wijzigingen/nieuw', '/activiteiten/1', '/wijzigingsagenda', '/wijzigingssjablonen',
            '/problemen', '/problemen/nieuw', '/kennis', '/kennis/nieuw', '/nieuws/1', '/instellingen/wijzigingen-algemeen', '/instellingen/kennis-algemeen'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $keys = array_keys($this->admin->permissions());
        foreach (['changes.', 'problems.', 'knowledge.'] as $prefix) {
            $this->assertEmpty(array_filter($keys, fn ($k) => str_starts_with($k, $prefix)), $prefix);
        }
        // Meldingen blijven gewoon werken
        $this->get('/meldingen/eerstelijns')->assertOk();
    }

    public function test_rights_of_a_disabled_module_survive_saving_a_permission_group()
    {
        $group = PermissionGroup::create(['name' => 'Werkplek', 'permissions' => ['assets.assets' => ['read', 'write'], 'tickets.first_line' => ['read']]]);
        $this->switch(['assets']);

        // Het formulier toont (en stuurt) geen assetrechten mee
        $this->put("/rechtengroepen/{$group->id}", ['name' => 'Werkplek', 'permissions' => ['tickets.first_line' => ['read', 'write']]])->assertSessionHasNoErrors();

        $this->assertSame(['read', 'write'], $group->fresh()->permissions['assets.assets']);
        $this->assertSame(['read', 'write'], $group->fresh()->permissions['tickets.first_line']);
    }

    public function test_portal_hides_change_forms_and_object_fields()
    {
        $service = PortalService::create(['name' => 'Rechten', 'icon' => 'ticket', 'active' => true]);
        $change = PortalForm::create(['portal_service_id' => $service->id, 'name' => 'Extra rechten', 'active' => true, 'result' => 'change', 'fields' => []]);
        $ticket = PortalForm::create(['portal_service_id' => $service->id, 'name' => 'Storing', 'active' => true, 'result' => 'ticket1',
            'fields' => [['key' => 'obj', 'type' => 'asset', 'label' => 'Welk apparaat?', 'required' => true], ['key' => 'wat', 'type' => 'text', 'label' => 'Wat?', 'required' => false]]]);
        $person = Person::create(['last_name' => 'Jansen', 'number' => '9', 'email' => 'jansen@example.com']);
        Setting::put('portal.settings', ['access' => 'all']);
        $this->switch(['changes', 'assets']);

        auth()->guard('web')->logout();
        $this->actingAs($person, 'portal');
        $this->get("/portaal/formulieren/{$change->id}")->assertNotFound();
        $this->get("/portaal/diensten/{$service->id}")->assertOk()
            ->assertInertia(fn ($p) => $p->has('forms', 1)->where('forms.0.name', 'Storing'));
        $this->get("/portaal/formulieren/{$ticket->id}")->assertOk()
            ->assertInertia(fn ($p) => $p->has('form.fields', 1)->where('form.fields.0.key', 'wat'));
        $this->get('/portaal/objecten')->assertNotFound();
    }

    public function test_portal_off_sends_everyone_to_the_operator_login()
    {
        $this->switch(['portal']);

        $this->get('/portaaldiensten')->assertNotFound();
        $this->get('/instellingen/selfserviceportal')->assertNotFound();
        $this->assertArrayNotHasKey('portal.services', $this->admin->permissions());

        auth()->guard('web')->logout();
        $this->get('/portaal')->assertRedirect('/login');
        $this->get('/portaal/inloggen')->assertRedirect('/login');
        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'x', 'password' => 'y'])->assertNotFound();
        // Inlogscherm: geen keuze meer, direct behandelaar
        $this->get('/login')->assertOk()->assertInertia(fn ($p) => $p->component('auth/login')->where('login.portal', false));
    }
}
