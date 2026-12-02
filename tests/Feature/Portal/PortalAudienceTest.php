<?php

namespace Tests\Feature\Portal;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\PersonGroup;
use App\Models\PortalService;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Persoonsgroepen en "Beschikbaar voor" van portaaldiensten en -formulieren. */
class PortalAudienceTest extends TestCase
{
    use InteractsWithTenant;

    private Organisation $acme;

    private Person $eva;

    private PersonGroup $servers;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app(SeedTicketDefaults::class)();
        OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line', 'changes']]);
        Setting::put('portal.settings', ['access' => 'all']);
        $this->acme = Organisation::create(['name' => 'Acme']);
        $this->eva = Person::create(['first_name' => 'Eva', 'last_name' => 'Jansen', 'email' => 'eva@acme.test', 'organisation_id' => $this->acme->id]);
        $this->servers = PersonGroup::create(['name' => 'Kan servers aanvragen']);
    }

    public function test_form_for_a_person_group_is_only_visible_to_its_members()
    {
        $s = PortalService::create(['name' => 'Infrastructuur', 'icon' => 'database']);
        $open = $s->forms()->create(['name' => 'Storing melden', 'result' => 'ticket1']);
        $server = $s->forms()->create(['name' => 'Nieuwe server', 'result' => 'ticket1', 'person_group_ids' => [$this->servers->id]]);
        $this->actingAs($this->eva, 'portal');

        $this->get("/portaal/diensten/{$s->id}")->assertInertia(fn (Assert $p) => $p->where('forms', fn ($f) => collect($f)->pluck('id')->all() === [$open->id]));
        $this->get("/portaal/formulieren/{$server->id}")->assertNotFound();
        $this->post("/portaal/formulieren/{$server->id}", ['answers' => []])->assertNotFound();

        $this->eva->personGroups()->attach($this->servers);
        $this->actingAs($this->eva->fresh(), 'portal');
        $this->get("/portaal/diensten/{$s->id}")->assertInertia(fn (Assert $p) => $p->where('forms', fn ($f) => collect($f)->pluck('id')->all() === [$open->id, $server->id]));
        $this->get("/portaal/formulieren/{$server->id}")->assertOk();
    }

    public function test_service_with_only_hidden_forms_disappears()
    {
        $s = PortalService::create(['name' => 'Servers', 'icon' => 'database']);
        $s->forms()->create(['name' => 'Nieuwe server', 'result' => 'ticket1', 'person_group_ids' => [$this->servers->id]]);
        $this->actingAs($this->eva, 'portal');

        $this->get('/portaal/diensten')->assertInertia(fn (Assert $p) => $p->where('services', []));
        $this->get("/portaal/diensten/{$s->id}")->assertNotFound();

        $this->eva->personGroups()->attach($this->servers);
        $this->actingAs($this->eva->fresh(), 'portal');
        $this->get('/portaal/diensten')->assertInertia(fn (Assert $p) => $p->has('services', 1));
    }

    public function test_service_audience_combines_organisation_and_person_group()
    {
        $other = Organisation::create(['name' => 'Ander BV']);
        $s = PortalService::create(['name' => 'Rechten', 'icon' => 'key', 'organisation_ids' => [$this->acme->id], 'person_group_ids' => [$this->servers->id]]);
        $s->forms()->create(['name' => 'Rechten aanvragen', 'result' => 'ticket1']);
        $outsider = Person::create(['first_name' => 'Kees', 'last_name' => 'Vreemd', 'email' => 'kees@ander.test', 'organisation_id' => $other->id]);
        $outsider->personGroups()->attach($this->servers);

        $this->assertFalse($s->visibleTo($this->eva), 'Goede organisatie, maar niet in de groep');
        $this->assertFalse($s->visibleTo($outsider), 'In de groep, maar andere organisatie');
        $this->eva->personGroups()->attach($this->servers);
        $this->assertTrue($s->visibleTo($this->eva->fresh()));
    }

    public function test_operator_manages_person_groups_and_form_audience()
    {
        $admin = User::factory()->create();
        $admin->permissionGroups()->attach(PermissionGroup::create(['name' => 'Beheer', 'permissions' => [
            'relations.persons' => ['read', 'write', 'create', 'archive', 'delete'], 'portal.services' => ['read', 'write', 'create', 'archive', 'delete'],
        ]]));
        $this->actingAs($admin);

        $this->post('/persoonsgroepen', ['name' => 'Mag rechten aanvragen', 'description' => 'Teamleiders'])->assertSessionHasNoErrors();
        $group = PersonGroup::query()->where('name', 'Mag rechten aanvragen')->sole();
        $this->post("/persoonsgroepen/{$group->id}/koppelen/personen", ['target_id' => $this->eva->id])->assertSessionHasNoErrors();
        $this->assertTrue($this->eva->personGroups()->whereKey($group->id)->exists());

        // Persoonskaart: tabblad Persoonsgroepen
        $this->get("/personen/{$this->eva->id}")->assertInertia(fn (Assert $p) => $p
            ->where('tabs', fn ($tabs) => collect($tabs)->firstWhere('key', 'persoonsgroepen')['count'] === 1));

        $s = PortalService::create(['name' => 'Accounts', 'icon' => 'key']);
        $this->post("/portaaldiensten/{$s->id}/formulieren", ['name' => 'Rechten aanvragen', 'result' => 'ticket1', 'fields' => [],
            'person_group_ids' => [$group->id], 'organisation_ids' => []])->assertSessionHasNoErrors();
        $f = $s->forms()->sole();
        $this->assertSame([$group->id], $f->person_group_ids);
        $this->assertNull($f->organisation_ids);
    }
}
