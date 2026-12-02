<?php

namespace Tests\Feature\Platform;

use App\Environments\EnvironmentPackage;
use App\Models\MailAccount;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Volledige omgeving exporteren en als nieuwe omgeving importeren (verhuizen tussen servers). */
class EnvironmentPackageTest extends TestCase
{
    use InteractsWithTenant;

    private string $file;

    private const PASSWORD = 'een-lang-wachtwoord';

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = sys_get_temp_dir().'/tf-test-'.uniqid().'.tfx';
    }

    protected function tearDown(): void
    {
        File::delete($this->file);
        tenancy()->end();
        Tenant::find('kopie')?->delete();
        parent::tearDown();
    }

    public function test_export_and_import_as_new_environment_on_a_server_with_another_key()
    {
        Person::create(['first_name' => 'Eva', 'last_name' => 'Jansen', 'email' => 'eva@acme.test']);
        Setting::put('sso.settings', ['client_secret' => Crypt::encryptString('sso-geheim')]);
        $mailbox = MailAccount::create(['name' => 'Servicedesk', 'driver' => 'imap', 'active' => true, 'password' => 'imap-geheim']);
        File::ensureDirectoryExists(storage_path('app/bijlagen'));
        File::put(storage_path('app/bijlagen/test.txt'), 'inhoud');

        $package = app(EnvironmentPackage::class);
        $manifest = $package->export($this->tenant, self::PASSWORD, $this->file);
        $this->assertSame(1, $manifest['counts']['persons']);
        $this->assertNotEmpty($manifest['migrations']);

        // Het bestand is versleuteld: geen leesbare gegevens
        $this->assertStringNotContainsString('eva@acme.test', (string) file_get_contents($this->file));

        // Fout wachtwoord wordt herkend
        try {
            $package->inspect($this->file, 'verkeerd-wachtwoord');
            $this->fail('Fout wachtwoord niet herkend');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString(__('The password is incorrect, or the file is damaged.'), $e->getMessage());
        }

        // Andere server = andere APP_KEY
        tenancy()->end();
        $newKey = 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher')));
        config(['app.key' => $newKey]);
        app()->forgetInstance('encrypter');
        Crypt::clearResolvedInstance('encrypter');

        $tenant = $package->importAsNew($this->file, self::PASSWORD, ['id' => 'kopie', 'name' => 'Kopie']);

        $this->assertSame('active', $tenant->status);
        $this->assertSame('Kopie', $tenant->name);
        $this->assertContains('mail_import_off', (array) $tenant->import_notes);

        $tenant->run(function () use ($mailbox) {
            $this->assertSame('eva@acme.test', Person::first()->email);
            // Versleutelde gegevens zijn omgezet naar de sleutel van deze server
            $this->assertSame('sso-geheim', Crypt::decryptString(Setting::get('sso.settings')['client_secret']));
            $copy = MailAccount::find($mailbox->id);
            $this->assertSame('imap-geheim', $copy->password);
            // Mailimport staat uit, zodat mail niet op twee plekken binnenkomt
            $this->assertFalse((bool) $copy->active);
            $this->assertSame(0, DB::table('sessions')->count());
        });
        $this->assertSame('inhoud', File::get(base_path('storage/tenantkopie/app/bijlagen/test.txt')));
    }

    public function test_package_from_a_newer_version_is_refused()
    {
        $package = app(EnvironmentPackage::class);
        $package->export($this->tenant, self::PASSWORD, $this->file);

        // Pakket met een migratie die deze server niet kent
        $method = new \ReflectionMethod($package, 'assertCompatible');
        $this->expectException(RuntimeException::class);
        $method->invoke($package, ['format' => 1, 'ticketfox_version' => '2099.1', 'migrations' => ['2099_01_01_000000_from_the_future']]);
    }

    public function test_short_password_and_existing_name_are_refused()
    {
        $package = app(EnvironmentPackage::class);
        try {
            $package->export($this->tenant, 'kort', $this->file);
            $this->fail('Kort wachtwoord geaccepteerd');
        } catch (RuntimeException) {
            $this->assertFileDoesNotExist($this->file);
        }

        $package->export($this->tenant, self::PASSWORD, $this->file);
        $this->expectException(RuntimeException::class);
        $package->importAsNew($this->file, self::PASSWORD, ['id' => 'test']);
    }
}
