<?php

namespace Tests\Feature\Settings;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\OperatorGroup;
use App\Models\User;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class PreferencesTest extends TestCase
{
    use InteractsWithTenant;

    public function test_operator_can_customize_rail_and_shortcuts()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/settings/preferences', [
            'rail' => ['planning', 'tickets_first'],
            'rail_expanded' => true,
            'shortcuts' => [['title' => 'Monitoring', 'url' => 'https://status.example.com', 'internal' => false]],
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame(['planning', 'tickets_first'], $user->preference('rail'));
        $this->assertTrue($user->preference('rail_expanded'));
        $this->assertSame('Monitoring', $user->preference('shortcuts.0.title'));
    }

    public function test_unknown_and_fixed_rail_items_are_rejected()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/settings/preferences', ['rail' => ['bestaat-niet']])->assertSessionHasErrors('rail.0');
        // Zoeken staat vast in de zijbalk en kan niet als aanpasbaar item opgeslagen worden
        $this->actingAs($user)->patch('/settings/preferences', ['rail' => ['search']])->assertSessionHasErrors('rail.0');
    }

    public function test_default_rail_can_be_changed_and_every_rail_button_is_allowed()
    {
        $user = User::factory()->create();
        // Standaard-zijbalk zonder Planbord (gaf "rail.4 ongeldig": Nieuwe major melding stond niet in de lijst)
        $rail = array_values(array_diff(User::DEFAULT_RAIL, ['planning']));
        $this->actingAs($user)->patch('/settings/preferences', ['rail' => $rail])->assertSessionHasNoErrors();
        $this->assertSame($rail, $user->fresh()->preference('rail'));

        // Elke knop die de zijbalk kent (rail.tsx) moet ook opgeslagen mogen worden
        $source = (string) file_get_contents(resource_path('js/components/operator/rail.tsx'));
        preg_match_all('/^    ([a-z_]+): \{$/m', $source, $m);
        $this->assertNotEmpty($m[1]);
        $missing = array_values(array_diff($m[1], User::railItems()));
        $this->assertSame([], $missing, 'Zijbalkknoppen die niet opgeslagen kunnen worden: '.implode(', ', $missing));
        $this->assertSame([], array_values(array_diff(User::DEFAULT_RAIL, User::railItems())));
    }

    public function test_dangerous_shortcut_urls_are_rejected()
    {
        $user = User::factory()->create();

        foreach (['javascript:alert(1)', '//evil.example.com', 'data:text/html,x'] as $url) {
            $this->actingAs($user)
                ->patch('/settings/preferences', ['shortcuts' => [['title' => 'X', 'url' => $url, 'internal' => true]]])
                ->assertSessionHasErrors('shortcuts.0.url');
        }
    }

    public function test_overview_layout_per_operator_group_falls_back_and_templates_can_be_shared()
    {
        app(SeedTicketDefaults::class)();
        $group = OperatorGroup::create(['name' => '1e lijns meldingen', 'tasks' => ['first_line']]);
        $user = $this->fullRightsUser();
        $this->actingAs($user);
        $cols = fn (array $keys) => array_map(fn ($k) => ['key' => $k, 'visible' => true, 'width' => null], $keys);
        $prefs = fn (string $url) => $this->get($url)->viewData('page')['props']['meta'];

        // Algemeen overzicht ingericht → behandelaarsgroep zonder eigen inrichting neemt die over
        $this->patch('/settings/preferences', ['view' => 'meldingen-alle', 'columns' => $cols(['number', 'subject'])])->assertSessionHasNoErrors();
        $meta = $prefs('/meldingen?bak='.$group->id);
        $this->assertSame('meldingen-alle-bak-'.$group->id, $meta['viewKey']);
        $this->assertSame(['number', 'subject'], array_column($meta['columnPrefs'], 'key'));

        // Eigen inrichting voor de groep raakt het algemene overzicht niet
        $this->patch('/settings/preferences', ['view' => $meta['viewKey'], 'columns' => $cols(['subject'])])->assertSessionHasNoErrors();
        $this->assertSame(['subject'], array_column($prefs('/meldingen?bak='.$group->id)['columnPrefs'], 'key'));
        $this->assertSame(['number', 'subject'], array_column($prefs('/meldingen')['columnPrefs'], 'key'));
        $this->assertSame('meldingen-1', $prefs('/meldingen/eerstelijns')['viewKey']);

        // Weergave opslaan (zelfde naam = bijwerken) en verwijderen
        $this->post('/settings/weergaven', ['resource' => 'meldingen', 'name' => 'Compact', 'columns' => $cols(['number'])])->assertSessionHasNoErrors();
        $this->post('/settings/weergaven', ['resource' => 'meldingen', 'name' => 'compact', 'columns' => $cols(['number', 'status'])])->assertSessionHasNoErrors();
        $t = $prefs('/meldingen')['viewTemplates'];
        $this->assertCount(1, $t);
        $this->assertSame(['number', 'status'], array_column($t[0]['columns'], 'key'));
        $this->delete('/settings/weergaven', ['resource' => 'meldingen', 'id' => $t[0]['id']])->assertSessionHasNoErrors();
        $this->assertSame([], $prefs('/meldingen')['viewTemplates']);

        // Zonder instellingenrecht geen gedeelde weergaven
        $this->actingAs(User::factory()->create())->post('/settings/weergaven', ['resource' => 'meldingen', 'name' => 'X', 'columns' => $cols(['number'])])->assertForbidden();
    }
}
