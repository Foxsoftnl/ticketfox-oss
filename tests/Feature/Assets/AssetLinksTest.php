<?php

namespace Tests\Feature\Assets;

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\KnowledgeItem;
use App\Models\Problem;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Objecten koppelen aan probleem, wijzigingsactiviteit en kennisitem; zichtbaar op de assetkaart. */
class AssetLinksTest extends TestCase
{
    use InteractsWithTenant;

    public function test_objects_can_be_linked_to_problem_activity_and_knowledge_and_show_on_the_asset()
    {
        $this->actingAs($this->fullRightsUser());
        $type = AssetType::create(['name' => 'Server']);
        $asset = Asset::create(['asset_type_id' => $type->id, 'number' => 'FC5', 'data' => ['naam' => 'pve05']]);
        $problem = Problem::create(['subject' => 'Back-up mislukt']);
        $change = Change::create(['kind' => 'extended', 'subject' => 'Back-upserver', 'phase' => 'progress']);
        $activity = ChangeActivity::create(['change_id' => $change->id, 'subject' => 'PBS installeren', 'kind' => 'normal', 'phase' => 'progress']);
        $ki = KnowledgeItem::forceCreate(['number' => 'KI 000901', 'title' => 'Node valt uit', 'status' => 'in_use', 'ssp' => 'hidden']);

        foreach (["/problemen/{$problem->id}", "/activiteiten/{$activity->id}", "/kennis/{$ki->id}"] as $base) {
            $this->post("{$base}/objecten", ['ids' => [$asset->id]])->assertSessionHasNoErrors();
        }
        $this->get("/problemen/{$problem->id}")->assertInertia(fn ($p) => $p->where('problem.objects.0.number', 'FC5'));
        $this->get("/activiteiten/{$activity->id}")->assertInertia(fn ($p) => $p->where('activity.objects.0.number', 'FC5'));
        $this->get("/kennis/{$ki->id}")->assertInertia(fn ($p) => $p->where('item.objects.0.number', 'FC5'));

        $kinds = collect($this->get("/assets/{$asset->id}")->assertOk()->viewData('page')['props']['asset']['cases'] ?? [])->pluck('kind')->sort()->values()->all();
        $this->assertSame(['Activiteit', 'Kennisitem', 'Probleem'], $kinds);

        // Nogmaals koppelen: geen tweede regel in de tijdlijn
        $this->post("/problemen/{$problem->id}/objecten", ['ids' => [$asset->id]]);
        $this->assertSame(1, $problem->cardActions()->where('type', 'system')->where('body', 'like', '%gekoppeld%')->count());

        $this->delete("/activiteiten/{$activity->id}/objecten/{$asset->id}");
        $this->assertSame(0, $activity->linkedAssets()->count());
    }
}
