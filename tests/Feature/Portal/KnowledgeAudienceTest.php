<?php

namespace Tests\Feature\Portal;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\Location;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\PersonGroup;
use App\Models\PortalService;
use App\Models\Setting;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/**
 * "Beschikbaar voor" bij kennisitems en nieuws in de selfserviceportal: per organisatie, vestiging en persoonsgroep.
 * Leeg = iedereen; direct openen van een item dat niet voor jou is geeft 404.
 */
class KnowledgeAudienceTest extends TestCase
{
    use InteractsWithTenant;

    private Organisation $duinwijk;

    private Organisation $other;

    private Location $stadhuis;

    private PersonGroup $ict;

    private Person $anna;

    private Person $bram;

    private KnowledgeFolder $folder;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        Setting::put('portal.settings', ['access' => 'all']);
        $this->duinwijk = Organisation::create(['name' => 'Gemeente Duinwijk']);
        $this->other = Organisation::create(['name' => 'Bakkerij De Korst']);
        $this->stadhuis = Location::create(['name' => 'Stadhuis', 'organisation_id' => $this->duinwijk->id]);
        $this->ict = PersonGroup::create(['name' => 'ICT-contactpersonen']);
        // Anna: Duinwijk, vestiging Stadhuis, in de persoonsgroep; Bram: andere organisatie
        $this->anna = Person::create(['first_name' => 'Anna', 'last_name' => 'de Vries', 'email' => 'anna@duinwijk.test', 'ssp_access' => true,
            'organisation_id' => $this->duinwijk->id, 'location_id' => $this->stadhuis->id]);
        $this->anna->personGroups()->attach($this->ict->id);
        $this->bram = Person::create(['first_name' => 'Bram', 'last_name' => 'Bakker', 'email' => 'bram@korst.test', 'ssp_access' => true,
            'organisation_id' => $this->other->id]);
        $this->folder = KnowledgeFolder::create(['name' => 'Algemeen']);
    }

    private function item(string $title, array $audience = [], array $extra = []): KnowledgeItem
    {
        static $n = 0;

        return KnowledgeItem::query()->forceCreate($audience + $extra + ['number' => 'KI 9'.(++$n), 'title' => $title, 'folder_id' => $this->folder->id,
            'status' => 'in_use', 'ssp' => 'visible', 'description' => '<p>'.$title.' uitleg</p>']);
    }

    private function as(Person $p): void
    {
        $this->actingAs($p, 'portal');
    }

    public function test_items_per_organisation_location_and_person_group()
    {
        $everyone = $this->item('Wachtwoord wijzigen');
        $org = $this->item('Thuiswerken Duinwijk', ['organisation_ids' => [$this->duinwijk->id]]);
        $loc = $this->item('Printer stadhuis', ['location_ids' => [$this->stadhuis->id]]);
        $group = $this->item('Beheerinstructie', ['person_group_ids' => [$this->ict->id]]);
        // Organisatie én persoonsgroep: allebei nodig
        $both = $this->item('Alleen ICT Korst', ['organisation_ids' => [$this->other->id], 'person_group_ids' => [$this->ict->id]]);

        $this->as($this->anna);
        foreach ([$everyone, $org, $loc, $group] as $k) {
            $this->get("/portaal/kennis/{$k->id}")->assertOk();
        }
        $this->get("/portaal/kennis/{$both->id}")->assertNotFound();
        $this->get("/portaal/kennis?map={$this->folder->id}")->assertInertia(fn ($p) => $p->has('items', 4));

        $this->as($this->bram);
        $this->get("/portaal/kennis/{$everyone->id}")->assertOk();
        foreach ([$org, $loc, $group, $both] as $k) {
            $this->get("/portaal/kennis/{$k->id}")->assertNotFound();
        }
        $this->get("/portaal/kennis?map={$this->folder->id}")->assertInertia(fn ($p) => $p->has('items', 1)->where('items.0.id', $everyone->id));
    }

    public function test_search_and_news_follow_the_audience()
    {
        $this->item('Printer installeren algemeen');
        $this->item('Printer installeren Duinwijk', ['organisation_ids' => [$this->duinwijk->id]]);
        $news = fn (string $t, array $a = []) => $this->item($t, $a, ['is_news' => true]);
        $news('Storing e-mail opgelost');
        $news('Verhuizing stadhuis', ['location_ids' => [$this->stadhuis->id]]);

        $this->as($this->bram);
        $this->get('/portaal/kennis?q=printer')->assertInertia(fn ($p) => $p->has('rows', 1));
        $this->get('/portaal/zoeken?q=printer')->assertOk()->assertInertia(fn ($p) => $p->where('knowledge', fn ($k) => count($k) === 1));
        $this->get('/portaal/nieuws')->assertInertia(fn ($p) => $p->has('rows', 1)->where('rows.0.title', 'Storing e-mail opgelost'));

        $this->as($this->anna);
        $this->get('/portaal/kennis?q=printer')->assertInertia(fn ($p) => $p->has('rows', 2));
        $this->get('/portaal/nieuws')->assertInertia(fn ($p) => $p->has('rows', 2));
    }

    public function test_operator_saves_audience_and_overview_shows_it()
    {
        $this->actingAs($this->fullRightsUser());
        $this->post('/kennis', ['title' => 'Alleen voor Duinwijk', 'status' => 'in_use', 'ssp' => 'visible',
            'organisation_ids' => [$this->duinwijk->id], 'location_ids' => [$this->stadhuis->id], 'person_group_ids' => []])->assertRedirect();
        $k = KnowledgeItem::query()->where('title', 'Alleen voor Duinwijk')->sole();
        $this->assertSame([$this->duinwijk->id], $k->organisation_ids);
        $this->assertSame([$this->stadhuis->id], $k->location_ids);
        $this->assertNull($k->person_group_ids);

        $this->get("/kennis/{$k->id}")->assertInertia(fn ($p) => $p->where('values.audience.specific', true)
            ->where('values.audience.organisations.0.label', 'Gemeente Duinwijk')->where('values.audience.locations.0.label', 'Stadhuis'));
        $this->get('/kennis')->assertInertia(fn ($p) => $p->where('items.0.audience', 'Gemeente Duinwijk, Stadhuis'));

        // Terug naar iedereen
        $this->put("/kennis/{$k->id}", ['title' => 'Alleen voor Duinwijk', 'status' => 'in_use', 'ssp' => 'visible',
            'organisation_ids' => [], 'location_ids' => [], 'person_group_ids' => []])->assertSessionHasNoErrors();
        $this->assertFalse($k->fresh()->hasAudience());
        $this->get('/kennis')->assertInertia(fn ($p) => $p->where('items.0.audience', null));
    }

    public function test_portal_services_can_be_limited_to_a_location()
    {
        $svc = PortalService::create(['name' => 'Stadhuis-printers', 'icon' => 'key', 'active' => true, 'location_ids' => [$this->stadhuis->id]]);
        $this->assertTrue($svc->fresh()->audienceAllows($this->anna));
        $this->assertFalse($svc->fresh()->audienceAllows($this->bram));
        $this->assertSame([$svc->id], PortalService::query()->forAudience($this->anna)->pluck('id')->all());
        $this->assertSame([], PortalService::query()->forAudience($this->bram)->pluck('id')->all());

        $this->actingAs($this->fullRightsUser());
        $this->put("/portaaldiensten/{$svc->id}", ['name' => 'Stadhuis-printers', 'icon' => 'key', 'active' => true, 'location_ids' => [$this->stadhuis->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame([$this->stadhuis->id], $svc->fresh()->location_ids);
    }
}
