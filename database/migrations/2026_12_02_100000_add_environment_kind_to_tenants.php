<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soort omgeving (productie/acceptatie), bij acceptatie van welke productie, en wanneer ververst. Bestond al via
 * TicketFox Cloud (servers-migratie); deze migratie maakt de kolommen ook in een installatie zonder cloud.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'kind')) {
                $table->string('kind', 20)->default('production')->index();
            }
            if (! Schema::hasColumn('tenants', 'production_id')) {
                $table->string('production_id')->nullable()->index();
            }
            if (! Schema::hasColumn('tenants', 'refreshed_at')) {
                $table->timestamp('refreshed_at')->nullable();
            }
        });
    }

    public function down(): void {}
};
