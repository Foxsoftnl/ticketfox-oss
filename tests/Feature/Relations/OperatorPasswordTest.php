<?php

namespace Tests\Feature\Relations;

use App\Mail\OperatorInvitation;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class OperatorPasswordTest extends TestCase
{
    use InteractsWithTenant;

    private const STRONG = 'Zeer-Sterk-Wachtwoord-2026!x';

    public function test_admin_can_set_password_and_send_reset_link()
    {
        Mail::fake();
        $this->actingAs($this->fullRightsUser());
        $op = User::factory()->create();

        $this->post("/behandelaars/{$op->id}/wachtwoord", ['mode' => 'set', 'password' => 'kort'])->assertSessionHasErrors('password');
        $this->post("/behandelaars/{$op->id}/wachtwoord", ['mode' => 'set', 'password' => self::STRONG])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::STRONG, $op->fresh()->password));

        $this->post("/behandelaars/{$op->id}/wachtwoord", ['mode' => 'link'])->assertSessionHasNoErrors();
        Mail::assertSent(OperatorInvitation::class, fn ($m) => $m->reset && $m->hasTo($op->email));
    }

    public function test_link_mails_open_as_tab_first_and_only_send_on_verzenden()
    {
        Mail::fake();
        $this->actingAs($this->fullRightsUser());
        $op = User::factory()->create();
        $person = Person::create(['last_name' => 'Jansen', 'first_name' => 'Els', 'email' => 'els@example.com']);

        $this->get("/behandelaars/{$op->id}/uitnodiging?reset=1")->assertOk()
            ->assertInertia(fn ($p) => $p->component('mail/link-mail')->where('title', 'Resetlink versturen')->where('draft.to', $op->email));
        $this->get("/personen/{$person->id}/inloglink")->assertOk()
            ->assertInertia(fn ($p) => $p->where('title', 'Inloglink versturen')->where('draft.to', 'els@example.com'));
        $this->assertDatabaseCount('portal_login_tokens', 0);

        $this->postJson("/personen/{$person->id}/inloglink", ['to' => 'els@example.com', 'subject' => 'Inloggen', 'body' => '<p>Hoi Els, extra uitleg</p><p>[Link]</p>'])->assertOk();
        $this->postJson("/behandelaars/{$op->id}/uitnodiging?reset=1", ['to' => $op->email, 'subject' => 'Reset', 'body' => '<p>[Link]</p>'])->assertOk();
        $this->assertDatabaseCount('portal_login_tokens', 1);
    }

    public function test_requires_the_right_and_cannot_touch_admins_without_being_admin()
    {
        $op = User::factory()->create();
        $this->actingAs(User::factory()->create());
        $this->post("/behandelaars/{$op->id}/wachtwoord", ['mode' => 'link'])->assertForbidden();

        // Recht rechtstreeks via een rechtengroep op de behandelaar (zonder behandelaarsgroep)
        $actor = User::factory()->create();
        $actor->permissionGroups()->attach(PermissionGroup::create(['name' => 'Wachtwoorden', 'permissions' => ['admin.operator_passwords' => ['write']]]));
        $this->actingAs($actor);
        $this->post("/behandelaars/{$op->id}/wachtwoord", ['mode' => 'set', 'password' => self::STRONG])->assertSessionHasNoErrors();

        $admin = $this->makeSaasAdmin(User::factory()->create());
        $this->post("/behandelaars/{$admin->id}/wachtwoord", ['mode' => 'set', 'password' => self::STRONG])->assertForbidden();
    }

    public function test_permission_group_can_be_linked_directly_on_the_operator_card()
    {
        $this->actingAs($this->fullRightsUser());
        $op = User::factory()->create(['person_id' => Person::create(['last_name' => 'Jansen'])->id]);
        $rg = PermissionGroup::create(['name' => 'Lezen personen', 'permissions' => ['relations.persons' => ['read']]]);

        $this->post("/behandelaars/{$op->id}/koppelen/rechtengroepen", ['target_id' => $rg->id])->assertRedirect();
        $this->assertTrue($op->fresh()->permits('relations.persons', 'read'));
        $tabs = collect($this->get("/behandelaars/{$op->id}")->viewData('page')['props']['tabs'])->keyBy('key');
        $this->assertSame(1, $tabs['rechtengroepen']['count']);
    }

    public function test_admin_can_reset_two_factor_of_an_operator()
    {
        $op = User::factory()->create(['name' => 'Piet']);
        $op->forceFill(['two_factor_secret' => encrypt('geheim'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();

        // Zonder recht: niet toegestaan
        $this->actingAs(User::factory()->create())->post("/behandelaars/{$op->id}/tweestapsverificatie-resetten")->assertForbidden();

        $this->actingAs($this->fullRightsUser())->post("/behandelaars/{$op->id}/tweestapsverificatie-resetten")->assertSessionHas('success');
        $op->refresh();
        $this->assertNull($op->two_factor_secret);
        $this->assertNull($op->two_factor_confirmed_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'two_factor_reset']);
    }
}
