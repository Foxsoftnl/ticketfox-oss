<?php

namespace Tests\Feature\Assets;

use App\Models\Asset;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Services\AssetService;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class AssetUniqueFieldTest extends TestCase
{
    use InteractsWithTenant;

    private function make(AssetType $type, string $serial): Asset
    {
        return app(AssetService::class)->save(new Asset, $type, ['data' => ['serienummer' => $serial]], $this->fullRightsUser());
    }

    private function fails(AssetType $type, string $serial): ?string
    {
        try {
            $this->make($type, $serial);

            return null;
        } catch (ValidationException $e) {
            return $e->errors()['data.serienummer'][0] ?? 'fout';
        }
    }

    public function test_unique_within_template_or_over_all_templates()
    {
        $field = AssetField::create(['key' => 'serienummer', 'label' => 'Serienummer', 'type' => 'text', 'unique' => 'all']);
        $layout = [['kind' => 'fields', 'title' => 'Apparaat', 'fields' => [['key' => 'serienummer', 'required' => false]]]];
        $laptop = AssetType::create(['name' => 'Laptop', 'number_prefix' => 'LAP-', 'auto_number' => true, 'layout' => $layout]);
        $monitor = AssetType::create(['name' => 'Monitor', 'number_prefix' => 'MON-', 'auto_number' => true, 'layout' => $layout]);

        $first = $this->make($laptop, 'ABC123');
        // Over alle sjablonen: ook bij een andere soort dubbel, hoofdletters/spaties maken niet uit
        $this->assertStringContainsString("al in gebruik bij {$first->number} (Laptop)", (string) $this->fails($monitor, ' abc123 '));
        // Ook gearchiveerde assets tellen mee
        $first->archive();
        $this->assertStringContainsString('gearchiveerd', (string) $this->fails($laptop, 'ABC123'));
        // Bestaande asset opnieuw opslaan met zijn eigen nummer: geen fout
        app(AssetService::class)->save($first->fresh(), $laptop, ['data' => ['serienummer' => 'ABC123']], $this->fullRightsUser());

        // Binnen dit sjabloon: andere soort mag hetzelfde, zelfde soort niet
        $field->update(['unique' => 'type']);
        $this->assertNull($this->fails($monitor, 'ABC123'));
        $this->assertNotNull($this->fails($laptop, 'ABC123'));

        // Niet uniek: alles mag
        $field->update(['unique' => null]);
        $this->assertNull($this->fails($laptop, 'ABC123'));
    }
}
