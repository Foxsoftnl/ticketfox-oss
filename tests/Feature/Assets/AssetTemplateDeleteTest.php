<?php

namespace Tests\Feature\Assets;

use App\Models\Asset;
use App\Models\AssetType;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class AssetTemplateDeleteTest extends TestCase
{
    use InteractsWithTenant;

    public function test_template_without_assets_can_be_deleted_with_assets_not()
    {
        $this->actingAs($this->fullRightsUser());
        $empty = AssetType::create(['name' => 'Leeg sjabloon']);
        $used = AssetType::create(['name' => 'Gebruikt sjabloon']);
        Asset::create(['asset_type_id' => $used->id, 'number' => 'GEB-0001', 'data' => []]);

        $this->delete("/assets/sjablonen/{$used->id}")->assertSessionHas('error');
        $this->assertNotNull(AssetType::find($used->id), 'Met assets: blijft bestaan');

        $this->delete("/assets/sjablonen/{$empty->id}")->assertRedirect();
        $this->assertNull(AssetType::find($empty->id));

        // Gearchiveerde middelsoorten staan in de lijst met archived=true (apart getoond)
        $used->archive();
        $this->get("/assets/sjablonen/{$used->id}")->assertOk()
            ->assertInertia(fn ($p) => $p->where('types', fn ($t) => collect($t)->firstWhere('id', $used->id)['archived'] === true));
    }

    public function test_archiving_a_template_can_archive_its_assets_too()
    {
        $this->actingAs($this->fullRightsUser());
        $type = AssetType::create(['name' => 'Oude printers']);
        $a = Asset::create(['asset_type_id' => $type->id, 'number' => 'OP-0001', 'data' => []]);

        $this->post("/assets/sjablonen/{$type->id}/archiveren", ['assets' => true])->assertRedirect();
        $this->assertNotNull($type->fresh()->archived_at);
        $this->assertNotNull($a->fresh()->archived_at, 'Asset ook gearchiveerd');
        $this->assertTrue($a->history()->where('event', 'archived')->exists());

        // Zonder vinkje blijven de assets actief
        $type2 = AssetType::create(['name' => 'Oude scanners']);
        $b = Asset::create(['asset_type_id' => $type2->id, 'number' => 'OS-0001', 'data' => []]);
        $this->post("/assets/sjablonen/{$type2->id}/archiveren");
        $this->assertNull($b->fresh()->archived_at);
    }
}
