<?php

namespace Tests\Feature\Portal;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\PersonNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class PortalPasswordTest extends TestCase
{
    use InteractsWithTenant;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app(SeedTicketDefaults::class)();
        OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
    }

    public function test_shared_account_logs_in_with_login_name_and_password_and_sees_whole_organisation()
    {
        $klant = Organisation::create(['name' => 'Klant BV']);
        $shared = Person::create(['first_name' => 'Storingen', 'last_name' => 'Klant BV', 'email' => 'it@klant.test', 'organisation_id' => $klant->id,
            'ssp_access' => true, 'ssp_login' => 'klantbv', 'ssp_visibility_requests' => 'organisation']);
        $collega = Person::create(['first_name' => 'Jan', 'last_name' => 'Klant', 'organisation_id' => $klant->id]);
        $ander = Person::create(['first_name' => 'Ander', 'last_name' => 'Bedrijf', 'organisation_id' => Organisation::create(['name' => 'Ander'])->id]);

        // Behandelaar stelt het wachtwoord in op de persoonskaart
        $op = User::factory()->create();
        $op->permissionGroups()->attach(PermissionGroup::create(['name' => 'Relaties', 'permissions' => ['relations.persons' => ['read', 'write']]]));
        $this->actingAs($op)->post("/personen/{$shared->id}/portaalwachtwoord", ['mode' => 'set', 'password' => 'Storing-Klant-2026!'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Storing-Klant-2026!', $shared->fresh()->ssp_password));
        auth()->logout();

        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'KLANTBV', 'password' => 'fout'])->assertSessionHasErrors('login');
        $this->assertGuest('portal');
        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'KLANTBV', 'password' => 'Storing-Klant-2026!'])->assertRedirect('/portaal');
        $this->assertAuthenticatedAs($shared, 'portal');

        $mk = fn (Person $p) => app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $p->id, 'subject' => 'x', 'operator_group_id' => OperatorGroup::sole()->id], null);
        $mk($collega);
        $vreemd = $mk($ander);
        $this->get('/portaal/meldingen?mijn=0')->assertInertia(fn (Assert $p) => $p->where('canWiden', true)->has('rows', 1));
        $this->get("/portaal/meldingen/{$vreemd->id}")->assertNotFound();
    }

    public function test_methods_setting_and_own_password_change()
    {
        $p = Person::create(['first_name' => 'Sanne', 'last_name' => 'Jansen', 'email' => 'sanne@example.com', 'ssp_access' => true]);
        $p->forceFill(['ssp_password' => Hash::make('Oud-Wachtwoord-1!')])->save();

        // Alleen inloglink: wachtwoord geweigerd
        Setting::put('portal.settings', ['login_methods' => 'link']);
        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'sanne@example.com', 'password' => 'Oud-Wachtwoord-1!'])->assertForbidden();
        // Alleen wachtwoord: geen inloglink
        Setting::put('portal.settings', ['login_methods' => 'password']);
        $this->post('/portaal/inloggen', ['email' => 'sanne@example.com'])->assertForbidden();

        Setting::put('portal.settings', ['login_methods' => 'both']);
        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'sanne@example.com', 'password' => 'Oud-Wachtwoord-1!'])->assertRedirect('/portaal');
        $this->put('/portaal/profiel/wachtwoord', ['current' => 'fout', 'password' => 'Nieuw-Wachtwoord-2!', 'password_confirmation' => 'Nieuw-Wachtwoord-2!'])
            ->assertSessionHasErrors('current');
        $this->put('/portaal/profiel/wachtwoord', ['current' => 'Oud-Wachtwoord-1!', 'password' => 'Nieuw-Wachtwoord-2!', 'password_confirmation' => 'Nieuw-Wachtwoord-2!'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Nieuw-Wachtwoord-2!', $p->fresh()->ssp_password));
    }

    public function test_person_numbers_are_assigned_on_create_and_backfilled()
    {
        $zonder = Person::create(['first_name' => 'Oud', 'last_name' => 'Persoon']);
        $this->assertNull($zonder->number);
        Setting::put('persons.numbering', ['enabled' => true, 'format' => 'K{####}', 'next' => 5]);
        $nieuw = Person::create(['first_name' => 'Nieuw', 'last_name' => 'Persoon']);
        $this->assertSame('K0005', $nieuw->number);
        $this->assertSame(1, PersonNumber::backfill());
        $this->assertSame('K0006', $zonder->fresh()->number);
    }

    public function test_login_ignores_operator_intended_url_and_reply_keeps_formatting_and_photos()
    {
        Storage::fake('local');
        $p = Person::create(['first_name' => 'Lotte', 'last_name' => 'de Vries', 'email' => 'lotte@example.com', 'ssp_access' => true, 'ssp_login' => '1021288']);
        $p->forceFill(['ssp_password' => Hash::make('Paarden-Test-1!')])->save();
        // Eerder geprobeerd /dashboard te openen (behandelaarsdeel) → na portaal-inloggen tóch naar het portaal
        $this->withSession(['url.intended' => 'http://localhost/dashboard'])
            ->post('/portaal/inloggen/wachtwoord', ['login' => '1021288', 'password' => 'Paarden-Test-1!'])->assertRedirect('/portaal');

        $t = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $p->id, 'subject' => 'Printer', 'operator_group_id' => OperatorGroup::sole()->id], null);
        $up = $this->postJson("/portaal/meldingen/{$t->id}/bijlagen", ['files' => [UploadedFile::fake()->image('foto.png')]])->assertOk()->json();
        $this->assertStringStartsWith('/portaal/bijlagen/', $up[0]['url']);
        $this->get($up[0]['url'].'?bekijken=1')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->post("/portaal/meldingen/{$t->id}/reactie", ['message' => '<p><strong>Vet</strong> <script>x</script></p><img src="'.$up[0]['url'].'?bekijken=1">'])->assertSessionHasNoErrors();
        $body = $t->actions()->where('author_person_id', $p->id)->value('body');
        $this->assertStringContainsString('<strong>Vet</strong>', $body);
        $this->assertStringNotContainsString('<script', $body);
        $this->assertStringContainsString('src="/bijlagen/', $body, 'Opgeslagen met het behandelaarsadres');
        $this->get("/portaal/meldingen/{$t->id}")->assertInertia(fn (Assert $page) => $page
            ->has('ticket.timeline', 1) // foto staat in het bericht, dus niet nog eens los
            ->where('ticket.timeline.0.body', fn ($b) => str_contains($b, 'src="/portaal/bijlagen/'))
            ->where('ticket.timeline.0.from_caller', true));
    }

    public function test_login_with_personnel_number_for_portal_and_operator()
    {
        // Portaal: personeelsnummer als inlognaam
        $p = Person::create(['first_name' => 'Els', 'last_name' => 'Jansen', 'number' => 'P012345', 'email' => 'els@example.com', 'ssp_access' => true]);
        $p->forceFill(['ssp_password' => Hash::make('Portaal-Wachtwoord-2026!')])->save();
        $this->post('/portaal/inloggen/wachtwoord', ['login' => 'p012345', 'password' => 'Portaal-Wachtwoord-2026!'])->assertRedirect('/portaal');
        $this->assertAuthenticatedAs($p, 'portal');
        auth('portal')->logout();

        // Behandelaar: personeelsnummer van de gekoppelde persoon
        $person = Person::create(['first_name' => 'Kees', 'last_name' => 'Behandelaar', 'number' => 'B000777']);
        $u = User::factory()->create(['person_id' => $person->id, 'password' => Hash::make('Behandelaar-2026!x'), 'can_login' => true]);
        $this->post('/login', ['email' => 'b000777', 'password' => 'fout'])->assertSessionHasErrors();
        $this->assertGuest('web');
        $this->post('/login', ['email' => 'B000777', 'password' => 'Behandelaar-2026!x']);
        $this->assertAuthenticatedAs($u, 'web');
    }
}
