<?php

namespace Tests\Feature\Assets;

use App\Models\AssetDataset;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Support\AssetTemplateTransfer;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class AssetTemplateTransferTest extends TestCase
{
    use InteractsWithTenant;

    public function test_export_and_import_selected_types_with_fields_options_and_datasets()
    {
        $this->actingAs($this->fullRightsUser());
        AssetField::create(['key' => 'merk', 'label' => 'Merk', 'type' => 'lookup', 'options' => ['Dell', 'HP']]);
        AssetField::create(['key' => 'kleur', 'label' => 'Kleur', 'type' => 'text']);
        $ds = AssetDataset::create(['name' => 'Licenties', 'columns' => [['key' => 'naam', 'label' => 'Naam', 'type' => 'text']]]);
        AssetType::create(['name' => 'Laptop', 'icon' => 'laptop', 'number_prefix' => 'LAP-', 'summary_template' => '{merk}', 'layout' => AssetType::normalizeLayout([
            ['kind' => 'fields', 'title' => 'Details', 'fields' => [['key' => 'merk', 'required' => true], ['key' => 'kleur']]],
            ['kind' => 'dataset', 'title' => 'Licenties', 'dataset_id' => $ds->id],
        ])]);
        AssetType::create(['name' => 'Telefoon', 'icon' => 'phone', 'layout' => AssetType::normalizeLayout([['kind' => 'fields', 'title' => 'Details', 'fields' => [['key' => 'merk']]]])]);

        $res = $this->get('/assets/sjablonen/exporteren');
        $res->assertOk();
        $data = json_decode($res->streamedContent(), true);
        $this->assertSame('ticketfox-middelsoorten', $data['format']);
        $this->assertSame(['Laptop', 'Telefoon'], array_column($data['types'], 'name'));
        $this->assertSame(['Dell', 'HP'], $data['fields']['merk']['options']);

        // Andere omgeving nabootsen: alles weg, 'kleur' bestaat daar als ander soort veld, 'merk' met andere keuzes
        AssetType::query()->delete();
        AssetDataset::query()->delete();
        AssetField::query()->delete();
        AssetField::create(['key' => 'kleur', 'label' => 'Kleur', 'type' => 'number']);
        AssetField::create(['key' => 'merk', 'label' => 'Merk', 'type' => 'lookup', 'options' => ['Apple']]);
        AssetType::create(['name' => 'Telefoon', 'icon' => 'phone', 'layout' => AssetType::normalizeLayout([])]);

        // Alleen aangevinkte; bestaande Telefoon niet bijwerken
        $this->post('/assets/sjablonen/importeren', ['data' => json_encode($data), 'names' => ['Laptop', 'Telefoon'], 'update' => [], 'merge_options' => true])
            ->assertRedirect();
        $laptop = AssetType::where('name', 'Laptop')->sole();
        $this->assertSame(['merk', 'kleur_2'], $laptop->fieldKeys(), 'Ander soort veld met dezelfde sleutel krijgt een nieuwe sleutel');
        $this->assertSame(['Apple', 'Dell', 'HP'], AssetField::where('key', 'merk')->value('options'), 'Keuzelijst aangevuld');
        $this->assertSame('Licenties', AssetDataset::find($laptop->datasetIds()[0])->name);
        $this->assertSame([], AssetType::where('name', 'Telefoon')->sole()->fieldKeys(), 'Bestaande niet bijgewerkt');

        // Geen geldig bestand
        $this->post('/assets/sjablonen/importeren', ['data' => '{"x":1}', 'names' => ['Laptop']])->assertSessionHasErrors('file');
        $this->assertInstanceOf(AssetTemplateTransfer::class, new AssetTemplateTransfer);
    }
}
