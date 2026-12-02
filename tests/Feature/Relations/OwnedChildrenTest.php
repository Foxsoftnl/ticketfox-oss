<?php

namespace Tests\Feature\Relations;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetType;
use App\Models\Location;
use App\Models\Room;
use App\Models\Supplier;
use App\Models\SupplierContact;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Onderdelen die bij één kaart horen: locaties van een vestiging, contactpersonen van een leverancier. */
class OwnedChildrenTest extends TestCase
{
    use InteractsWithTenant;

    protected function asset(): Asset
    {
        $type = AssetType::create(['name' => 'PC', 'icon' => 'pc', 'layout' => AssetType::normalizeLayout([])]);

        return Asset::create(['asset_type_id' => $type->id, 'number' => 'PC-1', 'data' => []]);
    }

    public function test_locations_and_contacts_cannot_be_unlinked_or_linked_loose()
    {
        $this->actingAs($this->fullRightsUser());
        $location = Location::create(['name' => 'Hoofdkantoor']);
        $room = Room::create(['location_id' => $location->id, 'name' => 'Serverruimte']);
        $supplier = Supplier::create(['name' => 'Leverancier BV']);
        $contact = SupplierContact::create(['supplier_id' => $supplier->id, 'last_name' => 'Jansen']);

        $this->post("/vestigingen/{$location->id}/koppelen/locaties", ['target_id' => $room->id, 'unlink' => true])->assertStatus(422);
        $this->post("/leveranciers/{$supplier->id}/koppelen/contactpersonen", ['target_id' => $contact->id, 'unlink' => true])->assertStatus(422);
        $this->assertSame($location->id, $room->fresh()->location_id);
        $this->assertSame($supplier->id, $contact->fresh()->supplier_id);

        // Het tabblad biedt geen koppelen/ontkoppelen aan, wel "Nieuw"
        $this->get("/vestigingen/{$location->id}")->assertInertia(fn ($page) => $page
            ->where('tabs', fn ($tabs) => collect($tabs)->firstWhere('key', 'locaties')['linkable'] === false
                && collect($tabs)->firstWhere('key', 'locaties')['prefill'] === 'location_id'));
    }

    public function test_deleting_a_location_warns_and_takes_unused_rooms_along()
    {
        $this->actingAs($this->fullRightsUser());
        $location = Location::create(['name' => 'Hoofdkantoor']);
        Room::create(['location_id' => $location->id, 'name' => 'Kantine']);
        Room::create(['location_id' => $location->id, 'name' => 'Zolder']);

        $this->get("/vestigingen/{$location->id}")->assertInertia(fn ($page) => $page
            ->where('record.deleteNote', 'Ook de 2 locaties van deze kaart worden verwijderd.'));

        $this->delete("/vestigingen/{$location->id}")->assertSessionHas('deleted');
        $this->assertNull(Location::find($location->id));
        $this->assertSame(0, Room::count());
    }

    public function test_deleting_is_refused_when_a_room_or_the_location_itself_is_used_by_an_asset()
    {
        $this->actingAs($this->fullRightsUser());
        $asset = $this->asset();
        $location = Location::create(['name' => 'Hoofdkantoor']);
        $room = Room::create(['location_id' => $location->id, 'name' => 'Serverruimte']);
        $other = Location::create(['name' => 'Bijkantoor']);
        // Toegewezen aan een andere vestiging, maar in een locatie van deze vestiging (oude gegevens kunnen dat hebben)
        AssetAssignment::create(['asset_id' => $asset->id, 'assignable_type' => Location::class, 'assignable_id' => $other->id, 'room_id' => $room->id]);

        $this->delete("/vestigingen/{$location->id}")->assertSessionHas('notice', fn ($n) => str_contains($n['message'], "'Serverruimte' wordt nog gebruikt"));
        $this->assertNotNull(Location::find($location->id));
        $this->assertNotNull(Room::find($room->id));

        // Asset rechtstreeks toegewezen aan de vestiging (polymorfe koppeling): ook weigeren
        $this->delete("/vestigingen/{$other->id}")->assertSessionHas('notice', fn ($n) => str_contains($n['message'], 'toewijzingen van assets'));
        $this->assertNotNull(Location::find($other->id));
    }

    public function test_deleting_a_supplier_takes_its_contacts_along_even_with_a_main_contact()
    {
        $this->actingAs($this->fullRightsUser());
        $supplier = Supplier::create(['name' => 'Leverancier BV']);
        $contact = SupplierContact::create(['supplier_id' => $supplier->id, 'last_name' => 'Jansen']);
        $supplier->forceFill(['main_contact_id' => $contact->id])->save();

        $this->get("/leveranciers/{$supplier->id}")->assertInertia(fn ($page) => $page
            ->where('record.deleteNote', 'Ook de contactpersoon van deze kaart wordt verwijderd.'));
        $this->delete("/leveranciers/{$supplier->id}")->assertSessionHas('deleted');
        $this->assertNull(Supplier::find($supplier->id));
        $this->assertNull(SupplierContact::find($contact->id));
    }

    public function test_main_contact_only_offers_contacts_of_this_supplier()
    {
        $this->actingAs($this->fullRightsUser());
        $a = Supplier::create(['name' => 'A BV']);
        $b = Supplier::create(['name' => 'B BV']);
        $mine = SupplierContact::create(['supplier_id' => $a->id, 'last_name' => 'Eigen']);
        SupplierContact::create(['supplier_id' => $b->id, 'last_name' => 'Ander']);

        // De kaart geeft het veld de beperking tot deze leverancier mee
        $this->get("/leveranciers/{$a->id}")->assertInertia(fn ($page) => $page
            ->where('sections', fn ($sections) => collect($sections)->flatMap(fn ($s) => $s['fields'])->firstWhere('name', 'main_contact_id')['whereRecord'] === 'supplier_id'));

        $ids = collect($this->getJson('/zoek/leverancierscontactpersonen?where[supplier_id]='.$a->id)->assertOk()->json())->pluck('id')->all();
        $this->assertSame([$mine->id], $ids);
    }

    public function test_overviews_linked_from_modules_page_open()
    {
        $this->actingAs($this->fullRightsUser());
        foreach (['/persoonsgroepen', '/locaties', '/leverancierscontactpersonen', '/persoonsgroepen/nieuw', '/locaties/nieuw', '/leverancierscontactpersonen/nieuw'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
