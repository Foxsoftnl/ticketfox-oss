<?php

namespace Tests\Feature;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\Setting;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class SettingsTransferTest extends TestCase
{
    use InteractsWithTenant;

    public function test_export_and_import_categories_lookups_and_matrix_by_name()
    {
        app(SeedTicketDefaults::class)();
        $this->actingAs($this->fullRightsUser());
        $this->get('/instellingen/overzetten')->assertOk();
        $hw = Category::create(['name' => 'Werkplek / hardware', 'keywords' => 'laptop, pc']);
        Category::create(['name' => 'Printer', 'parent_id' => $hw->id]);
        $p1 = LookupValue::query()->list('priorities')->orderBy('position')->first();
        $twoHours = LookupValue::create(['list' => 'durations', 'name' => '2 uur', 'meta' => ['minutes' => 120]]);
        $p1->update(['meta' => ['duration_id' => $twoHours->id, 'color' => '#ff0000']]);

        $res = $this->get('/instellingen/overzetten/exporteren?parts[]=categories&parts[]=lookups.priorities&parts[]=lookups.durations&parts[]=matrix');
        $data = json_decode($res->streamedContent(), true);
        $this->assertSame('ticketfox-inrichting', $data['format']);
        $this->assertSame('2 uur', collect($data['lookups']['priorities'])->firstWhere('name', $p1->name)['meta']['duration_id'], 'Verwijzing op naam');
        $this->assertArrayNotHasKey('statuses', $data['lookups']);

        // Andere omgeving nabootsen: categorieën weg, doorlooptijd onder een ander id
        Category::query()->delete();
        $twoHours->delete();
        $other = LookupValue::create(['list' => 'durations', 'name' => 'Iets anders']);

        $this->post('/instellingen/overzetten/importeren', ['data' => json_encode($data), 'parts' => ['categories', 'lookups.durations', 'lookups.priorities']])
            ->assertSessionHas('notice', fn ($n) => $n['title'] === 'Import klaar');
        $this->assertSame(['Printer'], Category::where('name', 'Werkplek / hardware')->sole()->children()->pluck('name')->all());
        $newTwo = LookupValue::query()->list('durations')->where('name', '2 uur')->sole();
        $this->assertNotSame($other->id, $newTwo->id);
        $this->assertSame($newTwo->id, $p1->fresh()->meta['duration_id'], 'Prioriteit verwijst naar de doorlooptijd van deze omgeving');

        // Nog een keer importeren: niets dubbel
        $this->post('/instellingen/overzetten/importeren', ['data' => json_encode($data), 'parts' => ['categories']]);
        $this->assertSame(1, Category::where('name', 'Werkplek / hardware')->count());
        $this->post('/instellingen/overzetten/importeren', ['data' => '{"format":"x"}', 'parts' => ['categories']])->assertSessionHasErrors('file');
        $this->assertNotNull(Setting::get('tickets.priority_matrix'));
    }
}
