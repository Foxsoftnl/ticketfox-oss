<?php

namespace Tests\Feature\Portal;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetField;
use App\Models\AssetType;
use App\Models\Change;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\PortalApproval;
use App\Models\PortalForm;
use App\Models\PortalService;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class PortalServicesTest extends TestCase
{
    use InteractsWithTenant;

    private Organisation $acme;

    private Location $amsterdam;

    private Person $eva;

    private Person $boss;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app(SeedTicketDefaults::class)();
        OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line', 'changes']]);
        Setting::put('portal.settings', ['access' => 'all']);
        $this->acme = Organisation::create(['name' => 'Acme']);
        $this->amsterdam = Location::create(['name' => 'Amsterdam', 'organisation_id' => $this->acme->id]);
        $this->boss = Person::create(['first_name' => 'Bas', 'last_name' => 'Baas', 'email' => 'bas@acme.test', 'organisation_id' => $this->acme->id,
            'location_id' => $this->amsterdam->id, 'is_manager' => true]);
        $this->eva = Person::create(['first_name' => 'Eva', 'last_name' => 'Jansen', 'email' => 'eva@acme.test', 'organisation_id' => $this->acme->id,
            'location_id' => $this->amsterdam->id, 'manager_id' => $this->boss->id]);
    }

    private function service(array $form, array $service = []): PortalForm
    {
        $s = PortalService::create(['name' => 'Accounts en rechten', 'icon' => 'key'] + $service);

        return $s->forms()->create($form + ['name' => 'Formulier']);
    }

    public function test_operator_builds_service_and_form()
    {
        $admin = User::factory()->create();
        $admin->permissionGroups()->attach(PermissionGroup::create(['name' => 'Beheer', 'permissions' => ['portal.services' => ['read', 'write', 'create', 'archive', 'delete']]]));
        $this->actingAs($admin);

        $this->post('/portaaldiensten', ['name' => 'Hardware', 'icon' => 'laptop', 'active' => true, 'organisation_ids' => [$this->acme->id]])->assertSessionHasNoErrors();
        $s = PortalService::sole();
        $this->assertSame([$this->acme->id], $s->organisation_ids);

        $fields = [
            ['key' => 'aaa1', 'type' => 'select', 'label' => 'Welke webcam?', 'required' => true, 'options' => ['Logitech', ' ', 'Logitech'], 'maps_to' => 'subject'],
            ['key' => 'bbb2', 'type' => 'heading', 'label' => 'Extra', 'required' => true, 'maps_to' => 'asset'],
        ];
        $this->post("/portaaldiensten/{$s->id}/formulieren", ['name' => 'Webcam aanvragen', 'result' => 'ticket1', 'fields' => $fields])->assertSessionHasNoErrors();
        $f = PortalForm::sole();
        $this->assertSame(['Logitech'], $f->fields[0]['options'], 'Lege en dubbele keuzes vallen weg');
        $this->assertFalse($f->fields[1]['required'], 'Kopje is nooit verplicht');
        $this->assertNull($f->fields[1]['maps_to'], 'Alleen een objectveld kan het object vullen');

        // Keuzelijst zonder keuzes en bijlage bij een wijziging worden geweigerd
        $this->put("/portaaldiensten/{$s->id}/formulieren/{$f->id}", ['name' => 'X', 'result' => 'ticket1', 'fields' => [['key' => 'c', 'type' => 'radio', 'label' => 'Kies', 'options' => []]]])
            ->assertSessionHasErrors('fields');
        $this->put("/portaaldiensten/{$s->id}/formulieren/{$f->id}", ['name' => 'X', 'result' => 'change', 'fields' => [['key' => 'c', 'type' => 'file', 'label' => 'Bijlage']]])
            ->assertSessionHasErrors('fields');
        $this->get("/portaaldiensten/{$s->id}/formulieren/{$f->id}")->assertOk();
    }

    public function test_services_are_only_visible_to_their_organisations()
    {
        $other = Organisation::create(['name' => 'Ander BV']);
        $mine = $this->service(['result' => 'ticket1'], ['organisation_ids' => [$this->acme->id]]);
        $theirs = $this->service(['result' => 'ticket1'], ['name' => 'Alleen voor Ander BV', 'organisation_ids' => [$other->id]]);
        $this->actingAs($this->eva, 'portal');

        $this->get('/portaal')->assertInertia(fn (Assert $p) => $p->component('portaal/home')
            ->where('tiles', fn ($t) => collect($t)->where('type', 'service')->pluck('href')->all() === ["/portaal/diensten/{$mine->portal_service_id}"]));
        $this->get("/portaal/diensten/{$theirs->portal_service_id}")->assertNotFound();
        $this->get("/portaal/formulieren/{$theirs->id}")->assertNotFound();
        $this->get("/portaal/formulieren/{$mine->id}")->assertOk();
    }

    public function test_asset_field_can_offer_the_organisations_objects_of_chosen_templates()
    {
        $env = AssetType::create(['name' => 'TicketFox-omgeving', 'icon' => 'cloud-server']);
        $laptop = AssetType::create(['name' => 'Laptop', 'icon' => 'laptop']);
        $ours = Asset::create(['asset_type_id' => $env->id, 'number' => 'acme']);
        $ours->assignments()->create(['assignable_type' => Location::class, 'assignable_id' => $this->amsterdam->id]);
        $bossLaptop = Asset::create(['asset_type_id' => $laptop->id, 'number' => 'LAP-BOSS']);
        $bossLaptop->assignments()->create(['assignable_type' => Person::class, 'assignable_id' => $this->boss->id]);
        $other = Organisation::create(['name' => 'Ander BV']);
        $theirs = Asset::create(['asset_type_id' => $env->id, 'number' => 'anderbv']);
        $theirs->assignments()->create(['assignable_type' => Location::class, 'assignable_id' => Location::create(['name' => 'Elders', 'organisation_id' => $other->id])->id]);

        // Formulierbouwer bewaart bereik en sjablonen
        $admin = User::factory()->create();
        $admin->permissionGroups()->attach(PermissionGroup::create(['name' => 'Beheer', 'permissions' => ['portal.services' => ['read', 'write', 'create']]]));
        $s = PortalService::create(['name' => 'TicketFox', 'icon' => 'ticket']);
        $this->actingAs($admin)->post("/portaaldiensten/{$s->id}/formulieren", ['name' => 'Bug melden', 'result' => 'ticket1', 'fields' => [
            ['key' => 'omg', 'type' => 'asset', 'label' => 'Welke omgeving?', 'required' => true, 'maps_to' => 'asset', 'asset_scope' => 'organisation', 'asset_types' => [$env->id]],
        ]])->assertSessionHasNoErrors();
        $f = PortalForm::sole();
        $this->assertSame('organisation', $f->fields[0]['asset_scope']);
        $this->assertSame([$env->id], $f->fields[0]['asset_types']);

        // Eva ziet de omgeving van haar organisatie, niet de laptop (ander sjabloon) en niet die van een andere organisatie
        $this->actingAs($this->eva, 'portal');
        $this->get("/portaal/formulieren/{$f->id}")->assertInertia(fn (Assert $p) => $p
            ->where('assets.omg', fn ($a) => collect($a)->pluck('value')->all() === [$ours->id]));
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['omg' => $theirs->id]])->assertSessionHasErrors('answers.omg');
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['omg' => $bossLaptop->id]])->assertSessionHasErrors('answers.omg');
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['omg' => $ours->id]])->assertSessionHasNoErrors();
        $this->assertSame($ours->id, Ticket::sole()->asset_id);
    }

    public function test_form_creates_ticket_with_mapped_fields_asset_and_attachment()
    {
        Storage::fake('local');
        $type = AssetType::create(['name' => 'Laptop', 'icon' => 'asset']);
        $laptop = Asset::create(['asset_type_id' => $type->id, 'number' => 'LAP-001', 'summary' => 'Surface']);
        $laptop->assignments()->create(['assignable_type' => Person::class, 'assignable_id' => $this->eva->id]);
        $foreign = Asset::create(['asset_type_id' => $type->id, 'number' => 'LAP-999']);

        $f = $this->service(['name' => 'Storing melden', 'result' => 'ticket1', 'fields' => [
            ['key' => 'wat', 'type' => 'text', 'label' => 'Wat werkt niet?', 'required' => true, 'maps_to' => 'subject'],
            ['key' => 'toel', 'type' => 'textarea', 'label' => 'Toelichting', 'required' => false, 'maps_to' => 'request'],
            ['key' => 'obj', 'type' => 'asset', 'label' => 'Welk apparaat?', 'required' => true, 'maps_to' => 'asset'],
            ['key' => 'urg', 'type' => 'radio', 'label' => 'Kun je doorwerken?', 'required' => true, 'options' => ['Ja', 'Nee']],
            ['key' => 'foto', 'type' => 'file', 'label' => 'Foto', 'required' => false],
        ]]);
        $this->actingAs($this->eva, 'portal');

        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['wat' => 'Scherm flikkert']])
            ->assertSessionHasErrors(['answers.obj', 'answers.urg']);
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['wat' => 'X', 'obj' => $foreign->id, 'urg' => 'Ja']])
            ->assertSessionHasErrors('answers.obj');
        $this->assertSame(0, Ticket::count());

        $this->post("/portaal/formulieren/{$f->id}", ['answers' => [
            'wat' => 'Scherm flikkert', 'toel' => 'Sinds vanochtend <b>vet</b>', 'obj' => $laptop->id, 'urg' => 'Nee',
            'foto' => [UploadedFile::fake()->image('scherm.png')],
        ]])->assertSessionHasNoErrors();
        $t = Ticket::sole();
        $this->assertSame('Scherm flikkert', $t->subject, 'Zelf getypte omschrijving zonder formuliernaam');
        $this->assertSame($laptop->id, $t->asset_id);
        $this->assertSame($f->id, $t->portal_form_id);
        $this->assertSame($this->eva->id, $t->caller_id);
        $request = $t->actions()->where('type', 'request')->value('body');
        $this->assertStringContainsString('Kun je doorwerken?', $request);
        // Volgorde van het formulier: toelichting staat na "Wat werkt niet?", niet los bovenaan
        $this->assertLessThan(strpos($request, 'Toelichting'), strpos($request, 'Wat werkt niet?'));
        $this->assertLessThan(strpos($request, 'Kun je doorwerken?'), strpos($request, 'Toelichting'));
        $this->assertStringContainsString('Nee', $request);
        $this->assertStringNotContainsString('<b>', $request);
        $this->assertSame(1, $t->attachments()->where('is_original', false)->count());
        // Originele aanvraag als pdf (A4) erbij
        $original = $t->attachments()->where('is_original', true)->sole();
        $this->assertSame('application/pdf', $original->mime);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($original->path));
    }

    public function test_choice_sets_urgency_and_impact_of_the_ticket()
    {
        $id = fn (string $list, string $name) => (int) LookupValue::query()->list($list)->where('name', $name)->value('id');
        [$kritiek, $hoog, $laag] = [$id('urgencies', 'Kritiek'), $id('urgencies', 'Normaal'), $id('urgencies', 'Laag')];
        $s = PortalService::create(['name' => 'FoxPOS', 'icon' => 'cart']);
        $admin = User::factory()->create();
        $admin->permissionGroups()->attach(PermissionGroup::create(['name' => 'Beheer', 'permissions' => ['portal.services' => ['read', 'write', 'create']]]));
        // Builder stuurt waarden als lijst naast de keuzes (keuzetekst met punt mag)
        $this->actingAs($admin)->post("/portaaldiensten/{$s->id}/formulieren", ['name' => 'Storing kassa', 'result' => 'ticket1',
            'defaults' => ['urgency_id' => $laag],
            'fields' => [
                ['key' => 'wat', 'type' => 'text', 'label' => 'Wat?', 'required' => true, 'maps_to' => 'subject'],
                ['key' => 'af', 'type' => 'radio', 'label' => 'Kun je nog afrekenen?', 'required' => true, 'maps_to' => 'urgency',
                    'options' => ['Ja', 'Ja, op portaal.foxpos.nl', 'Nee'], 'option_values' => [null, $hoog, $kritiek]],
                ['key' => 'x', 'type' => 'text', 'label' => 'Los', 'maps_to' => 'urgency', 'option_values' => [$kritiek]],
            ]])->assertSessionHasNoErrors();
        $f = PortalForm::sole();
        $this->assertEqualsCanonicalizing(['Ja, op portaal.foxpos.nl' => $hoog, 'Nee' => $kritiek], $f->fields[1]['option_values']);
        $this->assertNull($f->fields[2]['maps_to']);
        $this->assertArrayNotHasKey('option_values', $f->fields[2]);

        $this->actingAs($this->eva, 'portal');
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['wat' => 'Bon print niet', 'af' => 'Nee']])->assertSessionHasNoErrors();
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['wat' => 'Traag', 'af' => 'Ja, op portaal.foxpos.nl']])->assertSessionHasNoErrors();
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['wat' => 'Vraagje', 'af' => 'Ja']])->assertSessionHasNoErrors();
        $this->assertSame([$kritiek, $hoog, $laag], Ticket::orderBy('id')->pluck('urgency_id')->map(fn ($v) => (int) $v)->all());
    }

    public function test_conditional_field_only_counts_for_the_chosen_option()
    {
        $s = PortalService::create(['name' => 'FoxPOS', 'icon' => 'cart']);
        $admin = User::factory()->create();
        $admin->permissionGroups()->attach(PermissionGroup::create(['name' => 'Beheer', 'permissions' => ['portal.services' => ['read', 'write', 'create']]]));
        $this->actingAs($admin)->post("/portaaldiensten/{$s->id}/formulieren", ['name' => 'Aanvragen', 'result' => 'ticket1', 'fields' => [
            ['key' => 'wat', 'type' => 'radio', 'label' => 'Wat wil je?', 'required' => true, 'maps_to' => 'subject', 'options' => ['Extra kassa', 'Iets anders']],
            ['key' => 'anders', 'type' => 'text', 'label' => 'Omschrijf', 'required' => true, 'maps_to' => 'subject', 'show_if' => ['key' => 'wat', 'value' => 'Iets anders']],
            ['key' => 'fout', 'type' => 'text', 'label' => 'Ongeldig', 'show_if' => ['key' => 'wat', 'value' => 'Bestaat niet']],
        ]])->assertSessionHasNoErrors();
        $f = PortalForm::sole();
        $this->assertSame(['key' => 'wat', 'value' => 'Iets anders'], $f->fields[1]['show_if']);
        $this->assertSame('subject', $f->fields[1]['maps_to']);
        $this->assertArrayNotHasKey('show_if', $f->fields[2]);

        $this->actingAs($this->eva, 'portal');
        // Verborgen verplicht veld hoeft niet; antwoord erin telt niet mee
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['wat' => 'Extra kassa', 'anders' => 'genegeerd']])->assertSessionHasNoErrors();
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['wat' => 'Iets anders']])->assertSessionHasErrors('answers.anders');
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['wat' => 'Iets anders', 'anders' => 'Nieuwe printer']])->assertSessionHasNoErrors();
        $this->assertSame(['Aanvragen: Extra kassa', 'Nieuwe printer'], Ticket::orderBy('id')->pluck('subject')->all());
        $this->assertStringNotContainsString('genegeerd', Ticket::orderBy('id')->first()->actions()->where('type', 'request')->value('body'));
    }

    public function test_change_request_needs_manager_approval_and_can_be_approved()
    {
        $f = $this->service(['name' => 'Extra rechten', 'result' => 'change', 'needs_approval' => true, 'fields' => [
            ['key' => 'map', 'type' => 'text', 'label' => 'Welke map?', 'required' => true, 'maps_to' => 'subject'],
        ]]);
        $this->actingAs($this->eva, 'portal');
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['map' => 'Financiën']])->assertSessionHasNoErrors();

        $c = Change::sole();
        $this->assertSame('simple', $c->kind);
        $this->assertSame('Wacht op akkoord', $c->status->name);
        $a = PortalApproval::sole();
        $this->assertSame($this->boss->id, $a->approver_id);

        // Eva ziet haar aanvraag; zij mag niet beslissen
        $this->get("/portaal/wijzigingen/{$c->id}")->assertOk();
        $this->post("/portaal/goedkeuringen/{$a->id}", ['decision' => 'approve'])->assertForbidden();

        // Manager keurt goed → wijziging gaat in uitvoering
        $this->actingAs($this->boss, 'portal');
        $this->get('/portaal/goedkeuringen')->assertInertia(fn (Assert $p) => $p->has('pending', 1));
        $this->post("/portaal/goedkeuringen/{$a->id}", ['decision' => 'approve', 'note' => 'Prima'])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('progress', $c->phase);
        $this->assertNotSame('Wacht op akkoord', $c->status?->name);
        $this->assertSame('approved', $a->fresh()->status);
        $this->assertSame('Manager (selfserviceportal)', $c->phaseLogs()->value('approved_as'));
    }

    public function test_rejected_ticket_request_is_closed_and_reason_is_required()
    {
        $f = $this->service(['name' => 'Laptop aanvragen', 'result' => 'ticket1', 'needs_approval' => true, 'fields' => []]);
        $this->actingAs($this->eva, 'portal');
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => []])->assertSessionHasNoErrors();
        $t = Ticket::sole();
        $this->assertSame('Wacht op akkoord', $t->status->name);
        $this->assertTrue((bool) $t->on_hold);

        $this->actingAs($this->boss, 'portal');
        $a = PortalApproval::sole();
        $this->post("/portaal/goedkeuringen/{$a->id}", ['decision' => 'reject'])->assertSessionHasErrors('note');
        $this->post("/portaal/goedkeuringen/{$a->id}", ['decision' => 'reject', 'note' => 'Je hebt er net een gehad'])->assertSessionHasNoErrors();
        $t->refresh();
        $this->assertNotNull($t->closed_at);
        $this->assertTrue($t->actions()->where('visible_to_caller', true)->where('body', 'like', '%net een gehad%')->exists());
    }

    public function test_without_manager_the_request_goes_through_directly()
    {
        $this->eva->update(['manager_id' => null]);
        $this->boss->update(['is_manager' => false]);
        $f = $this->service(['result' => 'ticket1', 'needs_approval' => true, 'fields' => []]);
        $this->actingAs($this->eva, 'portal');
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => []])->assertSessionHasNoErrors();
        $this->assertNotSame('Wacht op akkoord', Ticket::sole()->status->name);
        $this->assertSame(0, PortalApproval::count());
    }

    public function test_manager_sees_team_tickets_but_never_other_organisations()
    {
        $other = Organisation::create(['name' => 'Ander BV']);
        $stranger = Person::create(['first_name' => 'Kees', 'last_name' => 'Vreemd', 'email' => 'kees@ander.test', 'organisation_id' => $other->id,
            'location_id' => $this->amsterdam->id, 'manager_id' => $this->boss->id]); // zelfs met verkeerde koppelingen
        $colleague = Person::create(['first_name' => 'Ali', 'last_name' => 'Collega', 'email' => 'ali@acme.test', 'organisation_id' => $this->acme->id, 'location_id' => $this->amsterdam->id]);
        $group = OperatorGroup::sole()->id;
        $mk = fn (Person $p, string $s) => app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $p->id, 'subject' => $s, 'operator_group_id' => $group], null);
        $evaT = $mk($this->eva, 'Van Eva');
        $aliT = $mk($colleague, 'Van Ali');
        $keesT = $mk($stranger, 'Van Kees');

        $this->actingAs($this->boss, 'portal');
        $this->get('/portaal/meldingen?mijn=0')->assertInertia(fn (Assert $p) => $p->where('canWiden', true)->has('rows', 2));
        $this->get("/portaal/meldingen/{$evaT->id}")->assertOk();
        $this->get("/portaal/meldingen/{$aliT->id}")->assertOk();
        $this->get("/portaal/meldingen/{$keesT->id}")->assertNotFound();
        $this->get('/portaal/meldingen')->assertInertia(fn (Assert $p) => $p->has('rows', 0));

        // Gewone medewerker ziet alleen zijn eigen meldingen
        $this->actingAs($colleague, 'portal');
        $this->get("/portaal/meldingen/{$evaT->id}")->assertNotFound();
        $this->get('/portaal/meldingen?mijn=0')->assertInertia(fn (Assert $p) => $p->where('canWiden', false)->has('rows', 1));

        // Instelling uit: manager ziet niets van zijn team
        Setting::put('portal.settings', ['access' => 'all', 'managers_see_team' => false]);
        $this->actingAs($this->boss, 'portal');
        $this->get("/portaal/meldingen/{$evaT->id}")->assertNotFound();
    }

    public function test_my_assets_and_closing_own_ticket()
    {
        $type = AssetType::create(['name' => 'Printer', 'icon' => 'asset']);
        $mine = Asset::create(['asset_type_id' => $type->id, 'number' => 'PR-1']);
        $mine->assignments()->create(['assignable_type' => Person::class, 'assignable_id' => $this->eva->id]);
        $office = Asset::create(['asset_type_id' => $type->id, 'number' => 'PR-2']);
        $office->assignments()->create(['assignable_type' => Location::class, 'assignable_id' => $this->amsterdam->id]);
        Asset::create(['asset_type_id' => $type->id, 'number' => 'PR-3']);

        $this->actingAs($this->eva, 'portal');
        $this->get('/portaal/objecten')->assertInertia(fn (Assert $p) => $p->has('rows', 2)->where('rows.0.personal', true)->where('rows.1.personal', false));

        // Omschrijving per sjabloon onder het asset-ID; sjabloon verbergen in de SSP
        AssetField::firstOrCreate(['key' => 'model'], ['label' => 'Model', 'type' => 'text']);
        $type->update(['portal_template' => 'Model {model}']);
        $mine->update(['data' => ['model' => 'LaserJet 400']]);
        $this->get('/portaal/objecten')->assertInertia(fn (Assert $p) => $p->where('rows.0.number', 'PR-1')->where('rows.0.summary', 'Model LaserJet 400'));
        $type->update(['portal_hidden' => true]);
        $this->get('/portaal/objecten')->assertInertia(fn (Assert $p) => $p->has('rows', 0));
        $type->update(['portal_hidden' => false]);

        $t = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $this->eva->id, 'subject' => 'Vraag', 'operator_group_id' => OperatorGroup::sole()->id], null);
        $this->post("/portaal/meldingen/{$t->id}/sluiten")->assertRedirect();
        $this->assertNotNull($t->fresh()->closed_at);

        // Manager mag de melding van een ander niet sluiten
        $t2 = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $this->eva->id, 'subject' => 'Vraag 2', 'operator_group_id' => OperatorGroup::sole()->id], null);
        $this->actingAs($this->boss, 'portal');
        $this->post("/portaal/meldingen/{$t2->id}/sluiten")->assertForbidden();

        // Gereedgemeld: de aanmelder kan alleen heropenen, niet zelf sluiten
        $t3 = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $this->eva->id, 'subject' => 'Vraag 3', 'operator_group_id' => OperatorGroup::sole()->id], null);
        $t3->forceFill(['completed_at' => now()])->save();
        $this->actingAs($this->eva, 'portal');
        $this->get("/portaal/meldingen/{$t3->id}")->assertInertia(fn (Assert $p) => $p->where('ticket.can_close', false)->where('ticket.can_reopen', true));
        $this->post("/portaal/meldingen/{$t3->id}/sluiten")->assertStatus(422);
        $this->assertNull($t3->fresh()->closed_at);
    }

    public function test_person_lookup_searches_by_name_or_number_within_scope()
    {
        $utrecht = Location::create(['name' => 'Utrecht', 'organisation_id' => $this->acme->id]);
        $other = Organisation::create(['name' => 'Ander BV']);
        Person::create(['first_name' => 'Jan', 'last_name' => 'Utrecht', 'number' => 'P-100', 'organisation_id' => $this->acme->id, 'location_id' => $utrecht->id]);
        Person::create(['first_name' => 'Joop', 'last_name' => 'Extern', 'number' => 'P-200', 'organisation_id' => $other->id]);
        $f = $this->service(['result' => 'ticket1', 'fields' => [
            ['key' => 'org', 'type' => 'person', 'label' => 'Voor wie?', 'scope' => 'organisation'],
            ['key' => 'loc', 'type' => 'person', 'label' => 'Voor wie?', 'scope' => 'location'],
            ['key' => 'all', 'type' => 'person', 'label' => 'Voor wie?', 'scope' => 'all'],
        ]]);
        $this->actingAs($this->eva, 'portal');
        $names = fn (string $veld, string $q) => collect($this->getJson("/portaal/formulieren/{$f->id}/personen?veld={$veld}&q={$q}")->assertOk()->json())->pluck('label')->all();

        $this->assertSame(['Utrecht, Jan'], $names('org', 'p-100'), 'Zoeken op personeelsnummer');
        $this->assertSame([], $names('org', 'joop'), 'Andere organisatie niet bij "eigen organisatie"');
        $this->assertSame([], $names('loc', 'utrecht'), 'Andere vestiging niet bij "eigen vestiging"');
        $this->assertContains('Baas, Bas', $names('loc', 'bas'));
        $this->assertSame(['Extern, Joop'], $names('all', 'joop'));
        $this->getJson("/portaal/formulieren/{$f->id}/personen?veld=bestaatniet&q=x")->assertNotFound();

        // Bij indienen geldt hetzelfde bereik
        $joop = Person::where('first_name', 'Joop')->value('id');
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['org' => $joop]])->assertSessionHasErrors('answers.org');
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['all' => $joop]])->assertSessionHasNoErrors();
    }

    public function test_manager_needs_no_approval_and_person_number_must_be_confirmed_and_emergency_maps()
    {
        $koen1 = Person::create(['first_name' => 'Koen', 'last_name' => 'Bakker', 'number' => '1001', 'organisation_id' => $this->acme->id, 'department' => 'ICT']);
        Person::create(['first_name' => 'Koen', 'last_name' => 'Bakker', 'number' => '1002', 'organisation_id' => $this->acme->id, 'department' => 'Zorg']);
        $f = $this->service(['name' => 'Extra rechten', 'result' => 'change', 'needs_approval' => true, 'fields' => [
            ['key' => 'voor', 'type' => 'person', 'label' => 'Voor wie?', 'required' => true, 'scope' => 'organisation', 'confirm_number' => true],
            ['key' => 'spoed', 'type' => 'checkbox', 'label' => 'Spoed', 'maps_to' => 'emergency'],
        ]]);

        // Zoekresultaten tonen bij bevestigen geen nummer, wel de afdeling
        $this->actingAs($this->boss, 'portal');
        $hits = $this->getJson("/portaal/formulieren/{$f->id}/personen?veld=voor&q=koen")->json();
        $this->assertCount(2, $hits);
        $this->assertStringNotContainsString('1001', json_encode($hits));
        $this->assertSame(['ICT', 'Zorg'], collect($hits)->pluck('sub')->sort()->values()->all());

        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['voor' => $koen1->id, '__confirm' => ['voor' => '1002']]])->assertSessionHasErrors('answers.voor');
        $this->assertSame(0, Change::count());
        $this->post("/portaal/formulieren/{$f->id}", ['answers' => ['voor' => $koen1->id, 'spoed' => true, '__confirm' => ['voor' => '1001']]])->assertSessionHasNoErrors();

        $c = Change::sole();
        $this->assertTrue((bool) $c->emergency);
        $this->assertStringContainsString('Bakker, Koen (', $c->request);
        $this->assertStringContainsString('1001', $c->request);
        // Manager vraagt aan: geen akkoord nodig
        $this->assertSame(0, PortalApproval::count());
        $this->assertNotSame('Wacht op akkoord', $c->status?->name);
    }

    public function test_affected_by_disruption_creates_linked_ticket_once()
    {
        $group = OperatorGroup::sole()->id;
        $major = app(TicketService::class)->save(new Ticket, ['line' => 1, 'subject' => 'Storing: Teams traag', 'operator_group_id' => $group,
            'is_major' => true, 'major_published' => true, 'caller_id' => $this->boss->id], null);
        $this->actingAs($this->eva, 'portal');
        $this->get('/portaal/verstoringen')->assertInertia(fn (Assert $p) => $p->where('rows.0.reported', null));
        $this->post("/portaal/verstoringen/{$major->id}/last")->assertSessionHas('success');
        $t = Ticket::where('caller_id', $this->eva->id)->sole();
        $this->assertSame($major->id, $t->major_ticket_id);
        $this->assertSame('Storing: Teams traag', $t->subject);
        $this->assertSame($group, $t->operator_group_id);
        // Tweede klik: geen tweede melding
        $this->post("/portaal/verstoringen/{$major->id}/last");
        $this->assertSame(1, Ticket::where('caller_id', $this->eva->id)->count());
        $this->get('/portaal/verstoringen')->assertInertia(fn (Assert $p) => $p->where('rows.0.reported.id', $t->id));
    }

    public function test_archived_services_can_be_viewed_restored_and_deleted()
    {
        $this->actingAs($this->fullRightsUser());
        $form = $this->service(['result' => 'ticket']);
        $service = $form->service;
        $ticket = Ticket::query()->forceCreate(['number' => 'P1', 'line' => 1, 'subject' => 'Via portaal', 'portal_form_id' => $form->id]);

        $this->post("/portaaldiensten/{$service->id}/archiveren")->assertRedirect('/portaaldiensten');
        $this->get('/portaaldiensten')->assertInertia(fn (Assert $p) => $p->has('rows', 0)->where('archivedCount', 1));
        $this->get('/portaaldiensten?gearchiveerd=1')->assertInertia(fn (Assert $p) => $p->has('rows', 1)->where('rows.0.id', $service->id)->where('archived', true));
        $this->get("/portaaldiensten/{$service->id}")->assertInertia(fn (Assert $p) => $p->where('service.used', 1)->where('canDelete', true)
            ->where('service.archived_at', fn ($d) => $d !== null));

        $this->post("/portaaldiensten/{$service->id}/herstellen")->assertRedirect();
        $this->assertNull($service->fresh()->archived_at);

        $this->delete("/portaaldiensten/{$service->id}")->assertRedirect('/portaaldiensten');
        $this->assertNull(PortalService::find($service->id));
        $this->assertNull(PortalForm::find($form->id));
        $this->assertNull($ticket->fresh()->portal_form_id, 'Melding blijft bestaan');

        $viewer = User::factory()->create();
        $viewer->permissionGroups()->attach(PermissionGroup::create(['name' => 'Lezen', 'permissions' => ['portal.services' => ['read']]]));
        $other = PortalService::create(['name' => 'Hardware', 'icon' => 'laptop']);
        $this->actingAs($viewer)->delete("/portaaldiensten/{$other->id}")->assertForbidden();
        $this->actingAs($viewer)->post("/portaaldiensten/{$other->id}/herstellen")->assertForbidden();
    }
}
