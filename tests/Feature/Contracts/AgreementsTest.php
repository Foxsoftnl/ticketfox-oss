<?php

namespace Tests\Feature\Contracts;

use App\Actions\Tenants\SeedDefaultLists;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Agreement;
use App\Models\AgreementTemplate;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetType;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Setting;
use App\Models\User;
use App\Services\AssetService;
use App\Support\Modules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Overeenkomsten: op naam zetten mag altijd, uitreiken volgens de regel, ondertekenen in het portaal, innemen beëindigt. */
class AgreementsTest extends TestCase
{
    use InteractsWithTenant;

    private User $op;

    private AssetType $laptop;

    private Person $person;

    private AgreementTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        app(SeedTicketDefaults::class)();
        app(SeedDefaultLists::class)();
        // Nieuwe functies staan standaard uit; voor deze tests aanzetten
        Setting::put('modules.enabled', ['contracts' => true]);
        Modules::flush();
        $this->op = $this->fullRightsUser();
        $this->actingAs($this->op);
        $this->laptop = AssetType::create(['name' => 'Laptop']);
        $org = Organisation::create(['name' => 'Bakkerij']);
        $this->person = Person::create(['first_name' => 'Sanne', 'last_name' => 'Jansen', 'email' => 'sanne@example.com', 'ssp_access' => true, 'organisation_id' => $org->id]);
        $this->template = AgreementTemplate::create(['name' => 'Bruikleen', 'active' => true, 'body' => '<p>{naam} van {organisatie} ontvangt:</p><p>{assets-lijst}</p>']);
    }

    private function rule(string $mode, string $org = ''): void
    {
        Setting::put('agreements.settings', ['rules' => [['asset_type' => (string) $this->laptop->id, 'organisation' => $org, 'mode' => $mode, 'template' => (string) $this->template->id]], 'bundle_minutes' => 15]);
    }

    private function assign(string $number): AssetAssignment
    {
        $asset = Asset::create(['asset_type_id' => $this->laptop->id, 'number' => $number, 'data' => ['serienummer' => 'SN-'.$number]]);
        app(AssetService::class)->assign($asset, 'person', $this->person->id, $this->op);

        return AssetAssignment::where('asset_id', $asset->id)->sole();
    }

    public function test_assigning_always_works_and_bundles_into_one_agreement()
    {
        $this->rule('required');
        $a = $this->assign('LT-1');
        $b = $this->assign('LT-2');
        $this->assertNotNull($a->id);
        $agreement = Agreement::sole();
        $this->assertSame('to_sign', $agreement->status);
        $this->assertEqualsCanonicalizing(['LT-1', 'LT-2'], $agreement->linkedAssets()->pluck('number')->all());

        // Geen regel: geen overeenkomst
        Setting::put('agreements.settings', ['rules' => []]);
        $this->assign('LT-3');
        $this->assertSame(1, Agreement::count());
    }

    public function test_hand_out_is_blocked_when_required_and_warns_when_warning()
    {
        $this->rule('required');
        $as = $this->assign('LT-1');
        $this->post("/assets/{$as->asset_id}/toewijzingen/{$as->id}/uitreiken")->assertSessionHasErrors('handout');
        $this->assertNull($as->fresh()->handed_out_at);

        $this->rule('warn');
        $this->post("/assets/{$as->asset_id}/toewijzingen/{$as->id}/uitreiken")->assertSessionHasErrors('handout');
        $this->post("/assets/{$as->asset_id}/toewijzingen/{$as->id}/uitreiken", ['bevestigd' => 1])->assertSessionHasNoErrors();
        $this->assertNotNull($as->fresh()->handed_out_at);
        $this->get("/assets/{$as->asset_id}")->assertInertia(fn ($p) => $p->where('asset.assignments.0.handout.signed', false)->where('asset.assignments.0.handout.mode', 'warn'));
    }

    public function test_signing_in_the_portal_makes_a_pdf_and_allows_hand_out()
    {
        $this->rule('required');
        $as = $this->assign('LT-1');
        $agreement = Agreement::sole();

        $this->actingAs($this->person, 'portal');
        $this->get('/portaal')->assertInertia(fn ($p) => $p->where('portal.agreements', 1));
        $this->get("/portaal/overeenkomsten/{$agreement->id}")->assertOk()
            ->assertInertia(fn ($p) => $p->component('portaal/overeenkomst')->where('agreement.body', fn ($b) => str_contains($b, e($this->person->display_name).' van Bakkerij') && str_contains($b, 'SN-LT-1')));
        $this->post("/portaal/overeenkomsten/{$agreement->id}", ['name' => 'Sanne Jansen'])->assertSessionHasErrors('agree');
        $this->post("/portaal/overeenkomsten/{$agreement->id}", ['agree' => true, 'name' => 'Sanne Jansen', 'signature' => 'data:image/png;base64,iVBORw0KGgo='])
            ->assertRedirect('/portaal/overeenkomsten');

        $agreement->refresh();
        $this->assertSame('signed', $agreement->status);
        $this->assertSame('portal', $agreement->signed_via);
        $this->assertSame('application/pdf', $agreement->attachments()->sole()->mime);
        Storage::disk('local')->assertExists($agreement->attachments()->sole()->path);

        auth('portal')->logout();
        $this->actingAs($this->op);
        $this->post("/assets/{$as->asset_id}/toewijzingen/{$as->id}/uitreiken")->assertSessionHasNoErrors();
        $this->assertNotNull($as->fresh()->handed_out_at);
    }

    public function test_paper_signature_and_taking_back_all_assets_ends_the_agreement()
    {
        $this->rule('required');
        $a = $this->assign('LT-1');
        $b = $this->assign('LT-2');
        $agreement = Agreement::sole();
        $this->post("/overeenkomsten/{$agreement->id}/papier", ['signed_name' => 'S. Jansen'])->assertSessionHasNoErrors();
        $this->assertSame('signed', $agreement->fresh()->status);
        $this->assertSame('paper', $agreement->fresh()->signed_via);

        $this->post("/assets/{$a->asset_id}/toewijzingen/{$a->id}/innemen")->assertRedirect();
        $this->assertSame('signed', $agreement->fresh()->status, 'Er is nog een asset in bruikleen');
        $this->post("/assets/{$b->asset_id}/toewijzingen/{$b->id}/innemen")->assertRedirect();
        $this->assertSame('ended', $agreement->fresh()->status);
        $this->assertSame(0, AssetAssignment::count());
    }

    public function test_signed_agreement_can_be_ended_and_reopened_by_hand()
    {
        $this->rule('required');
        $this->assign('LT-9');
        $agreement = Agreement::sole();
        // Nog niet ondertekend: beëindigen kan niet
        $this->post("/overeenkomsten/{$agreement->id}/beeindigen")->assertStatus(422);
        $this->post("/overeenkomsten/{$agreement->id}/papier", ['signed_name' => 'S. Jansen'])->assertSessionHasNoErrors();

        $this->post("/overeenkomsten/{$agreement->id}/beeindigen", ['reason' => 'Uit dienst'])->assertSessionHasNoErrors();
        $this->assertSame('ended', $agreement->fresh()->status);
        $this->assertNotNull($agreement->fresh()->ended_at);

        $this->post("/overeenkomsten/{$agreement->id}/heropenen")->assertSessionHasNoErrors();
        $this->assertSame('signed', $agreement->fresh()->status);
        $this->assertNull($agreement->fresh()->ended_at);
    }

    public function test_pdf_template_is_shown_in_the_portal_and_kept_unchanged_with_a_signing_proof()
    {
        // Sjabloon als pdf: de servicedesk uploadt een eigen document
        $this->template->update(['kind' => 'pdf']);
        $original = "%PDF-1.4\n% eigen overeenkomst\n%%EOF";
        $file = UploadedFile::fake()->createWithContent('Bruikleen.pdf', $original);
        $this->post("/overeenkomstsjablonen/{$this->template->id}/bijlagen", ['files' => [$file]])->assertSessionHasNoErrors();
        $this->post("/overeenkomstsjablonen/{$this->template->id}/bijlagen", ['files' => [UploadedFile::fake()->create('virus.exe', 1)]])->assertSessionHasErrors();

        $this->rule('required');
        $this->assign('LT-5');
        $agreement = Agreement::sole();

        $this->actingAs($this->person, 'portal');
        $this->get("/portaal/overeenkomsten/{$agreement->id}")->assertInertia(fn ($p) => $p->where('agreement.pdf_url', "/portaal/overeenkomsten/{$agreement->id}/document"));
        $this->get("/portaal/overeenkomsten/{$agreement->id}/document")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->post("/portaal/overeenkomsten/{$agreement->id}", ['agree' => true, 'name' => 'Sanne Jansen'])->assertRedirect('/portaal/overeenkomsten');

        $agreement->refresh();
        $this->assertSame('signed', $agreement->status);
        $this->assertSame(hash('sha256', $original), $agreement->document_hash);
        // Origineel ongewijzigd + ondertekeningsbewijs
        $this->assertSame(2, $agreement->attachments()->count());
        $copy = $agreement->attachments()->where('name', 'Bruikleen.pdf')->sole();
        $this->assertSame($original, Storage::disk('local')->get($copy->path));
        $this->assertTrue($agreement->attachments()->where('name', 'like', 'Ondertekening %')->exists());
    }

    public function test_organisation_rule_overrides_the_rule_for_all_organisations()
    {
        Setting::put('agreements.settings', ['rules' => [
            ['asset_type' => (string) $this->laptop->id, 'organisation' => '', 'mode' => 'required', 'template' => ''],
            ['asset_type' => (string) $this->laptop->id, 'organisation' => (string) $this->person->organisation_id, 'mode' => 'none', 'template' => ''],
        ]]);
        $as = $this->assign('LT-1');
        $this->assertSame(0, Agreement::count());
        $this->post("/assets/{$as->asset_id}/toewijzingen/{$as->id}/uitreiken")->assertSessionHasNoErrors();

        // Overzicht, kaart en persoonskaart
        $this->rule('required');
        $this->assign('LT-9');
        $this->get('/overeenkomsten?status=to_sign')->assertOk();
        $agreement = Agreement::sole();
        $this->get("/overeenkomsten/{$agreement->id}")->assertOk();
        $this->get("/personen/{$this->person->id}")->assertInertia(fn ($p) => $p->where('tabs', fn ($tabs) => collect($tabs)->firstWhere('key', 'overeenkomsten')['count'] === 1));
    }
}
