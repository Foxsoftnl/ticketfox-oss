<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Beschikbaar voor" in het selfserviceportaal: kennisitems en nieuws per organisatie, vestiging en persoonsgroep,
 * en vestigingen ook bij portaaldiensten en -formulieren. Leeg = iedereen (bestaande items veranderen niet).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('knowledge_items', function (Blueprint $t) {
            $t->jsonb('organisation_ids')->nullable();
            $t->jsonb('location_ids')->nullable();
            $t->jsonb('person_group_ids')->nullable();
        });
        foreach (['portal_services', 'portal_forms'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->jsonb('location_ids')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('knowledge_items', function (Blueprint $t) {
            $t->dropColumn(['organisation_ids', 'location_ids', 'person_group_ids']);
        });
        foreach (['portal_services', 'portal_forms'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('location_ids');
            });
        }
    }
};
