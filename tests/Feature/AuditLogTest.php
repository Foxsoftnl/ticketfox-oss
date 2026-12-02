<?php

namespace Tests\Feature;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\Audit;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use InteractsWithTenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $this->admin = $this->fullRightsUser(['name' => 'Sam']);
    }

    private function ticket(): Ticket
    {
        return app(TicketService::class)->save(new Ticket, [
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'number' => '1'])->id, 'subject' => 'Printer',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::where('name', 'Team')->value('id'), 'urgency_id' => LookupValue::where('name', 'Laag')->value('id'),
            'operator_group_id' => OperatorGroup::firstOrCreate(['name' => 'Servicedesk'], ['tasks' => ['first_line']])->id,
        ], $this->admin);
    }

    public function test_changes_are_logged_with_actor_and_readable_old_and_new_values()
    {
        $this->actingAs($this->admin);
        $ticket = $this->ticket();
        $koen = $this->fullRightsUser(['name' => 'Koen']);

        app(TicketService::class)->save($ticket->fresh(), ['line' => 1, 'operator_id' => $koen->id], $this->admin);

        $created = AuditLog::where('event', 'created')->where('subject_type', 'Ticket')->sole();
        $this->assertSame('Sam', $created->actor_name);
        $this->assertSame('operator', $created->actor_type);

        $updated = AuditLog::where('event', 'updated')->where('subject_type', 'Ticket')->latest('id')->first();
        // Veldnaam vastgelegd als Engelse brontekst, getoond in de taal van de lezer
        $change = collect($updated->changes)->firstWhere('f', 'Operator');
        $this->assertSame('Behandelaar', Audit::fieldLabel($change['f']));
        $this->assertNull($change['o']);
        $this->assertSame('Koen', $change['n'], 'Verwijzing wordt als naam vastgelegd, niet als id');
    }

    public function test_secrets_are_never_logged_and_noise_is_skipped()
    {
        $this->actingAs($this->admin);
        $user = $this->fullRightsUser(['name' => 'Piet']);
        $user->forceFill(['password' => 'heel-geheim-wachtwoord-123'])->save();
        $user->forceFill(['preferences' => ['rail' => ['bookmarks']]])->save();

        $logs = AuditLog::where('subject_type', 'User')->where('subject_id', (string) $user->id)->where('event', 'updated')->get();
        $this->assertCount(1, $logs, 'Alleen het wachtwoord, niet de voorkeuren');
        $this->assertEquals(['f' => 'Password', 'o' => null, 'n' => '(changed)'], $logs[0]->changes[0]);
        $this->assertSame(['Wachtwoord', '(gewijzigd)'], [Audit::fieldLabel('Password'), Audit::valueLabel('(changed)')]);
        $this->assertStringNotContainsString('heel-geheim', AuditLog::query()->get()->toJson());
    }

    public function test_settings_with_string_key_are_saved_and_logged()
    {
        // Regressie: Setting heeft een tekst als sleutel; een mislukte logregel mag de opslag niet afbreken
        $this->actingAs($this->admin)->put('/instellingen/takennotificaties', ['enabled' => false, 'browser' => true,
            'default_assigned' => true, 'default_updated' => true, 'default_group' => false, 'default_mention' => true])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertFalse(Setting::get('notifications.settings')['enabled']);
        $log = AuditLog::where('subject_type', 'Setting')->latest('id')->first();
        $this->assertSame('notifications.settings', $log->subject_id);
        $this->assertSame('No', collect($log->changes)->firstWhere('f', 'Value: enabled')['n'] ?? null, 'Uitzetten (false) wordt ook gelogd');
        $this->assertSame(['Waarde: enabled', 'Nee'], [Audit::fieldLabel('Value: enabled'), Audit::valueLabel('No')]);
    }

    public function test_archiving_and_group_membership_are_logged()
    {
        $this->actingAs($this->admin);
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $piet = $this->fullRightsUser(['name' => 'Piet']);

        $this->post("/behandelaarsgroepen/{$group->id}/koppelen/behandelaars", ['target_id' => $piet->id])->assertRedirect();
        $linked = AuditLog::where('event', 'linked')->sole();
        $this->assertSame('OperatorGroup', $linked->subject_type);
        $this->assertSame('Piet', $linked->changes[0]['n']);

        $rights = PermissionGroup::create(['name' => 'Lezers', 'permissions' => []]);
        Audit::relation($group, 'permissionGroups', 'Rechtengroepen', fn () => $group->permissionGroups()->sync([$rights->id]));
        $rel = AuditLog::where('subject_type', 'OperatorGroup')->where('event', 'updated')->latest('id')->first();
        $this->assertSame(['Rechtengroepen', null, 'Lezers'], [$rel->changes[0]['f'], $rel->changes[0]['o'], $rel->changes[0]['n']]);

        $group->forceFill(['archived_at' => now()])->save();
        $this->assertSame(1, AuditLog::where('event', 'archived')->where('subject_type', 'OperatorGroup')->count());
    }

    public function test_child_records_point_to_their_ticket()
    {
        $this->actingAs($this->admin);
        $ticket = $this->ticket();
        app(TicketService::class)->save($ticket->fresh(), ['line' => 1, 'action' => '<p>Klant gebeld</p>'], $this->admin);

        $action = AuditLog::where('subject_type', 'TicketAction')->where('event', 'created')->latest('id')->first();
        $this->assertSame('Ticket', $action->parent_type);
        $this->assertSame((string) $ticket->id, $action->parent_id);

        // Filter "alles van deze kaart" toont de melding en wat eronder hangt
        $rows = $this->get("/auditlog?kaart=Ticket:{$ticket->id}")->assertOk()->viewData('page')['props']['rows'];
        $this->assertContains('TicketAction', collect($rows)->pluck('subject.key')->map(fn ($k) => explode(':', (string) $k)[0])->all());
    }

    public function test_logins_and_failed_attempts_are_logged()
    {
        $user = $this->fullRightsUser(['name' => 'Jos', 'email' => 'jos@example.com', 'password' => 'Geheim-wachtwoord-1']);

        $this->post('/login', ['email' => 'jos@example.com', 'password' => 'fout'])->assertSessionHasErrors();
        $failed = AuditLog::where('event', 'login_failed')->sole();
        $this->assertSame('jos@example.com', $failed->actor_name);
        $this->assertNotNull($failed->ip);

        $this->post('/login', ['email' => 'jos@example.com', 'password' => 'Geheim-wachtwoord-1']);
        $this->assertSame(1, AuditLog::where('event', 'login')->where('actor_id', $user->id)->count());
    }

    public function test_page_and_export_need_the_audit_right()
    {
        // Gewone behandelaar (geen SaaS Admin) zonder het auditrecht
        $reader = User::factory()->create(['name' => 'Lezer']);
        $reader->permissionGroups()->attach(PermissionGroup::create(['name' => 'Lezen', 'permissions' => ['tickets.first_line' => ['read']]]));

        $this->actingAs($reader->fresh())->get('/auditlog')->assertForbidden();
        $this->actingAs($reader->fresh())->get('/auditlog/exporteren')->assertForbidden();

        // SaaS Admin heeft het recht altijd
        $this->actingAs($this->admin)->get('/auditlog')->assertOk()
            ->assertInertia(fn ($p) => $p->component('auditlog/index')->has('rows'));
        $this->actingAs($this->admin)->get('/auditlog/exporteren')->assertOk();
        $this->assertSame(1, AuditLog::where('event', 'exported')->count());
    }

    public function test_log_cannot_be_changed_or_deleted()
    {
        $this->actingAs($this->admin);
        $this->ticket();
        $log = AuditLog::query()->firstOrFail();

        $this->expectException(\LogicException::class);
        $log->delete();
    }

    public function test_muted_seeding_is_not_logged()
    {
        $before = AuditLog::count();
        Audit::mute(fn () => OperatorGroup::create(['name' => 'Stil']));
        $this->assertSame($before, AuditLog::count());
    }
}
