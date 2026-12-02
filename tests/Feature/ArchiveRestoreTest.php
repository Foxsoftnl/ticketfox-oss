<?php

namespace Tests\Feature;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\ActionEvent;
use App\Models\ChangeTemplate;
use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\LookupValue;
use App\Models\MailAction;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\StandardSolution;
use App\Models\Ticket;
use App\Services\TicketService;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Overal: gearchiveerde kaarten zijn terug te vinden en te herstellen. */
class ArchiveRestoreTest extends TestCase
{
    use InteractsWithTenant;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $this->actingAs($this->fullRightsUser());
    }

    private function cycle(string $overview, string $base, string $restore, string $card, string $idProp): void
    {
        $this->post("{$base}/archiveren")->assertRedirect();
        $this->get($overview)->assertInertia(fn (Assert $p) => $p->where('archivedCount', fn ($n) => $n >= 1));
        $this->get($overview.(str_contains($overview, '?') ? '&' : '?').'gearchiveerd=1')->assertInertia(fn (Assert $p) => $p->where('archived', true));
        $this->get($card)->assertInertia(fn (Assert $p) => $p->where("{$idProp}.archived_at", fn ($d) => $d !== null)->where('canRestore', true));
        $this->post($restore)->assertRedirect();
        $this->get($card)->assertInertia(fn (Assert $p) => $p->where("{$idProp}.archived_at", null));
    }

    public function test_standard_solutions_change_templates_and_actions()
    {
        $s = StandardSolution::create(['name' => 'Printer resetten', 'lines' => [1]]);
        $this->cycle('/standaardoplossingen', "/standaardoplossingen/{$s->id}", "/standaardoplossingen/{$s->id}/herstellen", "/standaardoplossingen/{$s->id}", 'solution');
        $this->get('/standaardoplossingen?gearchiveerd=1')->assertInertia(fn (Assert $p) => $p->has('rows', 0));

        $t = ChangeTemplate::create(['name' => 'Laptop uitgeven', 'kind' => 'simple']);
        $this->cycle('/wijzigingssjablonen', "/wijzigingssjablonen/{$t->id}", "/wijzigingssjablonen/{$t->id}/herstellen", "/wijzigingssjablonen/{$t->id}", 'template');

        $a = MailAction::create(['name' => 'Bevestiging', 'to' => '[E-mail_aanmelder]', 'subject' => 'x', 'body' => '<p>x</p>']);
        $this->cycle('/actiebeheer', "/actiebeheer/acties/{$a->id}", "/actiebeheer/acties/{$a->id}/herstellen", "/actiebeheer/acties/{$a->id}", 'action');
        $e = ActionEvent::create(['name' => 'Nieuwe melding', 'trigger' => 'created']);
        $this->cycle('/actiebeheer?tab=gebeurtenissen', "/actiebeheer/gebeurtenissen/{$e->id}", "/actiebeheer/gebeurtenissen/{$e->id}/herstellen", "/actiebeheer/gebeurtenissen/{$e->id}", 'event');
    }

    public function test_archive_reason_is_stored_shown_and_cleared_on_restore()
    {
        $defect = LookupValue::create(['list' => 'archive_reasons', 'name' => 'Afgevoerd']);
        $other = LookupValue::create(['list' => 'impacts', 'name' => 'Geen reden']);

        // Kaarten via de algemene resource (organisatie): reden komt op de kaart
        $org = Organisation::create(['name' => 'Oud bedrijf']);
        $this->post("/organisaties/{$org->id}/archiveren", ['archive_reason_id' => $other->id])->assertSessionHasErrors('archive_reason_id');
        $this->post("/organisaties/{$org->id}/archiveren", ['archive_reason_id' => $defect->id])->assertRedirect();
        $this->assertSame($defect->id, $org->fresh()->archive_reason_id);
        $this->get("/organisaties/{$org->id}")->assertInertia(fn (Assert $p) => $p->where('record.archive_reason', 'Afgevoerd')
            ->where('history', function ($rows) {
                $row = collect($rows)->firstWhere('event', 'archived');

                return $row && collect($row['changes'])->contains(fn ($c) => $c['f'] === 'Reden voor archiveren' && $c['n'] === 'Afgevoerd');
            })
            ->where('archiveReasons', fn ($r) => collect($r)->contains('label', 'Afgevoerd') && ! collect($r)->contains('label', 'Geen reden')));

        // Banner van een standaardoplossing toont de reden; herstellen wist hem
        $s = StandardSolution::create(['name' => 'Printer resetten', 'lines' => [1]]);
        $this->post("/standaardoplossingen/{$s->id}/archiveren", ['archive_reason_id' => $defect->id])->assertRedirect();
        $this->get("/standaardoplossingen/{$s->id}")->assertInertia(fn (Assert $p) => $p->where('solution.archive_reason', 'Afgevoerd'));
        $this->post("/standaardoplossingen/{$s->id}/herstellen")->assertRedirect();
        $this->assertNull($s->fresh()->archive_reason_id);

        // Zonder reden archiveren blijft mogelijk (bv. oude koppelingen)
        $this->post("/standaardoplossingen/{$s->id}/archiveren")->assertRedirect();
        $this->assertNotNull($s->fresh()->archived_at);
    }

    public function test_knowledge_folders()
    {
        $parent = KnowledgeFolder::create(['name' => 'Hardware']);
        $empty = KnowledgeFolder::create(['name' => 'Oud', 'parent_id' => $parent->id]);
        KnowledgeItem::query()->forceCreate(['number' => 'KI 0001', 'title' => 'x', 'folder_id' => $parent->id]);

        $this->post("/kennis/mappen/{$parent->id}/archiveren")->assertStatus(422);
        $this->post("/kennis/mappen/{$empty->id}/archiveren")->assertRedirect();
        $this->get('/kennis')->assertInertia(fn (Assert $p) => $p->where('folders.0.children', []));
        $this->get('/kennis?gearchiveerd=1')->assertInertia(fn (Assert $p) => $p->where('folders.0.children.0.archived', true));
        $this->post("/kennis/mappen/{$empty->id}/herstellen")->assertRedirect();
        $this->assertNull($empty->fresh()->archived_at);
    }

    public function test_archived_cards_are_read_only_until_restored()
    {
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line']]);
        $ticket = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_name' => 'Spam', 'subject' => 'Spam', 'operator_group_id' => $group->id], null);
        $ticket->archive();
        $org = Organisation::create(['name' => 'Oud bv']);
        $org->archive();

        // Kaart: alleen lezen
        $this->get("/meldingen/{$ticket->id}")->assertInertia(fn (Assert $p) => $p->where('can.write', false)->where('can.archive', true));
        // Opslaan geweigerd, ook via een oud tabblad
        $this->put("/meldingen/{$ticket->id}", ['subject' => 'Gewijzigd'])->assertSessionHasErrors('archived');
        $this->assertSame('Spam', $ticket->fresh()->subject);
        $this->put("/organisaties/{$org->id}", ['name' => 'Nieuw bv'])->assertSessionHasErrors('archived');
        $this->assertSame('Oud bv', $org->fresh()->name);

        // Geen mail over een gearchiveerde melding
        $this->get("/meldingen/{$ticket->id}")->assertInertia(fn (Assert $p) => $p->where('ticket.can_mail', false));
        $this->postJson("/meldingen/{$ticket->id}/mail", ['to' => 'klant@example.com', 'subject' => 'x', 'body' => '<p>x</p>'])->assertStatus(422);

        // Na de-archiveren weer te wijzigen
        $this->post("/meldingen/{$ticket->id}/archiveren")->assertSessionHasNoErrors();
        $this->assertNull($ticket->fresh()->archived_at);
        $this->get("/meldingen/{$ticket->id}")->assertInertia(fn (Assert $p) => $p->where('can.write', true));
    }
}
