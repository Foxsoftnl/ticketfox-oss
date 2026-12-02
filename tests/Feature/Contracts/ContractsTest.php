<?php

namespace Tests\Feature\Contracts;

use App\Actions\Tenants\SeedDefaultLists;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\AuditLog;
use App\Models\Contract;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Ticket;
use App\Services\ContractService;
use App\Support\Modules;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Contractbeheer: opzegdatum, herinnering (op tijd en nooit dubbel), verlengen en automatisch verlengen. */
class ContractsTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        app(SeedDefaultLists::class)();
        // Nieuwe functies staan standaard uit; voor deze tests aanzetten
        Setting::put('modules.enabled', ['contracts' => true]);
        Modules::flush();
        $this->group = OperatorGroup::create(['name' => 'Inkoop', 'tasks' => ['first_line', 'second_line']]);
        Setting::put('contracts.settings', ['remind_days' => 60, 'line' => '1', 'operator_group_id' => (string) $this->group->id]);
        $this->actingAs($this->fullRightsUser());
    }

    private function contract(array $attrs = []): Contract
    {
        return Contract::create($attrs + ['name' => 'Onderhoud servers', 'end_date' => '2027-03-31', 'renewal_months' => 12,
            'notice_amount' => 1, 'notice_unit' => 'months']);
    }

    private function day(string $d): CarbonImmutable
    {
        return CarbonImmutable::parse($d, config('app.timezone'));
    }

    public function test_notice_date_counts_months_over_the_year_boundary_and_days()
    {
        $this->assertSame('2026-11-30', $this->contract(['end_date' => '2027-01-31', 'notice_amount' => 2])->noticeDate()->format('Y-m-d'));
        $this->assertSame('2026-12-02', $this->contract(['end_date' => '2027-01-01', 'notice_amount' => 30, 'notice_unit' => 'days'])->noticeDate()->format('Y-m-d'));
        $this->assertNull($this->contract(['notice_amount' => 0])->noticeDate());
        // Zonder opzegtermijn: herinnering vóór de einddatum; eigen aantal dagen gaat voor de standaard
        $this->assertSame('2027-03-21', $this->contract(['notice_amount' => 0, 'remind_days' => 10])->reminderDate()->format('Y-m-d'));
    }

    public function test_reminder_is_created_on_the_right_day_and_never_twice()
    {
        $c = $this->contract(['supplier_id' => Supplier::create(['name' => 'Hosting BV'])->id]);
        // Opzeggen vóór 28-02-2027, 60 dagen vooraf = 30-12-2026
        $this->assertSame('2026-12-30', $c->reminderDate()->format('Y-m-d'));
        $svc = app(ContractService::class);

        $this->assertSame(0, $svc->runDue($this->day('2026-12-29 10:00'))['reminded']);
        $this->assertSame(1, $svc->runDue($this->day('2026-12-30 08:00'))['reminded']);
        $this->assertSame(0, $svc->runDue($this->day('2026-12-30 08:15'))['reminded'], 'Nooit dubbel');
        $this->assertSame(0, $svc->runDue($this->day('2027-01-15'))['reminded']);

        $t = Ticket::sole();
        $this->assertSame($c->id, $t->contract_id);
        $this->assertSame($this->group->id, $t->operator_group_id);
        $this->assertStringContainsString('vóór 28-02-2027: Onderhoud servers', $t->subject);
        $this->assertStringContainsString('Hosting BV', $t->actions()->where('type', 'request')->value('body'));
        $this->assertSame('2027-03-31', $c->fresh()->reminded_for->format('Y-m-d'));
    }

    public function test_renew_moves_end_date_logs_history_and_resets_reminder()
    {
        $c = $this->contract();
        $c->forceFill(['reminded_for' => '2027-03-31'])->save();
        $this->get("/contracten/{$c->id}")->assertOk()->assertInertia(fn ($p) => $p->where('record.actions.0.input.value', '2028-03-31'));

        $this->post("/contracten/{$c->id}/verlengen", ['end_date' => '2027-01-01'])->assertSessionHasErrors('end_date');
        $this->post("/contracten/{$c->id}/verlengen", ['end_date' => '2028-03-31'])->assertSessionHasNoErrors();
        $this->assertSame('2028-03-31', $c->fresh()->end_date->format('Y-m-d'));
        $this->assertTrue(AuditLog::where('subject_type', 'Contract')->where('description', 'Verlengd van 31-03-2027 tot 31-03-2028')->exists());

        // Nieuwe einddatum: de herinnering komt opnieuw (vóór de nieuwe opzegdatum 29-02-2028)
        $this->assertSame(0, app(ContractService::class)->runDue($this->day('2027-12-30'))['reminded']);
        $this->assertSame(1, app(ContractService::class)->runDue($this->day('2027-12-31'))['reminded']);
    }

    public function test_automatic_renewal_extends_on_end_date_without_reminder_when_no_notice()
    {
        $c = $this->contract(['end_date' => '2026-11-30', 'auto_renew' => true, 'notice_amount' => 0]);
        $this->assertNull($c->reminderDate());
        $svc = app(ContractService::class);
        $this->assertSame(['renewed' => 0, 'reminded' => 0], $svc->runDue($this->day('2026-11-30')));
        $this->assertSame(['renewed' => 1, 'reminded' => 0], $svc->runDue($this->day('2026-12-01')));
        $this->assertSame('2027-11-30', $c->fresh()->end_date->format('Y-m-d'));
        $this->assertTrue(AuditLog::where('subject_type', 'Contract')->where('description', 'like', 'Verlengd van 30-11-2026 tot 30-11-2027 (automatisch)')->exists());
        $this->assertSame(0, Ticket::count());

        // Met opzegtermijn: wél een herinnering vóór de opzegdatum (laatste moment om op te zeggen)
        $c2 = $this->contract(['end_date' => '2027-06-30', 'auto_renew' => true, 'notice_amount' => 3]);
        $this->assertSame('2027-01-29', $c2->reminderDate()->format('Y-m-d'));
    }

    public function test_switched_off_module_hides_contracts()
    {
        $this->get('/contracten')->assertOk();
        Setting::put('modules.enabled', ['contracts' => false]);
        Modules::flush();
        $this->get('/contracten')->assertNotFound();
        $this->get('/instellingen/contracten')->assertNotFound();
    }

    public function test_card_overview_attachments_and_objects()
    {
        Storage::fake('local');
        $this->post('/contracten', ['name' => 'Licenties kantoor', 'end_date' => now()->addDays(30)->format('Y-m-d'), 'renewal_months' => 12,
            'notice_amount' => 0, 'notice_unit' => 'months', 'auto_renew' => false, 'costs' => '1200', 'costs_period' => 'year'])->assertSessionHasNoErrors();
        $c = Contract::sole();
        $this->assertSame('€ 1.200,00 per jaar', $c->costsText());

        $this->get('/contracten?status=binnenkort')->assertOk();
        $this->get('/contracten')->assertOk();

        $this->post("/contracten/{$c->id}/bijlagen", ['files' => [UploadedFile::fake()->create('contract.pdf', 20, 'application/pdf')]])->assertSessionHasNoErrors();
        $a = $c->attachments()->sole();
        $this->get("/contracten/bijlagen/{$a->id}")->assertOk();
        $this->get("/contracten/{$c->id}")->assertOk()->assertInertia(fn ($p) => $p->where('values._attachments.0.name', 'contract.pdf'));
        $this->delete("/contracten/bijlagen/{$a->id}")->assertRedirect();
        $this->assertSame(0, $c->attachments()->count());

        // Object koppelen: zichtbaar op het contract, op de assetkaart en het contract op de leverancierskaart
        $asset = Asset::create(['asset_type_id' => AssetType::create(['name' => 'Server'])->id, 'number' => 'FC5', 'data' => []]);
        $this->post("/contracten/{$c->id}/objecten", ['ids' => [$asset->id]])->assertSessionHasNoErrors();
        $this->get("/contracten/{$c->id}")->assertInertia(fn ($p) => $p->where('values._objects.0.number', 'FC5'));
        $cases = collect($this->get("/assets/{$asset->id}")->viewData('page')['props']['asset']['cases']);
        $this->assertSame('Licenties kantoor', $cases->firstWhere('kind', 'Contract')['subject']);
        $supplier = Supplier::create(['name' => 'Software BV']);
        $c->update(['supplier_id' => $supplier->id]);
        $this->get("/leveranciers/{$supplier->id}")->assertInertia(fn ($p) => $p->where('tabs.4.label', 'Contracten')->has('tabs.4.rows', 1));
    }

    private function type(bool $sale): int
    {
        return LookupValue::query()->list('contract_types')->get()->first(fn ($v) => (bool) ($v->meta['sale'] ?? false) === $sale)->id;
    }

    public function test_sale_contract_reminds_to_offer_renewal_to_the_customer_contact()
    {
        $org = Organisation::create(['name' => 'Klant BV']);
        $contact = Person::create(['last_name' => 'Klant', 'organisation_id' => $org->id]);
        $this->post('/contracten', ['name' => 'Werkplekbeheer Klant', 'contract_type_id' => $this->type(true), 'supplier_id' => Supplier::create(['name' => 'X'])->id,
            'organisation_id' => $org->id, 'contact_person_id' => $contact->id, 'end_date' => '2027-03-31', 'renewal_months' => 12, 'notice_amount' => 1, 'notice_unit' => 'months'])->assertSessionHasNoErrors();
        $c = Contract::sole();
        $this->assertNull($c->supplier_id, 'Verkoop: geen leverancier');
        $this->assertTrue($c->isSale());
        app(ContractService::class)->runDue($this->day('2026-12-30'));
        $t = Ticket::sole();
        $this->assertStringStartsWith('Verlenging aanbieden vóór 28-02-2027', $t->subject);
        $this->assertSame($contact->id, $t->caller_id);
        $this->assertTrue($c->linkedTickets()->whereKey($t->id)->exists(), 'Herinnering staat bij Koppelingen');
    }

    public function test_contract_links_on_ticket_with_organisation_filter_and_koppelingen_tab()
    {
        $org = Organisation::create(['name' => 'Klant BV']);
        $own = $this->contract(['name' => 'Onderhoud Klant', 'organisation_id' => $org->id, 'contract_type_id' => $this->type(true)]);
        $other = $this->contract(['name' => 'Ander contract']);
        $ticket = Ticket::query()->forceCreate(['number' => 'C1', 'line' => 1, 'subject' => 'Printer', 'caller_organisation_id' => $org->id]);

        // Keuzelijst: eerst contracten van de organisatie, met "Andere contracten tonen"
        $r = $this->getJson("/contracten/aanvullen?lijst=1&organisatie={$org->id}")->assertHeader('X-Contractfilter', 'aan');
        $this->assertSame(['Onderhoud Klant'], collect($r->json())->pluck('text')->all());
        $r = $this->getJson("/contracten/aanvullen?lijst=1&alle=1&organisatie={$org->id}")->assertHeader('X-Contractfilter', 'uit');
        $this->assertCount(2, $r->json());

        // Op de melding: verkoopcontract van de klant als suggestie; koppelen en ontkoppelen
        $this->get("/meldingen/{$ticket->id}")->assertInertia(fn ($p) => $p->where('ticket.contracts.suggested.0.name', 'Onderhoud Klant')->has('ticket.contracts.linked', 0));
        $this->post("/meldingen/{$ticket->id}/contracten", ['contract_id' => $own->id])->assertRedirect();
        $this->get("/meldingen/{$ticket->id}")->assertInertia(fn ($p) => $p->where('ticket.contracts.linked.0.name', 'Onderhoud Klant')->has('ticket.contracts.suggested', 0));

        // Contractkaart: tabblad Koppelingen met meldingen en personen (koppelen via het koppelvenster)
        $person = Person::create(['last_name' => 'Gebruiker']);
        $this->post("/contracten/{$own->id}/koppelen/personen", ['target_id' => $person->id])->assertRedirect();
        $this->get("/contracten/{$own->id}")->assertInertia(fn ($p) => $p->where('tabs.0.group', 'Koppelingen')->where('tabs.0.rows.0.id', $ticket->id)
            ->where('tabs.3.key', 'objecten')->where('tabs.4.key', 'personen')->where('tabs.4.rows.0.id', $person->id));
        $this->get("/personen/{$person->id}")->assertInertia(fn ($p) => $p->where('tabs', fn ($tabs) => collect($tabs)->firstWhere('key', 'contracten')['rows'][0]['id'] === $own->id));
        $this->get("/organisaties/{$org->id}")->assertInertia(fn ($p) => $p->where('tabs', fn ($tabs) => collect($tabs)->firstWhere('key', 'contracten')['count'] === 1));

        $this->delete("/meldingen/{$ticket->id}/contracten/{$own->id}")->assertRedirect();
        $this->assertSame(0, $own->linkedTickets()->count());
        $this->assertSame(0, $other->linkedTickets()->count());
    }

    public function test_attachment_types_costs_summary_and_type_filter_are_configurable()
    {
        Storage::fake('local');
        $c = $this->contract(['contract_type_id' => $this->type(false), 'costs' => 100, 'costs_period' => 'month']);
        $this->contract(['name' => 'Verkoop', 'contract_type_id' => $this->type(true), 'costs' => 1000, 'costs_period' => 'year']);
        $invoice = LookupValue::query()->list('contract_attachment_types')->where('name', 'Factuur')->value('id');
        $this->post("/contracten/{$c->id}/bijlagen", ['files' => [UploadedFile::fake()->create('f.pdf', 5, 'application/pdf')], 'category_id' => $invoice])->assertSessionHasNoErrors();
        $this->assertSame($invoice, $c->attachments()->sole()->category_id);

        // Een eigen soort contract erbij (opzoeklijst)
        $lease = LookupValue::create(['list' => 'contract_types', 'name' => 'Lease', 'position' => 9]);
        $this->contract(['name' => 'Leaseauto', 'contract_type_id' => $lease->id, 'costs' => 300, 'costs_period' => 'month']);

        $page = $this->get('/contracten')->assertOk()->viewData('page')['props'];
        $this->assertStringContainsString('Inkoop € 1.200 per jaar', $page['summary']);
        $this->assertStringContainsString('Verkoop € 1.000 per jaar', $page['summary']);
        $this->assertStringContainsString('Lease € 3.600 per jaar', $page['summary']);
        $rows = $this->get('/contracten?soort=s'.$lease->id)->viewData('page')['props']['rows'];
        $this->assertSame(['Leaseauto'], collect($rows)->pluck('title')->all());
    }
}
