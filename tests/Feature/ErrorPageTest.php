<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use InteractsWithTenant;

    public function test_not_found_renders_inside_workspace_with_shared_props()
    {
        config(['app.debug' => false]);
        $this->actingAs($this->fullRightsUser());

        $this->get('/meldingen/999')->assertNotFound()->assertInertia(fn (Assert $p) => $p
            ->component('error')
            ->where('status', 404)
            // Geen technische tekst ("No query results for model …")
            ->where('message', null)
            ->has('auth.user')
            ->has('tenant'));
    }

    public function test_unknown_path_renders_inside_the_tab_instead_of_full_screen()
    {
        config(['app.debug' => false]);
        $this->actingAs($this->fullRightsUser());

        // Bestaat het adres helemaal niet (oud tabblad), dan ook de foutpagina van de werkplek
        $this->get('/bestaat-niet/12', ['X-Inertia' => 'true'])->assertNotFound()->assertHeader('X-Inertia', 'true');
        $this->get('/bestaat-niet/12')->assertNotFound()->assertInertia(fn (Assert $p) => $p
            ->component('error')
            ->where('status', 404)
            ->where('path', '/bestaat-niet/12')
            ->has('auth.user'));
    }

    public function test_server_error_shows_code_and_what_went_wrong_for_operators()
    {
        config(['app.debug' => false]);
        Route::middleware(['web', InitializeTenancyBySubdomain::class])
            ->get('/test-kapot', fn () => throw new \RuntimeException('Mailbox 3: geen verbinding met smtp.example.com'));
        $this->actingAs($this->fullRightsUser());

        $res = $this->get('/test-kapot')->assertStatus(500);
        $res->assertInertia(fn (Assert $p) => $p
            ->component('error')
            ->where('status', 500)
            ->where('detail', 'RuntimeException: Mailbox 3: geen verbinding met smtp.example.com')
            ->where('code', fn ($c) => (bool) preg_match('/^TF-[A-Z]+-[0-9A-F]{6}$/', (string) $c))
            ->has('at'));
    }
}
