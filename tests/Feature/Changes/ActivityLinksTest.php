<?php

namespace Tests\Feature\Changes;

use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\KnowledgeItem;
use App\Models\Person;
use App\Models\Problem;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Koppelingen van een activiteit (meldingen, problemen, wijzigingen, kennisitems, personen) en omgekeerd zichtbaar. */
class ActivityLinksTest extends TestCase
{
    use InteractsWithTenant;

    public function test_activity_links_both_directions()
    {
        $this->actingAs($this->fullRightsUser());
        $change = Change::create(['kind' => 'extended', 'subject' => 'Back-upserver', 'phase' => 'progress']);
        $other = Change::create(['kind' => 'simple', 'subject' => 'Router', 'phase' => 'request']);
        $a = ChangeActivity::create(['change_id' => $change->id, 'subject' => 'Router aanpassen', 'kind' => 'normal', 'phase' => 'progress']);
        $problem = Problem::create(['subject' => 'Back-up mislukt']);
        $ki = KnowledgeItem::forceCreate(['number' => 'KI 000901', 'title' => 'IP-adressen', 'status' => 'in_use', 'ssp' => 'hidden']);
        $person = Person::create(['first_name' => 'Jan', 'last_name' => 'Jansen']);

        $this->post("/activiteiten/{$a->id}/koppelingen/problemen", ['ids' => [$problem->id]])->assertSessionHasNoErrors();
        $this->post("/activiteiten/{$a->id}/koppelingen/kennis", ['ids' => [$ki->id]])->assertSessionHasNoErrors();
        $this->post("/activiteiten/{$a->id}/koppelingen/wijzigingen", ['ids' => [$other->id]])->assertSessionHasNoErrors();
        $this->post("/activiteiten/{$a->id}/koppelingen/personen", ['ids' => [$person->id]])->assertSessionHasNoErrors();
        // Nogmaals: geen dubbele koppeling of tijdlijnregel
        $this->post("/activiteiten/{$a->id}/koppelingen/problemen", ['ids' => [$problem->id]]);
        $this->assertSame(1, $a->cardActions()->where('body', 'like', 'Probleem gekoppeld%')->count());

        $this->get("/activiteiten/{$a->id}")->assertInertia(fn ($p) => $p->where('activity.links_cards.problemen.0.id', $problem->id)
            ->where('activity.links_cards.personen.0.title', $person->display_name));
        $this->get("/problemen/{$problem->id}")->assertInertia(fn ($p) => $p->where('problem.activities.0.id', $a->id));
        $this->get("/kennis/{$ki->id}")->assertInertia(fn ($p) => $p->where('item.activities.0.id', $a->id));
        $this->get("/wijzigingen/{$other->id}")->assertInertia(fn ($p) => $p->where('change.linked_activities.0.id', $a->id));

        $this->delete("/activiteiten/{$a->id}/koppelingen/problemen/{$problem->id}");
        $this->get("/problemen/{$problem->id}")->assertInertia(fn ($p) => $p->where('problem.activities', []));
    }
}
