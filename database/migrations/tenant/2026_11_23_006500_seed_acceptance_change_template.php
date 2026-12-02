<?php

use App\Actions\Tenants\SeedChangeTemplates;
use Illuminate\Database\Migrations\Migration;

/** Standaard wijzigingssjabloon "acceptatie → productie" voor bestaande omgevingen (nieuwe: SeedTenantDefaults). */
return new class extends Migration
{
    public function up(): void
    {
        app(SeedChangeTemplates::class)();
    }

    public function down(): void {}
};
