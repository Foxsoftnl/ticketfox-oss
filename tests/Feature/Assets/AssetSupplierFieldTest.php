<?php

namespace Tests\Feature\Assets;

use App\Models\Asset;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Models\Supplier;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class AssetSupplierFieldTest extends TestCase
{
    use InteractsWithTenant;

    /** Fout bij Techlab: een tekstveld met "16.1" werd als leverancier-id gebruikt (500 bij openen). */
    public function test_decimal_text_value_is_not_used_as_supplier_id()
    {
        $this->actingAs($this->fullRightsUser());
        AssetField::create(['key' => 'versie', 'label' => 'Versie', 'type' => 'text']);
        AssetField::create(['key' => 'leverancier', 'label' => 'Leverancier', 'type' => 'supplier']);
        $type = AssetType::create(['name' => 'Switch', 'layout' => [['kind' => 'fields', 'column' => 'left', 'title' => 'Apparaat',
            'fields' => [['key' => 'versie'], ['key' => 'leverancier']]]]]);
        $supplier = Supplier::create(['name' => 'Cisco']);
        $asset = Asset::forceCreate(['asset_type_id' => $type->id, 'number' => 'SW-01', 'data' => ['versie' => '16.1', 'leverancier' => (string) $supplier->id]]);

        $page = $this->get("/assets/{$asset->id}")->assertOk()->viewData('page');
        $this->assertSame(['Cisco'], collect($page['props']['suppliers'])->pluck('label')->all());
        $this->getJson("/assets/{$asset->id}/info")->assertOk();
    }
}
