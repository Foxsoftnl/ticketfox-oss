<?php

namespace Tests\Feature\Changes;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\Change;
use App\Models\ChangeActivity;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\Setting;
use App\Models\User;
use App\Support\ChangeFields;
use App\Support\SettingsSchema;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Instellingen → Wijzigingsbeheer (Algemeen en Velden) en hoe de kaarten en de server ze toepassen. */
class ChangeSettingsTest extends TestCase
{
    use InteractsWithTenant;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        LookupValue::firstOrCreate(['list' => 'change_statuses', 'name' => 'Nieuw']);
        $this->actingAs($this->fullRightsUser());
    }

    private function general(array $values): void
    {
        $this->put('/instellingen/wijzigingen-algemeen', array_replace(SettingsSchema::values('wijzigingen-algemeen'), $values))->assertSessionHasNoErrors();
    }

    /** @param array<string, array<string, array{visible?: bool, required?: string}>> $fields */
    private function fields(array $fields): void
    {
        $all = collect(ChangeFields::SCOPES)->map(fn ($l, $s) => ChangeFields::config($s, false)['fields'])->all();
        $this->put('/instellingen/wijzigingen-velden', ['fields' => array_replace_recursive($all, $fields)])->assertSessionHasNoErrors();
    }

    public function test_pages_are_in_the_navigation_and_render()
    {
        $nav = $this->get('/instellingen/wijzigingen-algemeen')->assertOk()->viewData('page')['props']['navigation'];
        $this->assertStringContainsString('wijzigingen-velden', json_encode($nav));
        $props = $this->get('/instellingen/wijzigingen-velden')->assertOk()->viewData('page')['props'];
        $this->assertSame(['simple', 'extended', 'activity'], array_column($props['data']['scopes'], 'key'));
        $this->assertArrayHasKey('time_spent_minutes', $props['data']['values']['fields']['activity']);
    }

    public function test_settings_need_changes_settings_right()
    {
        $u = User::factory()->create();
        $u->permissionGroups()->attach(PermissionGroup::create(['name' => 'Wijzigingen', 'permissions' => ['changes.changes' => ['read', 'write']]]));
        $this->actingAs($u);
        $this->get('/instellingen/wijzigingen-velden')->assertForbidden();
        $this->put('/instellingen/wijzigingen-algemeen', [])->assertForbidden();
    }

    public function test_time_registration_off_hides_and_does_not_store_time()
    {
        $this->general(['time_registration' => false, 'activity_time_registration' => false]);
        $props = $this->get('/wijzigingen/nieuw')->viewData('page')['props'];
        $this->assertFalse($props['fields']['simple']['time_spent_minutes']['visible']);
        $this->assertTrue($props['fields']['simple']['costs']['visible']);

        $this->post('/wijzigingen', ['kind' => 'simple', 'subject' => 'Printer verplaatsen', 'time_spent_minutes' => 45, 'costs' => 12.5])->assertSessionHasNoErrors();
        $c = Change::sole();
        $this->assertSame(0, (int) $c->time_spent_minutes);
        $this->assertSame('12.50', $c->costs);

        $this->post("/wijzigingen/{$c->id}/activiteiten", ['subject' => 'Kabel trekken', 'kind' => 'normal', 'phase' => 'progress', 'time_spent_minutes' => 30])->assertSessionHasNoErrors();
        $a = ChangeActivity::sole();
        $this->assertSame(0, (int) $a->time_spent_minutes);
        $this->assertFalse($this->get("/activiteiten/{$a->id}")->viewData('page')['props']['fields']['time_spent_minutes']['visible']);
    }

    public function test_hidden_field_is_never_required_and_not_stored()
    {
        $this->fields(['simple' => ['external_number' => ['visible' => false, 'required' => 'always']]]);
        $this->assertSame(['visible' => false, 'required' => 'never'], Setting::get('changes.fields')['simple']['external_number']);
        $this->post('/wijzigingen', ['kind' => 'simple', 'subject' => 'Test', 'external_number' => 'EXT-1'])->assertSessionHasNoErrors();
        $this->assertNull(Change::sole()->external_number);
    }

    public function test_required_fields_are_enforced_per_kind()
    {
        $this->fields(['simple' => ['category_id' => ['required' => 'always']]]);
        $this->post('/wijzigingen', ['kind' => 'simple', 'subject' => 'Zonder categorie'])->assertSessionHasErrors('category_id');
        // Alleen voor eenvoudige wijzigingen ingesteld
        $this->post('/wijzigingen', ['kind' => 'extended', 'subject' => 'Uitgebreid zonder categorie'])->assertSessionHasNoErrors();
        $this->post('/wijzigingen', ['kind' => 'simple', 'subject' => 'Met categorie', 'category_id' => Category::value('id')])->assertSessionHasNoErrors();
        $this->assertSame(2, Change::count());
    }

    public function test_required_on_close_for_simple_and_extended()
    {
        $this->fields(['simple' => ['time_spent_minutes' => ['required' => 'closed']], 'extended' => ['planned_end_at' => ['required' => 'closed']]]);
        $this->post('/wijzigingen', ['kind' => 'simple', 'subject' => 'Eenvoudig'])->assertSessionHasNoErrors();
        $c = Change::sole();
        $this->put("/wijzigingen/{$c->id}", ['subject' => 'Eenvoudig', 'implemented' => true, 'closed' => true])->assertSessionHasErrors('time_spent_minutes');
        $this->assertTrue($c->fresh()->isOpen());
        $this->put("/wijzigingen/{$c->id}", ['subject' => 'Eenvoudig', 'implemented' => true, 'closed' => true, 'time_spent_minutes' => 20])->assertSessionHasNoErrors();
        $this->assertSame('closed', $c->fresh()->phase);

        $e = Change::create(['subject' => 'Uitgebreid', 'kind' => 'extended', 'evaluation' => false, 'phase' => 'progress']);
        $this->post("/wijzigingen/{$e->id}/fase", ['decision' => 'approve'])->assertSessionHasErrors('phase');
        $e->update(['planned_end_at' => now()]);
        $this->post("/wijzigingen/{$e->id}/fase", ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('closed', $e->fresh()->phase);
    }

    public function test_activity_required_on_completion()
    {
        $this->fields(['activity' => ['operator_group_id' => ['required' => 'closed']]]);
        $c = Change::create(['subject' => 'Wijziging', 'kind' => 'simple', 'phase' => 'progress']);
        $a = ChangeActivity::create(['change_id' => $c->id, 'subject' => 'Uitvoeren', 'kind' => 'normal', 'phase' => 'progress']);
        $base = ['subject' => 'Uitvoeren', 'kind' => 'normal', 'phase' => 'progress'];
        $this->put("/activiteiten/{$a->id}", $base)->assertSessionHasNoErrors();
        $this->put("/activiteiten/{$a->id}", $base + ['completed' => true])->assertSessionHasErrors('operator_group_id');
        $g = OperatorGroup::create(['name' => 'Werkplekbeheer', 'tasks' => []]);
        $this->put("/activiteiten/{$a->id}", $base + ['completed' => true, 'operator_group_id' => $g->id])->assertSessionHasNoErrors();
        $this->assertNotNull($a->fresh()->completed_at);
    }

    public function test_new_change_defaults_and_approval_rules()
    {
        $g = OperatorGroup::create(['name' => 'Changeboard', 'tasks' => []]);
        $this->general(['evaluation_default' => false, 'coordinator' => '', 'operator_group_id' => (string) $g->id, 'approve_coordinator' => false, 'reject_reason' => false]);
        $values = $this->get('/wijzigingen/nieuw?soort=uitgebreid')->viewData('page')['props']['values'];
        $this->assertFalse($values['evaluation']);
        $this->assertNull($values['coordinator_id']);
        $this->assertSame($g->id, $values['operator_group_id']);

        $u = User::factory()->create();
        $u->permissionGroups()->attach(PermissionGroup::create(['name' => 'Wijzigingen', 'permissions' => ['changes.changes' => ['read', 'write']]]));
        $c = Change::create(['subject' => 'Firewall', 'kind' => 'extended', 'coordinator_id' => $u->id]);
        $this->actingAs($u);
        // Coördinator mag niet meer goedkeuren
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'approve'])->assertForbidden();
        $c->update(['approver_id' => $u->id]);
        // Afwijzen zonder reden mag nu
        $this->post("/wijzigingen/{$c->id}/fase", ['decision' => 'reject'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $c->fresh()->phase);
    }
}
