<?php

namespace Tests\Feature;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\Person;
use App\Models\Setting;
use App\Models\User;
use App\Support\TicketNumber;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class SettingsAndSearchTest extends TestCase
{
    use InteractsWithTenant;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
    }

    public function test_admin_sees_settings_tree_and_pages()
    {
        $this->actingAs($this->fullRightsUser());

        $this->get('/instellingen')->assertRedirect('/instellingen/algemeen');
        foreach (['algemeen', 'huisstijl', 'meldingen-algemeen', 'meldingen-nummering', 'prioriteitenmatrix', 'categorieen', 'opzoeklijst-priorities'] as $key) {
            $this->get("/instellingen/{$key}")->assertOk()->assertInertia(fn (Assert $p) => $p->component('instellingen/index')->where('page.key', $key));
        }
    }

    public function test_avatar_setting_reaches_the_frontend()
    {
        $this->actingAs($this->fullRightsUser());
        $this->put('/instellingen/aanmelderblok', [
            'show_organisation' => true, 'show_number' => true, 'show_phone' => true, 'show_email' => true,
            'editable_contact' => true, 'show_avatar' => false, 'focus_field' => 'number',
        ])->assertSessionHasNoErrors();

        $this->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page->where('ui.avatars', 'off'));
    }

    public function test_operator_without_settings_rights_is_blocked()
    {
        $this->actingAs(User::factory()->create());
        $this->get('/instellingen')->assertForbidden();
        $this->get('/instellingen/prioriteitenmatrix')->assertForbidden();
        $this->put('/instellingen/huisstijl', ['primary_color' => '#000000'])->assertForbidden();
    }

    public function test_lookup_list_can_be_extended_reordered_and_archived()
    {
        $this->actingAs($this->fullRightsUser());
        $rows = LookupValue::query()->list('entry_types')->get()->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'meta' => [], 'archived' => false])->all();
        $rows[0]['archived'] = true;
        $rows[] = ['id' => null, 'name' => 'WhatsApp', 'meta' => [], 'archived' => false];
        $rows = array_reverse($rows);

        $this->put('/instellingen/opzoeklijst-entry-types', ['rows' => $rows])->assertSessionHasNoErrors();

        $this->assertSame('WhatsApp', LookupValue::query()->list('entry_types')->first()->name);
        $this->assertTrue(LookupValue::where('name', 'Telefonisch')->first()->isArchived());
    }

    public function test_duplicate_lookup_names_are_rejected()
    {
        $this->actingAs($this->fullRightsUser());
        $this->put('/instellingen/opzoeklijst-impacts', ['rows' => [
            ['id' => null, 'name' => 'Team', 'meta' => [], 'archived' => false],
            ['id' => null, 'name' => 'team', 'meta' => [], 'archived' => false],
        ]])->assertSessionHasErrors();
    }

    public function test_priority_matrix_only_accepts_existing_priorities()
    {
        $this->actingAs($this->fullRightsUser());
        $u = LookupValue::where('name', 'Kritiek')->value('id');
        $i = LookupValue::where('name', 'Team')->value('id');
        $p1 = LookupValue::where('name', 'P1')->value('id');

        $this->put('/instellingen/prioriteitenmatrix', ['matrix' => [$u => [$i => $p1], 999 => [$i => 123456]]])->assertSessionHasNoErrors();

        $matrix = Setting::get('tickets.priority_matrix');
        $this->assertSame($p1, $matrix[$u][$i]);
        $this->assertArrayNotHasKey(999, $matrix);
    }

    public function test_categories_with_default_groups_are_saved()
    {
        $this->actingAs($this->fullRightsUser());
        $this->put('/instellingen/categorieen', ['categories' => [
            ['id' => null, 'name' => 'Telefonie', 'archived' => false, 'children' => [['id' => null, 'name' => 'Mobiel', 'archived' => false]]],
        ]])->assertSessionHasNoErrors();

        $this->assertSame('Mobiel', Category::where('name', 'Telefonie')->first()->children->first()->name);
    }

    public function test_branding_updates_tenant_colour()
    {
        $this->actingAs($this->fullRightsUser());
        $this->put('/instellingen/huisstijl', ['primary_color' => '#16A34A', 'login_welcome' => 'Welkom bij de servicedesk'])->assertSessionHasNoErrors();
        $this->assertSame('#16a34a', $this->tenant->fresh()->primary_color);

        $this->put('/instellingen/huisstijl', ['primary_color' => 'red;}'])->assertSessionHasErrors('primary_color');
    }

    public function test_ticket_numbers_follow_format()
    {
        $date = Carbon::create(2026, 11, 23);
        $this->assertSame('26 11 23 007', TicketNumber::format('{YY} {MM} {DD} {###}', 7, $date));
        $this->assertSame('M2026-00042', TicketNumber::format('M{YYYY}-{#####}', 42, $date));
    }

    public function test_global_search_respects_permissions()
    {
        Person::create(['last_name' => 'Jansen', 'first_name' => 'Sanne']);

        $this->actingAs($this->fullRightsUser());
        $this->getJson('/zoeken?q=jans')->assertJsonPath('0.resource', 'personen')->assertJsonPath('0.items.0.label', 'Jansen, Sanne');

        $this->actingAs(User::factory()->create());
        $this->getJson('/zoeken?q=jans')->assertExactJson([]);
    }

    public function test_person_numbers_can_be_generated_automatically()
    {
        $this->actingAs($this->fullRightsUser());
        $this->put('/instellingen/personen', ['enabled' => true, 'format' => '{#######}', 'next' => 41, 'avatars' => 'auto'])->assertSessionHasNoErrors();
        Person::create(['last_name' => 'Bezet', 'number' => '0000041']);

        $base = ['type' => 'customer', 'language' => 'nl', 'ssp_visibility_requests' => 'own', 'ssp_visibility_assets' => 'own'];
        $this->post('/personen', $base + ['last_name' => 'Auto'])->assertSessionHasNoErrors();
        $this->post('/personen', $base + ['last_name' => 'Handmatig', 'number' => 'EXT-1'])->assertSessionHasNoErrors();
        $this->post('/personen', $base + ['last_name' => 'Auto2'])->assertSessionHasNoErrors();

        $this->assertSame('0000042', Person::where('last_name', 'Auto')->value('number'), 'bezet nummer wordt overgeslagen');
        $this->assertSame('EXT-1', Person::where('last_name', 'Handmatig')->value('number'));
        $this->assertSame('0000043', Person::where('last_name', 'Auto2')->value('number'));

        $this->put('/instellingen/personen', ['enabled' => true, 'format' => 'geen-volgnummer', 'next' => 1, 'avatars' => 'auto'])->assertSessionHasErrors('format');
    }
}
