<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedAssetDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class MajorTicketsTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    private Person $caller;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line']]);
        $admin = $this->fullRightsUser();
        $admin->operatorGroups()->attach($this->group);
        $this->actingAs($admin);
        $this->caller = Person::create(['last_name' => 'Jansen', 'number' => 'K1']);
    }

    private function lv(string $name): int
    {
        return LookupValue::where('name', $name)->value('id');
    }

    private function ticket(array $extra = []): Ticket
    {
        $this->post('/meldingen', array_merge([
            'line' => 1, 'caller_id' => $this->caller->id, 'subject' => 'Internet ligt eruit',
            'ticket_type_id' => $this->lv('Storing'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => $this->lv('Team'), 'urgency_id' => $this->lv('Laag'), 'operator_group_id' => $this->group->id,
            'request' => '<p>Geen internet</p>',
        ], $extra))->assertSessionHasNoErrors();

        return Ticket::latest('id')->firstOrFail();
    }

    public function test_major_created_from_ticket_links_the_source()
    {
        $source = $this->ticket();
        $values = $this->get("/meldingen/nieuw?lijn=1&kopie={$source->id}&mee=aanvraag,overig&major=1&publiceren=1")->viewData('page')['props']['values'];
        $this->assertTrue($values['is_major']);
        $this->assertTrue($values['major_published']);
        $this->assertSame($source->id, $values['link_ticket_id']);
        $this->assertNull($values['caller_id'], 'Aanmelder gaat niet mee naar een major');
        $this->assertStringContainsString('Geen internet', $values['request']);

        $major = $this->ticket(['is_major' => true, 'major_published' => true, 'link_ticket_id' => $source->id, 'subject' => 'Storing internet']);
        $this->assertSame($major->id, $source->fresh()->major_ticket_id);
        $this->assertTrue($source->history()->where('field', 'major_ticket_id')->where('new', $major->number)->exists());
        $props = $this->get("/meldingen/{$major->id}")->viewData('page')['props']['ticket'];
        $this->assertSame([$source->id], array_column($props['linked'], 'id'));
    }

    public function test_link_unlink_and_rules()
    {
        $major = $this->ticket(['is_major' => true]);
        [$a, $b] = [$this->ticket(), $this->ticket()];

        $this->getJson("/meldingen/{$major->id}/major/zoeken?q=internet")->assertJsonFragment(['id' => $a->id])->assertJsonMissing(['id' => $major->id]);
        $this->post("/meldingen/{$major->id}/major/koppelen", ['ids' => [$a->id, $b->id, $major->id]])->assertRedirect();
        $this->assertSame(2, $major->linkedTickets()->count());

        // Een major kan niet zelf gekoppeld zijn, en is niet "on-major" te maken zolang er meldingen aan hangen
        $this->put("/meldingen/{$major->id}", ['is_major' => false] + $this->payloadOf($major))->assertSessionHasErrors('is_major');
        $other = $this->ticket(['is_major' => true]);
        $this->put("/meldingen/{$other->id}", ['major_ticket_id' => $major->id] + $this->payloadOf($other))->assertSessionHasNoErrors();
        $this->assertNull($other->fresh()->major_ticket_id);

        $this->post("/meldingen/{$major->id}/major/koppelen", ['ids' => [$b->id], 'unlink' => true]);
        $this->assertSame([$a->id], $major->linkedTickets()->pluck('id')->all());
    }

    public function test_closing_wizard_completes_linked_tickets_with_action()
    {
        $major = $this->ticket(['is_major' => true]);
        $a = $this->ticket(['major_ticket_id' => $major->id]);
        $b = $this->ticket(['line' => 2, 'major_ticket_id' => $major->id]);

        $this->postJson("/meldingen/{$major->id}/major/afmelden", ['status_id' => $this->lv('Nieuw')])->assertStatus(422);
        $this->postJson("/meldingen/{$major->id}/major/afmelden", ['status_id' => $this->lv('Gereed'), 'action' => '<p>Opgelost door provider</p>'])
            ->assertOk()->assertJson(['changed' => 2, 'first' => 1, 'second' => 1]);

        $this->assertNotNull($a->fresh()->completed_at);
        $this->assertTrue($b->actions()->where('body', 'like', '%Opgelost door provider%')->exists());
        $this->assertNull($major->fresh()->completed_at, 'De major zelf verandert niet');
    }

    public function test_edited_action_shows_and_visibility_can_be_toggled()
    {
        $t = $this->ticket();
        $action = app(TicketService::class)->addAction($t, auth()->user(), '<p>Eerste versie</p>', false);
        $this->patch("/meldingen/{$t->id}/vermeldingen/{$action->id}", ['body' => '<p>Tweede versie</p>', 'visible' => false])->assertRedirect();
        $item = collect($this->get("/meldingen/{$t->id}")->assertOk()->viewData('page')['props']['ticket']['timeline'])->firstWhere('id', $action->id);
        $this->assertFalse($item['visible']);
        $this->assertNotNull($item['edited_at']);
    }

    public function test_edit_conflicts_are_detected_and_block_saving()
    {
        $t = $this->ticket();
        $rev = $this->get("/meldingen/{$t->id}")->viewData('page')['props']['_rev'];
        $this->assertIsInt($rev);

        // Iemand anders wijzigt de status (een seconde later)
        $this->travel(2)->seconds();
        app(TicketService::class)->save($t->fresh(), ['status_id' => $this->lv('In behandeling')], User::factory()->create());

        // Ik wijzig de korte omschrijving met een verouderde revisie → conflict
        $payload = ['subject' => 'Mijn omschrijving'] + $this->payloadOf($t);
        $this->withHeaders(['X-TF-Rev' => (string) $rev, 'X-TF-Changed' => 'subject'])->put("/meldingen/{$t->id}", $payload)->assertSessionHasErrors('_conflict');

        // Ook alleen een actie toevoegen botst: eerst verversen (de kaart op je scherm is niet meer actueel)
        $this->withHeaders(['X-TF-Rev' => (string) $rev, 'X-TF-Changed' => 'action'])->put("/meldingen/{$t->id}", ['action' => '<p>Even gebeld</p>'] + $this->payloadOf($t))->assertSessionHasErrors('_conflict');
        $this->assertFalse($t->actions()->where('body', 'like', '%Even gebeld%')->exists());

        // Toch opslaan: alleen mijn veld, de status van de ander blijft staan
        $this->withHeaders(['X-TF-Rev' => (string) $rev, 'X-TF-Force' => '1', 'X-TF-Changed' => 'subject'])->put("/meldingen/{$t->id}", $payload)->assertSessionHasNoErrors();
        $this->assertSame('Mijn omschrijving', $t->fresh()->subject);
        $this->assertSame($this->lv('In behandeling'), $t->fresh()->status_id);
    }

    public function test_attachments_upload_download_and_permissions()
    {
        Storage::fake('local');
        $t = $this->ticket();
        $file = UploadedFile::fake()->create('logboek.pdf', 120, 'application/pdf');

        $this->post("/meldingen/{$t->id}/bijlagen", ['files' => [$file]])->assertSessionHasNoErrors();
        $a = $t->attachments()->sole();
        $this->assertSame('logboek.pdf', $a->name);
        Storage::disk('local')->assertExists($a->path);
        $this->assertTrue($t->history()->where('field', 'bijlage')->where('new', 'logboek.pdf')->exists());
        $this->get("/bijlagen/{$a->id}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        // Via het paperclipje in een actie: JSON terug met links
        $this->postJson("/meldingen/{$t->id}/bijlagen", ['files' => [UploadedFile::fake()->image('scherm.png')]])
            ->assertOk()->assertJsonFragment(['name' => 'scherm.png']);

        // Uitvoerbare bestanden worden geweigerd
        $this->post("/meldingen/{$t->id}/bijlagen", ['files' => [UploadedFile::fake()->create('virus.exe', 10)]])->assertSessionHasErrors('files');

        $this->post("/meldingen/{$t->id}/bijlagen/url", ['url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $this->post("/meldingen/{$t->id}/bijlagen/url", ['url' => 'https://example.com/handleiding', 'name' => 'Handleiding'])->assertSessionHasNoErrors();
        $this->assertSame(3, $t->attachments()->count());

        // Zonder rechten op meldingen geen download
        $this->actingAs(User::factory()->create());
        $this->get("/bijlagen/{$a->id}")->assertForbidden();
        $this->delete("/bijlagen/{$a->id}")->assertForbidden();
    }

    public function test_bookmarks_page_lists_starred_tickets()
    {
        [$a, $b] = [$this->ticket(['subject' => 'Printer kapot']), $this->ticket(['subject' => 'Wifi traag'])];
        $this->post("/meldingen/{$a->id}/bladwijzer");
        $rows = $this->get('/bladwijzers')->assertOk()->viewData('page')['props']['rows'];
        $this->assertSame(['Printer kapot'], array_column($rows, 'subject'));

        $this->post("/meldingen/{$a->id}/bladwijzer"); // ster weer uit
        $this->assertSame([], $this->get('/bladwijzers')->viewData('page')['props']['rows']);
    }

    public function test_links_tab_links_persons_and_assets()
    {
        app(SeedAssetDefaults::class)();
        $t = $this->ticket();
        $p = Person::create(['last_name' => 'Bakker', 'number' => 'K55']);
        $type = AssetType::firstOrFail();
        $asset = Asset::create(['asset_type_id' => $type->id, 'number' => 'TST-1', 'data' => []]);

        $this->post("/meldingen/{$t->id}/koppelingen/personen", ['ids' => [$p->id]])->assertRedirect();
        $this->post("/meldingen/{$t->id}/koppelingen/middelen", ['ids' => [$asset->id]])->assertRedirect();
        $props = $this->get("/meldingen/{$t->id}")->viewData('page')['props']['ticket'];
        $this->assertSame([$p->id], array_column($props['link_persons'], 'id'));
        $this->assertSame([$asset->id], array_column($props['link_assets'], 'id'));
        $this->assertTrue($asset->history()->where('event', 'ticket')->exists());
        $this->getJson('/assets/zoeken?tabel=1&q=TST')->assertJsonFragment(['number' => 'TST-1']);

        $this->post("/meldingen/{$t->id}/koppelingen/personen", ['ids' => [$p->id], 'unlink' => true]);
        $this->assertSame(0, $t->persons()->count());
        $this->post("/meldingen/{$t->id}/koppelingen/onzin", ['ids' => [1]])->assertNotFound();
    }

    private function payloadOf(Ticket $t): array
    {
        return [
            'line' => $t->line, 'caller_id' => $t->caller_id, 'subject' => $t->subject, 'ticket_type_id' => $t->ticket_type_id,
            'category_id' => $t->category_id, 'impact_id' => $t->impact_id, 'urgency_id' => $t->urgency_id, 'operator_group_id' => $t->operator_group_id,
            'status_id' => $t->status_id, 'is_major' => $t->is_major,
        ];
    }
}
