<?php

namespace Tests\Feature\Portal;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\KnowledgeFolder;
use App\Models\KnowledgeItem;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\PortalStarterForm;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use InteractsWithTenant;

    private Person $sanne;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $this->sanne = Person::create(['first_name' => 'Sanne', 'last_name' => 'Jansen', 'email' => 'sanne@example.com', 'ssp_access' => true]);
    }

    private function login(Person $p): void
    {
        $this->actingAs($p, 'portal');
    }

    public function test_login_link_flow_and_access_rules()
    {
        Mail::fake();
        $this->get('/portaal')->assertRedirect('/portaal/inloggen');
        $this->post('/portaal/inloggen', ['email' => 'onbekend@example.com'])->assertSessionHas('sent');
        $this->assertSame(0, DB::connection('tenant')->table('portal_login_tokens')->count(), 'Onbekend adres: geen link (maar hetzelfde antwoord)');

        $this->post('/portaal/inloggen', ['email' => 'SANNE@example.com'])->assertSessionHas('sent');
        $this->assertSame(1, DB::connection('tenant')->table('portal_login_tokens')->count());

        // Token rechtstreeks maken om in te loggen (de mail bevat hem in platte tekst)
        $token = str_repeat('a', 48);
        DB::connection('tenant')->table('portal_login_tokens')->insert(['person_id' => $this->sanne->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(5), 'created_at' => now()]);
        $this->get("/portaal/inloggen/{$token}")->assertRedirect('/portaal');
        $this->assertAuthenticatedAs($this->sanne, 'portal');
        $this->get('/portaal')->assertOk();
        // Eenmalig
        auth('portal')->logout();
        $this->get("/portaal/inloggen/{$token}")->assertRedirect('/portaal/inloggen');

        // Zonder vinkje "Toegang selfserviceportal" geen toegang
        $piet = Person::create(['first_name' => 'Piet', 'last_name' => 'Bakker', 'email' => 'piet@example.com']);
        $this->login($piet);
        $this->get('/portaal')->assertRedirect('/portaal/inloggen');
        Setting::put('portal.settings', ['access' => 'all']);
        $this->login($piet);
        $this->get('/portaal')->assertOk();
    }

    public function test_errors_in_the_portal_use_the_portal_layout_not_the_workplace()
    {
        $this->login($this->sanne);
        $this->get('/portaal/meldingen/999999')->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('portaal/fout')->where('status', 404)->has('portal'));
    }

    public function test_create_ticket_reply_and_only_own_tickets()
    {
        $this->login($this->sanne);
        $hw = Category::where('name', 'Hardware')->value('id');
        // Geen vast formulier meer: "Melding maken" opent het formulier uit de formulierdesigner
        $form = PortalStarterForm::ensure();
        $this->get('/portaal/meldingen/nieuw')->assertRedirect("/portaal/formulieren/{$form->id}");
        $this->post("/portaal/formulieren/{$form->id}", ['answers' => ['onderwerp' => 'Printer print niet', 'omschrijving' => "Hij geeft fout 42\n<script>x</script>", 'categorie' => (string) $hw]])
            ->assertSessionHasNoErrors();
        $t = Ticket::sole();
        $this->assertSame('Printer print niet', $t->subject);
        $this->assertSame($hw, $t->category_id);
        $this->assertSame($this->sanne->id, $t->caller_id);
        $this->assertSame('Selfserviceportal', $t->entryType->name);
        $this->assertStringNotContainsString('<script', $t->actions()->where('type', 'request')->value('body'));
        $this->get("/portaal/meldingen/{$t->id}")->assertOk();

        // Reageren; gereedgemelde melding gaat weer open
        app(TicketService::class)->save($t->fresh(), ['completed' => true], null);
        $this->post("/portaal/meldingen/{$t->id}/reactie", ['message' => 'Nog steeds kapot'])->assertSessionHasNoErrors();
        $this->assertNull($t->fresh()->completed_at);
        $this->assertTrue($t->actions()->where('author_person_id', $this->sanne->id)->where('body', 'like', '%Nog steeds kapot%')->exists());

        // Andermans melding niet zichtbaar
        $other = Person::create(['first_name' => 'Kees', 'last_name' => 'Vries', 'email' => 'kees@example.com', 'ssp_access' => true]);
        $this->login($other);
        $this->get("/portaal/meldingen/{$t->id}")->assertNotFound();
        $this->get('/portaal/meldingen')->assertOk();

        // Afgemeld: reageren kan niet meer
        app(TicketService::class)->save($t->fresh(), ['closed' => true], null);
        $this->login($this->sanne);
        $this->post("/portaal/meldingen/{$t->id}/reactie", ['message' => 'Hallo'])->assertStatus(422);
    }

    public function test_form_can_be_prefilled_through_the_link()
    {
        $this->login($this->sanne);
        $form = PortalStarterForm::ensure();
        $fields = $form->fields;
        $fields[] = ['key' => 'heeftcode', 'type' => 'radio', 'label' => 'Heb je een foutcode?', 'options' => ['Ja', 'Nee'], 'required' => false];
        $fields[] = ['key' => 'foutgegevens', 'type' => 'textarea', 'label' => 'Foutgegevens', 'required' => false];
        $form->update(['fields' => $fields]);

        $this->get('/portaal/meldingen/nieuw?'.http_build_query(['v' => ['foutgegevens' => 'TF-DB-ABC123', 'heeftcode' => 'Ja']]))
            ->assertRedirect("/portaal/formulieren/{$form->id}?".http_build_query(['v' => ['foutgegevens' => 'TF-DB-ABC123', 'heeftcode' => 'Ja']]));
        $prefill = $this->get("/portaal/formulieren/{$form->id}?".http_build_query(['v' => ['foutgegevens' => 'TF-DB-ABC123', 'heeftcode' => 'Misschien', 'onbekend' => 'x']]))
            ->assertOk()->viewData('page')['props']['prefill'];
        // Tekstveld vrij; keuzeveld alleen met een bestaande keuze; onbekende velden genegeerd
        $this->assertSame(['foutgegevens' => 'TF-DB-ABC123'], (array) $prefill['answers']);
        $ok = $this->get("/portaal/formulieren/{$form->id}?".http_build_query(['v' => ['heeftcode' => 'Ja']]))->viewData('page')['props']['prefill'];
        $this->assertSame(['heeftcode' => 'Ja'], (array) $ok['answers']);
    }

    public function test_knowledge_browses_folders_and_finds_by_number()
    {
        $this->login($this->sanne);
        $root = KnowledgeFolder::create(['name' => 'TicketFox']);
        $mail = KnowledgeFolder::create(['name' => 'E-mail', 'parent_id' => $root->id]);
        $empty = KnowledgeFolder::create(['name' => 'Leeg', 'parent_id' => $root->id]);
        $item = KnowledgeItem::query()->forceCreate(['number' => 'KI 0012', 'title' => 'Mailserver koppelen', 'folder_id' => $mail->id, 'status' => 'in_use', 'ssp' => 'visible']);

        // Hoofdniveau: alleen de map TicketFox (met 1 item eronder), geen losse kennisitems
        $this->get('/portaal/kennis')->assertInertia(fn ($p) => $p->where('folders.0.name', 'TicketFox')->where('folders.0.count', 1)
            ->where('folders.0.subfolders', 1)->where('items', [])->has('folders', 1));
        // In TicketFox: submap E-mail (lege map valt weg); in E-mail het kennisitem met nummer en kruimelpad
        $this->get("/portaal/kennis?map={$root->id}")->assertInertia(fn ($p) => $p->has('folders', 1)->where('folders.0.name', 'E-mail'));
        $this->get("/portaal/kennis?map={$mail->id}")->assertInertia(fn ($p) => $p->where('items.0.number', 'KI 0012')
            ->where('path', [['id' => $root->id, 'name' => 'TicketFox'], ['id' => $mail->id, 'name' => 'E-mail']]));
        $this->get("/portaal/kennis?map={$empty->id}")->assertNotFound();
        $this->get("/portaal/kennis/{$item->id}")->assertInertia(fn ($p) => $p->where('path.1.name', 'E-mail'));

        // Zoeken op nummer: met en zonder voorvoegsel
        foreach (['KI 12', 'ki0012', '12', '0012'] as $q) {
            $this->get('/portaal/kennis?q='.urlencode($q))->assertInertia(fn ($p) => $p->where('rows.0.id', $item->id)->where('rows.0.path', 'TicketFox › E-mail'));
        }
    }

    public function test_knowledge_only_public_items()
    {
        $this->login($this->sanne);
        $this->get('/portaal/kennis?q=printer')->assertOk();

        $folder = KnowledgeFolder::create(['name' => 'Algemeen']);
        $make = fn (string $title, string $status, string $ssp) => KnowledgeItem::query()
            ->forceCreate(['number' => 'KI '.$title, 'title' => $title, 'folder_id' => $folder->id, 'status' => $status, 'ssp' => $ssp]);
        $ok = $make('Gepubliceerd', 'in_use', 'visible');
        $concept = $make('Concept', 'concept', 'visible');
        $hidden = $make('Intern', 'in_use', 'hidden');
        $this->get("/portaal/kennis/{$ok->id}")->assertOk();
        $this->get("/portaal/kennis/{$concept->id}")->assertNotFound();
        $this->get("/portaal/kennis/{$hidden->id}")->assertNotFound();
    }
}
