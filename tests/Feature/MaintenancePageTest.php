<?php

namespace Tests\Feature;

use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class MaintenancePageTest extends TestCase
{
    use InteractsWithTenant;

    protected function tearDown(): void
    {
        Artisan::call('up');
        PlatformSettings::put('maintenance', []);
        parent::tearDown();
    }

    public function test_update_shows_own_maintenance_page_with_expected_end_time()
    {
        PlatformSettings::put('maintenance', ['title' => 'Update', 'starts_at' => now()->subMinutes(5)->toIso8601String(), 'ends_at' => now()->addMinutes(20)->toIso8601String()]);
        Artisan::call('down', ['--retry' => 60]);

        $this->get('/login')->assertStatus(503)->assertHeader('Retry-After', '30')
            ->assertSee('We zijn even bezig met onderhoud')
            ->assertSee('± '.now()->addMinutes(20)->timezone(config('app.timezone'))->format('H:i'));
        $this->getJson('/meldingen/aanvullen')->assertStatus(503)->assertJsonPath('until', now()->addMinutes(20)->timezone(config('app.timezone'))->format('H:i'));

        // Zonder (of na) aangekondigde eindtijd
        PlatformSettings::put('maintenance', []);
        $this->get('/login')->assertStatus(503)->assertSee('binnen enkele minuten');
    }

    public function test_locked_maintenance_shows_page_to_everyone_except_allowed_ips()
    {
        $lock = ['id' => 1, 'title' => 'Serveronderhoud', 'description' => 'Nieuwe schijven', 'kind' => 'maintenance', 'lock' => true, 'allowed_ips' => ['203.0.113.10'],
            'starts_at' => now()->subMinutes(5)->toIso8601String(), 'ends_at' => now()->addMinutes(40)->toIso8601String(), 'duration_minutes' => 45];

        // Nog niet begonnen: gewoon bereikbaar
        PlatformSettings::put('maintenance', ['starts_at' => now()->addMinutes(10)->toIso8601String()] + $lock);
        $this->get('/login')->assertOk();

        PlatformSettings::put('maintenance', $lock);
        $this->get('/login')->assertStatus(503)->assertSee('Serveronderhoud')->assertSee('Nieuwe schijven')->assertSee('inloggen kan even niet');
        $this->get('/portaal/inloggen')->assertStatus(503);
        // Ingelogde behandelaar die doorklikt: volledige pagina laden (onderhoudspagina); de banner-check laat de pagina herladen
        $this->actingAs($user = $this->fullRightsUser());
        $this->get('/dashboard', ['X-Inertia' => 'true'])->assertStatus(409)->assertHeader('X-Inertia-Location');
        $this->get('/dashboard')->assertStatus(503);
        $this->getJson('/onderhoud/status')->assertStatus(503)->assertHeader('X-TicketFox-Maintenance', 'locked');

        // Vanaf een toegestaan IP-adres: gewoon werken, en de IP-lijst gaat niet naar de browser
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);
        $this->get('/dashboard')->assertOk();
        $this->getJson('/onderhoud/status')->assertOk()->assertJsonPath('maintenance.lock', true)->assertJsonMissingPath('maintenance.allowed_ips');

        // Afgelopen: weer open voor iedereen
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7']);
        PlatformSettings::put('maintenance', ['ends_at' => now()->subMinute()->toIso8601String()] + $lock);
        $this->get('/dashboard')->assertOk();
    }
}
