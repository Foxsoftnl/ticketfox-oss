<?php

namespace Tests\Feature\Relations;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Supplier;
use App\Models\SupplierContact;
use App\Models\Ticket;
use App\Services\AssetService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class SuppliersTest extends TestCase
{
    use InteractsWithTenant;

    public function test_supplier_cards_contacts_and_links()
    {
        app(SeedTicketDefaults::class)();
        $user = $this->fullRightsUser();
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line']]);
        $user->operatorGroups()->attach($group);
        $this->actingAs($user);

        // Leverancier en contactpersoon via de kaarten
        $this->post('/leveranciers', ['name' => 'Dell', 'phone' => '020-1234567', 'for_first_line' => true, 'for_second_line' => false])->assertSessionHasNoErrors();
        $dell = Supplier::where('name', 'Dell')->sole();
        $this->post('/leverancierscontactpersonen', ['supplier_id' => $dell->id, 'last_name' => 'Jansen', 'first_name' => 'Piet', 'email' => 'piet@dell.example'])->assertSessionHasNoErrors();
        $contact = SupplierContact::sole();
        $this->assertSame('Piet Jansen', $contact->full_name);
        $this->put("/leveranciers/{$dell->id}", ['name' => 'Dell', 'main_contact_id' => $contact->id, 'for_first_line' => true])->assertSessionHasNoErrors();
        $this->assertSame($contact->id, $dell->fresh()->main_contact_id);
        $this->get("/leveranciers/{$dell->id}")->assertOk()
            ->assertInertia(fn ($p) => $p->where('tabs', fn ($tabs) => collect($tabs)->firstWhere('key', 'contactpersonen')['count'] === 1));

        // Melding: leverancier kiezen (alleen leveranciers voor de juiste lijn), geschiedenis met naam
        $caller = Person::create(['last_name' => 'Klant', 'number' => 'K1']);
        $fields = ['line' => 1, 'caller_id' => $caller->id, 'subject' => 'Laptop defect', 'request' => '<p>x</p>',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::where('name', 'Team')->value('id'), 'urgency_id' => LookupValue::where('name', 'Laag')->value('id'),
            'operator_group_id' => $group->id];
        $this->post('/meldingen', $fields)->assertSessionHasNoErrors();
        $ticket = Ticket::latest('id')->firstOrFail();
        $this->get("/meldingen/{$ticket->id}")->assertInertia(fn ($p) => $p->where('options.suppliers.0.label', 'Dell'));
        $this->put("/meldingen/{$ticket->id}", ['supplier_id' => $dell->id] + $fields)->assertSessionHasNoErrors();
        $this->assertSame($dell->id, $ticket->fresh()->supplier_id);
        $this->assertTrue($ticket->history()->where('field', 'supplier_id')->where('new', 'Dell')->exists(), 'Geschiedenis met naam');

        // Asset: veldsoort Leverancier toont de naam in de samenvatting
        AssetField::create(['key' => 'leverancier', 'label' => 'Leverancier', 'type' => 'supplier']);
        $type = AssetType::create(['name' => 'Laptop', 'number_prefix' => 'LAP-', 'auto_number' => true, 'summary_fields' => ['leverancier'],
            'layout' => [['kind' => 'fields', 'title' => 'Inkoop', 'fields' => [['key' => 'leverancier', 'required' => false]]]]]);
        $asset = app(AssetService::class)->save(new Asset, $type, ['data' => ['leverancier' => $dell->id]], $user);
        $this->assertSame('Dell', $asset->fresh()->summary);
        $this->get('/assets?soort[]='.$type->id)->assertInertia(fn ($p) => $p->where('rows.0.data.leverancier', 'Dell'));
    }
}
