<?php

namespace Tests\Feature;

use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\KnowledgeItem;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Zoeken bovenin: Algemeen (zonder meldingen/wijzigingen/problemen, met kennisitems), filter Gearchiveerd, kennisitems aan wijziging. */
class SearchModesTest extends TestCase
{
    use InteractsWithTenant;

    public function test_general_search_finds_knowledge_but_not_changes()
    {
        $this->actingAs($this->fullRightsUser());
        Change::create(['kind' => 'simple', 'subject' => 'SSP designer vernieuwen', 'phase' => 'request']);
        $ki = KnowledgeItem::forceCreate(['number' => 'KI 000901', 'title' => 'SSP designer gebruiken', 'status' => 'in_use', 'ssp' => 'visible']);

        $groups = collect($this->getJson('/zoeken?q=designer')->assertOk()->json());
        $this->assertSame(['kennis'], $groups->pluck('resource')->all());
        $this->assertSame("/kennis/{$ki->id}", $groups[0]['items'][0]['url']);
    }

    public function test_archived_filter_for_changes_and_knowledge_link()
    {
        $this->actingAs($this->fullRightsUser());
        $open = Change::create(['kind' => 'simple', 'subject' => 'Printer vervangen', 'phase' => 'request']);
        $old = Change::create(['kind' => 'simple', 'subject' => 'Printer opruimen', 'phase' => 'closed']);
        $old->forceFill(['archived_at' => now()])->save();

        $ids = fn ($status) => collect($this->getJson('/zoeken/kaarten/wijzigingen?q=printer&status='.$status)->json('items'))->pluck('id')->all();
        $this->assertSame([$open->id], $ids('open'));
        $this->assertSame([$old->id], $ids('gearchiveerd'));
        $this->assertSame([], $ids('gereed'));

        $ki = KnowledgeItem::forceCreate(['number' => 'KI 000902', 'title' => 'Handleiding printer', 'status' => 'in_use', 'ssp' => 'hidden']);
        $this->post("/wijzigingen/{$open->id}/kennis", ['ids' => [$ki->id]])->assertRedirect();
        $this->get("/wijzigingen/{$open->id}")->assertInertia(fn ($p) => $p->where('change.knowledge.0.id', $ki->id));
        $this->delete("/wijzigingen/{$open->id}/kennis/{$ki->id}")->assertRedirect();
        $this->assertSame(0, $open->knowledgeItems()->count());
    }

    public function test_general_search_shows_card_when_the_complete_number_is_pasted()
    {
        $this->actingAs($this->fullRightsUser());
        $c = Change::create(['kind' => 'simple', 'subject' => 'Router aanpassen', 'phase' => 'request']);
        $number = $c->fresh()->number;

        // Deel van het nummer: niets uit Wijzigingen
        $partial = collect($this->getJson('/zoeken?q='.urlencode(substr($number, 0, 4)))->json());
        $this->assertFalse($partial->contains('resource', 'wijzigingen'));

        // Volledig nummer (ook met andere spaties/kleine letters): wel
        foreach ([$number, strtolower(str_replace(' ', '', $number)), ' '.$number.' '] as $q) {
            $groups = collect($this->getJson('/zoeken?q='.urlencode($q))->assertOk()->json());
            $hit = $groups->firstWhere('resource', 'wijzigingen');
            $this->assertNotNull($hit, $q);
            $this->assertSame("/wijzigingen/{$c->id}", $hit['items'][0]['url']);
        }
    }

    public function test_changes_mode_with_activity_number_shows_activity_and_its_change()
    {
        $this->actingAs($this->fullRightsUser());
        $c = Change::create(['kind' => 'extended', 'subject' => 'Back-upserver', 'phase' => 'progress']);
        $a = ChangeActivity::create(['change_id' => $c->id, 'subject' => 'Router aanpassen', 'kind' => 'normal', 'phase' => 'progress']);
        $number = $a->fresh()->number;

        $items = collect($this->getJson('/zoeken/kaarten/wijzigingen?q='.urlencode($number))->assertOk()->json('items'));
        $this->assertSame("/activiteiten/{$a->id}", $items[0]['url']);
        $this->assertTrue($items->contains('url', "/wijzigingen/{$c->id}"));
    }
}
