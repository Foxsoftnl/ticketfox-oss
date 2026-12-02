<?php

namespace Tests\Concerns;

use App\Models\Setting;
use App\Models\Tenant;
use App\Support\Audit;
use App\Support\Modules;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

/**
 * Draait een test binnen een tenant ("test.<domein>") met eigen database.
 * De tenant wordt één keer per testrun aangemaakt; tabellen worden na elke test geleegd.
 */
trait InteractsWithTenant
{
    protected Tenant $tenant;

    private static bool $tenantMigrated = false;

    private static bool $centralMigrated = false;

    protected function setUpInteractsWithTenant(): void
    {
        // Centrale database: nieuwe migraties één keer per testrun bijwerken
        if (! self::$centralMigrated || ! Schema::hasTable('tenants')) {
            Artisan::call('migrate');
            self::$centralMigrated = true;
        }

        if (! Tenant::find('test')) {
            $dbName = config('tenancy.database.prefix').'test';
            DB::statement("DROP DATABASE IF EXISTS \"{$dbName}\" WITH (FORCE)");

            $tenant = Tenant::create(['id' => 'test', 'name' => 'Testomgeving', 'mode' => 'hybrid']);
            $tenant->domains()->create(['domain' => 'test']);
        }

        $this->tenant = Tenant::findOrFail('test');
        // Adres kwijt (bv. door een afgebroken test): herstellen, anders vindt geen enkele request de testomgeving
        if (! $this->tenant->domains()->where('domain', 'test')->exists()) {
            $this->tenant->domains()->create(['domain' => 'test']);
        }

        // Bestaande testtenant: nieuwe migraties één keer per testrun bijwerken
        if (! self::$tenantMigrated) {
            Artisan::call('tenants:migrate', ['--tenants' => ['test']]);
            self::$tenantMigrated = true;
        }

        tenancy()->initialize($this->tenant);

        $url = 'http://test.'.config('ticketfox.domain');
        config(['app.url' => $url]);
        URL::forceRootUrl($url);
    }

    protected function tearDownInteractsWithTenant(): void
    {
        tenancy()->initialize($this->tenant);

        $tables = collect(DB::connection('tenant')->select(
            "select tablename from pg_tables where schemaname = 'public' and tablename <> 'migrations'"
        ))->pluck('tablename')->map(fn ($t) => '"'.$t.'"')->implode(', ');

        if ($tables) {
            DB::connection('tenant')->statement("TRUNCATE {$tables} RESTART IDENTITY CASCADE");
        }

        // Per verzoek onthouden instellingen niet laten doorlekken naar de volgende test
        Modules::flush();
        Audit::flush();
        Setting::flushMemo();
        tenancy()->end();
    }
}
