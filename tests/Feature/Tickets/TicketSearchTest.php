<?php

namespace Tests\Feature\Tickets;

use App\Http\Controllers\TicketSearchController;
use App\Models\Change;
use App\Models\Organisation;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class TicketSearchTest extends TestCase
{
    use InteractsWithTenant;

    private function ticket(array $data, ?string $action = null): Ticket
    {
        static $n = 0;
        $t = Ticket::query()->forceCreate($data + ['number' => 'Z'.(++$n), 'line' => 1, 'subject' => 'Melding '.$n]);
        if ($action) {
            DB::table('ticket_actions')->insert(['ticket_id' => $t->id, 'type' => 'action', 'body' => $action, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $t;
    }

    public function test_full_text_search_in_subject_and_actions()
    {
        $this->actingAs($this->fullRightsUser());
        $a = $this->ticket(['subject' => 'Printer op de 2e verdieping'], '<p>De <b>papierlade</b> zat vast, opgelost door de klep te openen.</p>');
        $b = $this->ticket(['subject' => 'Outlook start niet', 'completed_at' => now()], '<p>Profiel opnieuw aangemaakt, daarna werkte de printers weer</p>');
        $this->ticket(['subject' => 'Iets anders'], '<p>Niets relevants</p>');
        $second = $this->ticket(['subject' => 'Printer tweede lijn', 'line' => 2]);

        // Stam + voorvoegsel: "printers" vindt "printer", ook in acties; ook gereedgemelde meldingen
        $r = $this->getJson('/zoeken/meldingen?q=printers')->assertOk()->json();
        $this->assertEqualsCanonicalizing([$a->id, $b->id, $second->id], array_column($r['items'], 'id'));

        // Woord in een actie: fragment met markering, HTML uit de actie is weg
        $r = $this->getJson('/zoeken/meldingen?q=papierla')->json();
        $this->assertSame([$a->id], array_column($r['items'], 'id'));
        $this->assertStringContainsString('<mark>papierlade</mark>', $r['items'][0]['snippet']);
        $this->assertStringNotContainsString('<b>', $r['items'][0]['snippet']);

        // Alle woorden moeten voorkomen; status-filter
        $this->assertSame(0, $this->getJson('/zoeken/meldingen?q=printer+outlook+banaan')->json('total'));
        $this->assertSame([$b->id], array_column($this->getJson('/zoeken/meldingen?q=printers&status=gereed')->json('items'), 'id'));
        // Gereed toont ook afgemelde meldingen; gearchiveerde staan apart onder Gearchiveerd; Open toont geen van beide
        $closed = $this->ticket(['subject' => 'Printer afgemeld', 'completed_at' => now(), 'closed_at' => now()]);
        $archived = $this->ticket(['subject' => 'Printer gearchiveerd', 'archived_at' => now()]);
        $done = array_column($this->getJson('/zoeken/meldingen?q=printer&status=gereed')->json('items'), 'id');
        $this->assertContains($closed->id, $done);
        $this->assertNotContains($archived->id, $done);
        $this->assertSame([$archived->id], array_column($this->getJson('/zoeken/meldingen?q=printer&status=gearchiveerd')->json('items'), 'id'));
        $this->assertNotContains($archived->id, array_column($this->getJson('/zoeken/meldingen?q=printer&status=open')->json('items'), 'id'));

        // Zin tussen aanhalingstekens
        $this->assertSame([$a->id], array_column($this->getJson('/zoeken/meldingen?q='.urlencode('"klep te openen"'))->json('items'), 'id'));

        // Rare invoer breekt de query niet
        $this->getJson('/zoeken/meldingen?q='.urlencode("'):* & | !"))->assertOk()->assertJson(['total' => 0]);
    }

    public function test_only_lines_the_operator_may_read()
    {
        $this->ticket(['subject' => 'Printer eerste lijn']);
        $this->ticket(['subject' => 'Printer tweede lijn', 'line' => 2]);
        $u = User::factory()->create();
        $u->permissionGroups()->attach(PermissionGroup::create(['name' => 'Eerste', 'permissions' => ['tickets.first_line' => ['read']]]));

        $r = $this->actingAs($u)->getJson('/zoeken/meldingen?q=printer')->json();
        $this->assertSame(1, $r['total']);
        $this->assertSame(1, $r['items'][0]['line']);
        $this->assertSame('printer:* & (papier <-> vast)', TicketSearchController::tsquery('Printer "papier vast"'));
    }

    public function test_ticket_number_general_search_fields_and_results_overview()
    {
        $this->actingAs($this->fullRightsUser());
        $exact = $this->ticket(['number' => '26 11 25 011', 'subject' => 'Netwerk traag']);
        $other = $this->ticket(['number' => '26 11 25 012', 'subject' => 'Printer stuk', 'caller_name' => 'Jansen']);

        // Melding zoeken: op meldingnummer (met of zonder spaties), exact bovenaan
        $items = $this->getJson('/zoeken/meldingen?q='.urlencode('26 11 25 011'))->assertOk()->json('items');
        $this->assertSame($exact->id, $items[0]['id']);
        $this->assertSame($exact->id, $this->getJson('/zoeken/meldingen?q=261125011')->json('items.0.id'));

        // Algemeen zoeken: geen meldingen op woorden (daarvoor is de stand Meldingen), wél als het volledige nummer is geplakt
        $groups = collect($this->getJson('/zoeken?q='.urlencode('26 11 25 011'))->json());
        $this->assertSame("/meldingen/{$exact->id}", $groups->firstWhere('resource', 'meldingen')['items'][0]['url']);
        $this->assertNull(collect($this->getJson('/zoeken?q=Netwerk')->json())->firstWhere('resource', 'meldingen'));

        // Zoekvelden: bevat / begint met / is gelijk aan
        $ids = fn (array $p) => collect($this->get('/meldingen/zoekresultaten?'.http_build_query($p))->assertOk()->viewData('page')['props']['rows'])->pluck('id')->all();
        $this->assertSame([$other->id], $ids(['velden' => ['omschrijving' => ['op' => 'bevat', 'waarde' => 'stuk']]]));
        $this->assertSame([], $ids(['velden' => ['omschrijving' => ['op' => 'begint', 'waarde' => 'stuk']]]));
        $this->assertSame([$other->id], $ids(['velden' => ['aanmelder' => ['op' => 'gelijk', 'waarde' => 'jansen']]]));
        // Zoekresultaten als overzicht, op overeenkomst
        $this->assertSame($exact->id, $ids(['q' => '26 11 25 01'])[0] ?? null);
        $this->get('/meldingen/zoeken?q=printer')->assertOk();

        // Aanmelder uit Personen
        $person = Person::create(['first_name' => 'Marga', 'last_name' => 'Ligthart', 'number' => 'P-77']);
        $byCaller = $this->ticket(['caller_id' => $person->id, 'subject' => 'Scherm zwart']);
        $this->assertSame($byCaller->id, $this->getJson('/zoeken/meldingen?q=ligthart')->json('items.0.id'));
        $this->assertSame('Marga Ligthart', $this->getJson('/zoeken/meldingen?q=marga')->json('items.0.caller'));
    }

    public function test_change_and_problem_search_and_advanced_search_kinds()
    {
        $this->actingAs($this->fullRightsUser());
        $change = Change::create(['subject' => 'Firewallregel aanpassen', 'kind' => 'simple', 'request' => 'Poort 443 openzetten voor de webserver']);
        $problem = Problem::create(['subject' => 'Printers vallen uit', 'cause' => 'Verouderde driver op de printserver']);

        $this->assertSame($change->id, $this->getJson('/zoeken/kaarten/wijzigingen?q=webserver')->assertOk()->json('items.0.id'));
        $this->assertSame($change->id, $this->getJson('/zoeken/kaarten/wijzigingen?q='.urlencode($change->number))->json('items.0.id'));
        $this->assertSame($problem->id, $this->getJson('/zoeken/kaarten/problemen?q=driver')->assertOk()->json('items.0.id'));

        $kinds = collect($this->get('/zoeken/uitgebreid?soort=problemen')->assertOk()->viewData('page')['props']);
        $this->assertSame('problemen', $kinds['kind']);
        $this->assertContains('wijzigingen', collect($kinds['kinds'])->pluck('key')->all());
    }

    public function test_advanced_search_fields_for_other_card_types()
    {
        $this->actingAs($this->fullRightsUser());
        $a = Change::create(['subject' => 'Firewall', 'kind' => 'simple']);
        $b = Change::create(['subject' => 'Firewall nieuw', 'kind' => 'simple']);
        Change::whereKey($b->id)->update(['phase' => 'progress']);
        $rows = fn (string $url) => collect($this->get($url)->assertOk()->viewData('page')['props']['rows'])->pluck('id')->all();
        $this->assertSame([$b->id], $rows('/zoeken/uitgebreid/wijzigingen/resultaten?'.http_build_query(['q' => 'firewall', 'velden' => ['fase' => ['op' => 'gelijk', 'waarde' => 'progress']]])));

        $org = Organisation::create(['name' => 'Gemeente Alkmaar']);
        $p = Person::create(['last_name' => 'Bakker', 'number' => uniqid(), 'organisation_id' => $org->id]);
        Person::create(['last_name' => 'Bakker', 'number' => uniqid()]);
        $this->assertSame([$p->id], $rows('/zoeken/uitgebreid/personen/resultaten?'.http_build_query(['velden' => ['naam' => ['op' => 'bevat', 'waarde' => 'bakker'], 'organisatie' => ['op' => 'begint', 'waarde' => 'gemeente']]])));

        // Assets en kennisitems: via hun eigen overzicht
        $this->get('/zoeken/uitgebreid/assets/resultaten?q=PC')->assertRedirect('/assets?zoekresultaten=1&archief=alle');
        $this->get('/zoeken/uitgebreid/kennis/resultaten?'.http_build_query(['velden' => ['status' => ['op' => 'gelijk', 'waarde' => 'in_use']]]))->assertRedirect();
        $this->assertArrayHasKey('wijzigingen', $this->get('/zoeken/uitgebreid')->viewData('page')['props']['kindFields']);
    }
}
