<?php

namespace App\Manager;

use App\Http\Middleware\InitializeTenancy;
use App\Models\MailAccount;
use App\Models\Tenant;
use App\Support\Audit;
use App\Support\TenantFiles;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Acceptatieomgeving van een eigen installatie: een kopie van productie op een eigen poort, om instellingen en
 * werkwijzen uit te proberen. Aanmaken, verversen (opnieuw kopiëren) en wissen via de beheerpagina. Na elke kopie
 * staat de mailimport uit (anders komt dezelfde mail twee keer binnen); uitgaande mail werkt gewoon.
 */
class Acceptance
{
    public const ID = 'main-acc';

    public static function current(): ?Tenant
    {
        return InitializeTenancy::acceptanceTenant();
    }

    public static function create(): Tenant
    {
        $production = InitializeTenancy::singleTenant() ?? throw new RuntimeException(__('TicketFox has not been set up yet.'));
        if (self::current()) {
            throw new RuntimeException(__('There already is an acceptance environment.'));
        }
        $acceptance = Tenant::create([
            'id' => self::ID, 'name' => $production->name, 'mode' => $production->mode, 'primary_color' => $production->primary_color,
            'status' => 'refreshing', 'kind' => 'acceptance', 'production_id' => $production->id,
        ]);
        $acceptance->domains()->create(['domain' => self::ID]);
        self::refresh();

        return $acceptance;
    }

    /** Opnieuw een kopie van productie (alles in acceptatie wordt vervangen). */
    public static function refresh(): void
    {
        $production = InitializeTenancy::singleTenant() ?? throw new RuntimeException(__('TicketFox has not been set up yet.'));
        $acceptance = self::current() ?? throw new RuntimeException(__('There is no acceptance environment yet.'));
        $acceptance->update(['status' => 'refreshing']);

        self::copyDatabase($production->database()->getName(), $acceptance->database()->getName());
        Artisan::call('tenants:migrate', ['--tenants' => [$acceptance->id], '--force' => true]);
        $target = TenantFiles::path($acceptance->id);
        File::deleteDirectory($target);
        if (File::isDirectory($source = TenantFiles::path($production->id))) {
            File::copyDirectory($source, $target);
        }
        $acceptance->run(fn () => Audit::mute(function () {
            MailAccount::query()->update(['active' => false]);
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->delete();
            }
        }));
        $acceptance->update(['status' => 'active', 'refreshed_at' => now(), 'name' => $production->name, 'mode' => $production->mode]);
    }

    public static function delete(): void
    {
        $acceptance = self::current() ?? throw new RuntimeException(__('There is no acceptance environment yet.'));
        self::disconnect($acceptance->database()->getName());
        File::deleteDirectory(TenantFiles::path($acceptance->id));
        // Verwijdert ook de database (tenancy-events)
        $acceptance->delete();
    }

    protected static function copyDatabase(string $from, string $to): void
    {
        $central = DB::connection(config('tenancy.database.central_connection'));
        $c = $central->getConfig();
        self::disconnect($to);
        $q = fn (string $n) => '"'.str_replace('"', '""', $n).'"';
        $central->statement('DROP DATABASE IF EXISTS '.$q($to));
        $central->statement('CREATE DATABASE '.$q($to));
        $dump = base_path('storage/app/acceptance-'.Str::random(10).'.dump');
        try {
            $env = ['PGPASSWORD' => (string) $c['password'], 'PGHOST' => (string) $c['host'], 'PGPORT' => (string) $c['port'], 'PGUSER' => (string) $c['username']];
            Process::env($env)->timeout(7200)->run(['pg_dump', '--format=custom', '--no-owner', '--no-privileges', '--file='.$dump, $from])->throw();
            Process::env($env)->timeout(7200)->run(['pg_restore', '--no-owner', '--no-privileges', '--exit-on-error', '--dbname='.$to, $dump])->throw();
        } finally {
            File::delete($dump);
        }
    }

    protected static function disconnect(string $database): void
    {
        DB::purge('tenant');
        DB::connection(config('tenancy.database.central_connection'))
            ->select('SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = ? AND pid <> pg_backend_pid()', [$database]);
    }
}
