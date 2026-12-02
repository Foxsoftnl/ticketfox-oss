<?php

namespace Tests\Feature\Relations;

use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class ResourcesTest extends TestCase
{
    use InteractsWithTenant;

    private function admin(): User
    {
        $person = Person::create(['last_name' => 'Beheerder', 'first_name' => 'Ad', 'email' => 'ad'.uniqid().'@example.com']);

        return $this->fullRightsUser(['person_id' => $person->id]);
    }

    /** Behandelaar met alleen de opgegeven rechten (via bak → rechtengroep). */
    private function operatorWith(array $permissions): User
    {
        $user = User::factory()->create();
        $rights = PermissionGroup::create(['name' => 'Test '.uniqid(), 'permissions' => $permissions]);
        $group = OperatorGroup::create(['name' => 'Bak '.uniqid(), 'tasks' => ['first_line']]);
        $group->permissionGroups()->attach($rights);
        $group->operators()->attach($user);

        return $user;
    }

    public function test_admin_can_create_update_and_archive_an_organisation()
    {
        $this->actingAs($this->admin());

        $this->post('/organisaties', ['name' => 'Bakkerij', 'city' => 'Alkmaar', 'is_own' => false])
            ->assertRedirect('/organisaties/1')
            ->assertSessionHas('replaced_tab', '/organisaties/nieuw');

        $this->put('/organisaties/1', ['name' => 'Bakkerij De Korenschoof', 'city' => 'Alkmaar'])->assertSessionHasNoErrors();
        $this->assertSame('Bakkerij De Korenschoof', Organisation::find(1)->name);

        $this->post('/organisaties/1/archiveren')->assertRedirect()->assertSessionMissing('success');
        $this->assertTrue(Organisation::find(1)->isArchived());
        $this->get('/organisaties')->assertInertia(fn (Assert $p) => $p->component('resource/index')->has('rows', 0));
        $this->get('/organisaties?gearchiveerd=1')->assertInertia(fn (Assert $p) => $p->has('rows', 1));
    }

    public function test_person_card_shows_mode_dependent_labels_and_related_tabs()
    {
        $this->actingAs($this->admin());
        $org = Organisation::create(['name' => 'Acme']);
        Person::create(['last_name' => 'Jansen', 'first_name' => 'Sanne', 'organisation_id' => $org->id]);

        $this->get("/organisaties/{$org->id}")->assertInertia(fn (Assert $p) => $p
            ->component('resource/card')
            ->where('tabs', fn ($tabs) => ($p = collect($tabs)->firstWhere('key', 'personen'))
                && $p['label'] === 'Personen' && $p['count'] === 1 && $p['rows'][0]['title'] === 'Jansen, Sanne'));
    }

    public function test_overviews_can_be_sorted_on_every_column()
    {
        $this->actingAs($this->admin());
        $b = Organisation::create(['name' => 'Beta']);
        $a = Organisation::create(['name' => 'Alfa']);
        Person::create(['last_name' => 'Zwart', 'organisation_id' => $a->id]);
        Person::create(['last_name' => 'Aalbers', 'organisation_id' => $b->id]);

        $this->get('/personen?sort=organisation&dir=asc')->assertInertia(fn (Assert $p) => $p->where('rows.0.title', 'Zwart')->where('filters.sort', 'organisation'));
        $this->get('/personen?sort=name&dir=desc')->assertInertia(fn (Assert $p) => $p->where('rows.0.title', 'Zwart'));

        foreach (['organisaties', 'personen', 'vestigingen', 'behandelaars', 'behandelaarsgroepen', 'rechtengroepen'] as $slug) {
            $columns = $this->get("/{$slug}")->viewData('page')['props']['meta']['columns'];
            foreach ($columns as $c) {
                $this->assertTrue($c['sortable'], "{$slug}.{$c['key']} is niet sorteerbaar");
                $this->get("/{$slug}?sort={$c['key']}&dir=desc")->assertOk();
            }
        }
    }

    public function test_permissions_are_enforced()
    {
        $reader = $this->operatorWith(['relations.persons' => ['read']]);
        $this->actingAs($reader);

        $this->get('/personen')->assertOk();
        $this->get('/personen/nieuw')->assertForbidden();
        $this->post('/personen', ['last_name' => 'X', 'number' => 'K1', 'type' => 'customer', 'language' => 'nl', 'ssp_visibility_requests' => 'own', 'ssp_visibility_assets' => 'own'])->assertForbidden();
        $this->get('/organisaties')->assertForbidden();
        $this->get('/rechtengroepen')->assertForbidden();
        $this->get('/zoek/organisaties?q=a')->assertForbidden();
    }

    public function test_operator_without_rights_group_management_cannot_link_rights()
    {
        $user = $this->operatorWith(['admin.operator_groups' => ['read', 'write']]);
        $group = OperatorGroup::create(['name' => 'Doelbak']);
        $rights = PermissionGroup::create(['name' => 'Alles', 'permissions' => ['admin.permission_groups' => ['read']]]);

        $this->actingAs($user)->put("/behandelaarsgroepen/{$group->id}", [
            'name' => 'Doelbak', 'permission_groups' => [$rights->id], 'tasks' => [], 'operators' => [],
        ])->assertSessionHasNoErrors();

        $this->assertCount(0, $group->fresh()->permissionGroups, 'Rechten mogen niet via een bak worden opgehoogd zonder rechtengroep-beheer');
    }

    public function test_links_tab_attaches_and_detaches_many_to_many()
    {
        $this->actingAs($this->admin());
        $group = OperatorGroup::create(['name' => 'Werkplekbeheer']);
        $rights = PermissionGroup::create(['name' => 'Meldingen', 'permissions' => []]);
        $operator = User::factory()->create();

        $this->post("/behandelaarsgroepen/{$group->id}/koppelen/behandelaars", ['target_id' => $operator->id])->assertRedirect();
        $this->post("/behandelaarsgroepen/{$group->id}/koppelen/rechtengroepen", ['target_id' => $rights->id])->assertRedirect();
        $this->assertTrue($group->operators()->whereKey($operator->id)->exists());
        $this->assertTrue($rights->operatorGroups()->whereKey($group->id)->exists());

        // Andersom vanaf de behandelaar ontkoppelen
        $this->post("/behandelaars/{$operator->id}/koppelen/behandelaarsgroepen", ['target_id' => $group->id, 'unlink' => true])->assertRedirect();
        $this->assertFalse($group->operators()->whereKey($operator->id)->exists());

        $page = $this->get("/rechtengroepen/{$rights->id}")->assertOk();
        $this->assertSame(1, $page->viewData('page')['props']['tabs'][0]['count']);
    }

    public function test_linking_rights_via_tab_requires_rights_group_management()
    {
        $user = $this->operatorWith(['admin.operator_groups' => ['read', 'write']]);
        $group = OperatorGroup::create(['name' => 'Doelbak']);
        $rights = PermissionGroup::create(['name' => 'Alles', 'permissions' => []]);

        $this->actingAs($user)->post("/behandelaarsgroepen/{$group->id}/koppelen/rechtengroepen", ['target_id' => $rights->id])->assertForbidden();
        $this->assertCount(0, $group->fresh()->permissionGroups);
    }

    public function test_new_operator_opens_invitation_tab_and_can_be_linked_to_groups()
    {
        Mail::fake();
        $this->actingAs($this->admin());
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);

        $person = Person::create(['first_name' => 'Piet', 'last_name' => 'Post', 'email' => 'PIET@example.com']);
        $this->post('/behandelaars', ['person_id' => $person->id, 'groups' => [$group->id], 'is_admin' => false])
            ->assertSessionHasNoErrors()->assertSessionHas('open_tabs');

        $piet = User::where('email', 'piet@example.com')->firstOrFail();
        $this->assertSame('Post, Piet', $piet->name, 'Standaard naamweergave: achternaam, voornaam');

        // Nooit vanzelf uitnodigen: het tabblad met de uitnodiging opent, pas bij Verzenden gaat de mail
        Mail::assertNothingSent();
        $this->assertSame(["/behandelaars/{$piet->id}/uitnodiging"], session('open_tabs'));
        $this->get("/behandelaars/{$piet->id}/uitnodiging")->assertOk();
        $this->postJson("/behandelaars/{$piet->id}/uitnodiging", ['to' => 'piet@example.com', 'subject' => 'Welkom',
            'body' => '<p>Hoi Piet</p><p>[Link_wachtwoord]</p>'])->assertOk();

        // Tweede behandelaar voor dezelfde persoon kan niet
        $this->post('/behandelaars', ['person_id' => $person->id, 'email' => 'piet2@example.com'])->assertSessionHasErrors('person_id');

        // Naam van de behandelaar volgt de persoon
        $person->update(['last_name' => 'Postma']);
        $this->assertSame('Postma, Piet', $piet->fresh()->name);

        // Naamweergave omzetten naar "Voornaam Achternaam" → bestaande namen worden overal omgezet
        $this->put('/instellingen/algemeen', ['company_name' => 'Test', 'name_format' => 'first_last'])->assertSessionHasNoErrors();
        $this->assertSame('Piet Postma', $piet->fresh()->name);
        $this->assertSame('Piet Postma', $person->fresh()->display_name);
        $this->assertTrue($piet->operatorGroups->contains($group));
    }

    public function test_operator_rights_come_from_groups_and_admins_cannot_lock_themselves_out()
    {
        $admin = $this->admin();
        $this->assertTrue($admin->permits('admin.permission_groups', 'delete'));

        // Beheerrol (SaaS Admin) heeft altijd alle rechten, ook als de groep zelf leeg zou zijn (niet instelbaar)
        PermissionGroup::where('name', PermissionGroup::SAAS_ADMIN)->update(['permissions' => []]);
        $bareAdmin = $this->makeSaasAdmin(User::factory()->create());
        $this->assertTrue($bareAdmin->permits('admin.operators', 'write'));
        $this->assertTrue($bareAdmin->permits('tickets.first_line', 'delete'));
        $this->assertTrue($bareAdmin->permits('admin.mail_spam', 'write'));

        $op = $this->operatorWith(['relations.persons' => ['read', 'write']]);
        $this->assertTrue($op->permits('relations.persons', 'write'));
        $this->assertFalse($op->permits('relations.persons', 'create'));

        // Laatste beheerder en jezelf kunnen niet gearchiveerd worden
        $this->actingAs($admin)->post("/behandelaars/{$admin->id}/archiveren")->assertSessionHas('notice');
        $this->assertFalse($admin->fresh()->isArchived());

        // Geen vinkje meer: de beheerrol gaat alleen via de rechtengroep SaaS Admin
        $this->assertArrayNotHasKey('is_admin', collect($this->get("/behandelaars/{$admin->id}")->viewData('page')['props']['sections'] ?? [])
            ->flatMap(fn ($s) => $s['fields'] ?? [])->keyBy('name')->all());
    }

    public function test_archived_operator_cannot_log_in()
    {
        $user = User::factory()->create(['email' => 'weg@example.com']);
        $user->archive();

        $this->post('/login', ['email' => 'weg@example.com', 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_lookup_returns_only_active_cards_with_label_and_subtitle()
    {
        $this->actingAs($this->admin());
        $org = Organisation::create(['name' => 'Acme', 'city' => 'Hoorn', 'number' => 'D-1']);
        Organisation::create(['name' => 'Acme Oud'])->archive();

        $this->getJson('/zoek/organisaties?q=acme')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.label', 'Acme')
            ->assertJsonPath('0.sub', 'D-1 · Hoorn');
    }

    public function test_rights_matrix_ignores_unknown_items_and_actions()
    {
        $group = PermissionGroup::create(['name' => 'X', 'permissions' => [
            'relations.persons' => ['read', 'hacken'],
            'bestaat.niet' => ['read'],
            'tickets.escalate' => ['read', 'write'],
        ]]);

        $this->assertEqualsCanonicalizing(['relations.persons' => ['read'], 'tickets.escalate' => ['write']], $group->fresh()->permissions);
    }

    public function test_existing_person_can_be_linked_and_unlinked_from_organisation_tab()
    {
        $this->actingAs($this->admin());
        $org = Organisation::create(['name' => 'Acme']);
        $person = Person::create(['last_name' => 'Los']);

        $this->post("/organisaties/{$org->id}/koppelen/personen", ['target_id' => $person->id])->assertRedirect();
        $this->assertSame($org->id, $person->fresh()->organisation_id);

        $this->post("/organisaties/{$org->id}/koppelen/personen", ['target_id' => $person->id, 'unlink' => true]);
        $this->assertNull($person->fresh()->organisation_id);
    }

    public function test_person_number_is_required_unique_and_found_first()
    {
        $this->actingAs($this->admin());
        $base = ['type' => 'customer', 'language' => 'nl', 'ssp_visibility_requests' => 'own', 'ssp_visibility_assets' => 'own'];

        $this->post('/personen', $base + ['last_name' => 'Zonder'])->assertSessionHasErrors('number');
        $this->post('/personen', $base + ['last_name' => 'Een', 'number' => 'K-100'])->assertSessionHasNoErrors();
        $this->post('/personen', $base + ['last_name' => 'Twee', 'number' => ' k-100 '])->assertSessionHasErrors('number');

        Person::create(['last_name' => 'K-100 Fan', 'number' => 'X-9']);
        $this->getJson('/zoek/personen?q=k-100')->assertJsonPath('0.label', 'Een');
    }

    public function test_delete_only_when_not_used_anywhere()
    {
        $this->actingAs($this->admin());
        $loose = Person::create(['last_name' => 'Los']);
        $used = Person::create(['last_name' => 'Gebruikt']);
        Ticket::forceCreate(['number' => 'T-1', 'line' => 1, 'subject' => 'x', 'caller_id' => $used->id]);

        $this->delete("/personen/{$used->id}")->assertSessionHas('notice', fn ($n) => str_contains($n['message'], 'meldingen (1)'));
        $this->assertModelExists($used);
        $this->delete("/personen/{$loose->id}")->assertRedirect();
        $this->assertModelMissing($loose);

        // Behandelaar in een groep (lidmaatschap gaat mee) maar verder nergens gebruikt
        $op = User::factory()->create();
        OperatorGroup::create(['name' => 'Tijdelijk', 'tasks' => ['first_line']])->operators()->attach($op);
        $this->delete("/behandelaars/{$op->id}")->assertRedirect();
        $this->assertModelMissing($op);

        // Zonder recht "Verwijderen" niet
        $this->actingAs(User::factory()->create());
        $this->delete('/personen/'.Person::create(['last_name' => 'X'])->id)->assertForbidden();
    }
}
