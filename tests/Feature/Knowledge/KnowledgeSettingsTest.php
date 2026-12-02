<?php

namespace Tests\Feature\Knowledge;

use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\Setting;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class KnowledgeSettingsTest extends TestCase
{
    use InteractsWithTenant;

    private KnowledgeFolder $folder;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::put('knowledge.settings', []);
        $this->actingAs($this->fullRightsUser());
        $this->folder = KnowledgeFolder::create(['name' => 'Hardware']);
    }

    private function item(array $data = []): KnowledgeItem
    {
        $this->post('/kennis', array_merge(['title' => 'Printer', 'folder_id' => $this->folder->id, 'status' => 'in_use', 'ssp' => 'hidden'], $data))
            ->assertSessionHasNoErrors();

        return KnowledgeItem::latest('id')->firstOrFail();
    }

    public function test_numbering_follows_settings()
    {
        $this->assertSame('KI 0001', $this->item()->number);

        $this->get('/instellingen/kennis-algemeen')->assertOk();
        Setting::put('knowledge.settings', ['number_prefix' => 'KB', 'number_space' => false, 'number_length' => 5, 'number_start' => 100, 'default_status' => 'concept']);
        $a = $this->item();
        $this->assertSame('KB00100', $a->number);
        $this->assertSame('KB00101', $this->item()->number);

        // Herkennen in zoekveld met het nieuwe voorvoegsel, en oude KI-nummers blijven werken
        $this->assertSame('KB00100', KnowledgeItem::normalizeNumber('kb100'));
        $this->assertSame('KI 0001', KnowledgeItem::normalizeNumber('ki-1'));
        $this->get('/kennis/nieuw')->assertInertia(fn ($p) => $p->where('values.status', 'concept'));
    }

    public function test_more_digits_pads_existing_numbers()
    {
        $a = $this->item();
        $b = $this->item();
        $other = (new KnowledgeItem(['title' => 'Oud', 'status' => 'in_use', 'ssp' => 'hidden']))->forceFill(['number' => 'TD-0007']);
        $other->save();
        $this->assertSame('KI 0002', $b->number);

        // Via de instellingen: 6 cijfers → bestaande nummers meteen aangevuld
        $values = $this->get('/instellingen/kennis-algemeen')->viewData('page')['props']['data']['values'];
        $this->put('/instellingen/kennis-algemeen', array_merge($values, ['number_length' => 6]))->assertSessionHasNoErrors();
        $this->assertSame(['KI 000001', 'KI 000002'], [$a->fresh()->number, $b->fresh()->number]);
        $this->assertSame('TD-0007', $other->fresh()->number, 'Ander voorvoegsel blijft');
        $this->assertSame('KI 000003', $this->item()->number);
        $this->assertSame(0, KnowledgeItem::padNumbers());
    }

    public function test_items_are_marked_for_review_after_months()
    {
        $old = $this->item();
        $old->timestamps = false;
        $old->forceFill(['updated_at' => now()->subMonths(13)])->save();
        $new = $this->item();
        $concept = $this->item(['status' => 'concept']);
        $concept->timestamps = false;
        $concept->forceFill(['updated_at' => now()->subMonths(13)])->save();

        Setting::put('knowledge.settings', ['review_months' => 12]);
        $this->artisan('knowledge:review', ['--tenant' => tenant('id')])->assertSuccessful();

        $this->assertSame('review', $old->fresh()->status);
        $this->assertSame('in_use', $new->fresh()->status);
        $this->assertSame('concept', $concept->fresh()->status);
        $this->get('/kennis?controle=1')->assertInertia(fn ($p) => $p->where('reviewCount', 1)->has('items', 1)->where('items.0.id', $old->id));
        // Gemarkeerd voor controle blijft bruikbaar (suggesties)
        $this->assertTrue(KnowledgeItem::usable()->whereKey($old->id)->exists());
    }
}
