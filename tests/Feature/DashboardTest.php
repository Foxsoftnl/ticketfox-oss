<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use InteractsWithTenant;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_dashboard_layout_with_every_widget_type_is_saved()
    {
        $user = User::factory()->create();
        $types = ['groups', 'tasks', 'tiles', 'news', 'major', 'changes', 'problems', 'links', 'web', 'item'];
        $widgets = array_map(fn ($t) => ['id' => $t, 'type' => $t, 'collapsed' => false], $types);

        $this->actingAs($user)->patch('/settings/preferences', ['dashboard' => ['columns' => [array_slice($widgets, 0, 5), array_slice($widgets, 5)]]])
            ->assertSessionHasNoErrors();

        $this->assertSame($types, collect($user->fresh()->preference('dashboard')['columns'])->flatten(1)->pluck('type')->all());
    }

    public function test_standard_texts_are_saved_cleaned_and_padded_to_nine()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/settings/preferences', ['standard_texts' => ['<p>Bestellcall <script>x</script></p>', '']])->assertSessionHasNoErrors();
        $texts = $user->fresh()->preference('standard_texts');
        $this->assertCount(9, $texts);
        $this->assertStringContainsString('Bestellcall', $texts[0]);
        $this->assertStringNotContainsString('<script', $texts[0]);
        $this->get('/dashboard')->assertInertia(fn ($p) => $p->where('preferences.standard_texts.0', $texts[0]));
    }
}
