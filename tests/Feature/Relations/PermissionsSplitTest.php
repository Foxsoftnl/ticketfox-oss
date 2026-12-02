<?php

namespace Tests\Feature\Relations;

use App\Models\MailAccount;
use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\User;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Fijnere rechten: instellingen opgesplitst, spampreventie apart, SaaS Admin altijd alles (vast). */
class PermissionsSplitTest extends TestCase
{
    use InteractsWithTenant;

    public function test_saas_admin_group_is_locked_to_all_permissions()
    {
        $this->actingAs($this->fullRightsUser());
        $saas = PermissionGroup::firstOrCreate(['name' => PermissionGroup::SAAS_ADMIN]);
        $this->get("/rechtengroepen/{$saas->id}")->assertOk()->assertInertia(fn ($p) => $p->where('values._locked', true)->where('values.permissions', fn ($perm) => isset(collect($perm)['admin.mail_spam'])));
        $this->put("/rechtengroepen/{$saas->id}", ['name' => PermissionGroup::SAAS_ADMIN, 'permissions' => ['tickets.first_line' => ['read']], 'operator_groups' => []]);
        $this->assertArrayHasKey('admin.mail_spam', $saas->fresh()->permissions);
        $this->delete("/rechtengroepen/{$saas->id}");
        $this->assertNotNull($saas->fresh());
    }

    public function test_spam_section_needs_its_own_permission_and_settings_pages_their_own_right()
    {
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $box = MailAccount::create(['name' => 'Servicedesk', 'host' => 'imap.example.com', 'username' => 's@example.com', 'password' => 'x', 'line' => 1, 'operator_group_id' => $group->id]);
        $op = User::factory()->create();
        $op->permissionGroups()->attach(PermissionGroup::create(['name' => 'Mail', 'permissions' => ['admin.mail_import' => ['read', 'write'], 'admin.branding' => ['read', 'write']]]));
        $this->actingAs($op);

        $titles = fn () => collect($this->get("/mailboxen/{$box->id}")->assertOk()->viewData('page')['props']['sections'])->pluck('title');
        $this->assertFalse($titles()->contains('Spampreventie'));

        $op->permissionGroups()->first()->update(['permissions' => ['admin.mail_import' => ['read', 'write'], 'admin.mail_spam' => ['read', 'write'], 'admin.branding' => ['read', 'write']]]);
        $this->actingAs($op->fresh());
        $this->assertTrue($titles()->contains('Spampreventie'));

        // Huisstijl mag, e-mailinstellingen niet
        $this->get('/instellingen/huisstijl')->assertOk();
        $this->get('/instellingen/e-mail')->assertForbidden();
    }
}
