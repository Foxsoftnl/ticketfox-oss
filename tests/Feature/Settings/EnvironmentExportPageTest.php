<?php

namespace Tests\Feature\Settings;

use App\Environments\EnvironmentExports;
use App\Jobs\ExportEnvironment;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Instellingen → Omgeving exporteren: alleen met het recht, wachtwoord verplicht, downloaden pas als hij klaar is. */
class EnvironmentExportPageTest extends TestCase
{
    use InteractsWithTenant;

    protected function tearDown(): void
    {
        File::deleteDirectory(EnvironmentExports::dir('test'));
        parent::tearDown();
    }

    public function test_admin_starts_an_export_in_the_background()
    {
        Queue::fake();
        $admin = $this->fullRightsUser();

        $this->actingAs($admin)->post('/instellingen/omgeving-exporteren', ['password' => 'kort', 'password_confirmation' => 'kort'])
            ->assertSessionHasErrors('password');
        $this->post('/instellingen/omgeving-exporteren', ['password' => 'een-lang-wachtwoord', 'password_confirmation' => 'anders-wachtwoord'])
            ->assertSessionHasErrors('password');

        $this->post('/instellingen/omgeving-exporteren', ['password' => 'een-lang-wachtwoord', 'password_confirmation' => 'een-lang-wachtwoord'])
            ->assertSessionHasNoErrors();
        Queue::assertPushed(ExportEnvironment::class, fn ($job) => $job->tenantId === 'test' && ! str_contains($job->encryptedPassword, 'een-lang-wachtwoord'));

        $export = EnvironmentExports::list('test')[0];
        $this->assertSame('pending', $export['status']);
        // Nog niet klaar: niets te downloaden
        $this->get("/instellingen/omgeving-exporteren/{$export['id']}/downloaden")->assertNotFound();

        $props = $this->get('/instellingen/omgeving-exporteren')->assertOk()->viewData('page')['props'];
        $this->assertCount(1, $props['data']['exports']);
    }

    public function test_operator_without_the_right_cannot_export()
    {
        $user = User::factory()->create(['can_login' => true]);
        $this->actingAs($user)->post('/instellingen/omgeving-exporteren', ['password' => 'een-lang-wachtwoord', 'password_confirmation' => 'een-lang-wachtwoord'])
            ->assertForbidden();
    }

    public function test_old_exports_are_removed()
    {
        $old = EnvironmentExports::create('test', ['by' => 'x']);
        EnvironmentExports::update('test', $old['id'], ['created_at' => now()->subDays(EnvironmentExports::KEEP_DAYS + 1)->toIso8601String()]);
        $this->assertSame([], EnvironmentExports::list('test'));
    }
}
