<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persoonsgroepen, bv. "Kan servers aanvragen". Bepalen o.a. wie welke diensten en formulieren
 * in het selfserviceportaal ziet (person_group_ids naast organisation_ids).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('person_groups', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150)->unique();
            $t->text('description')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('person_person_group', function (Blueprint $t) {
            $t->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $t->foreignId('person_group_id')->constrained('person_groups')->cascadeOnDelete();
            $t->primary(['person_id', 'person_group_id']);
        });

        foreach (['portal_services', 'portal_forms'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->jsonb('person_group_ids')->nullable());
        }
        Schema::table('portal_forms', fn (Blueprint $t) => $t->jsonb('organisation_ids')->nullable());
    }

    public function down(): void
    {
        Schema::table('portal_forms', fn (Blueprint $t) => $t->dropColumn(['person_group_ids', 'organisation_ids']));
        Schema::table('portal_services', fn (Blueprint $t) => $t->dropColumn('person_group_ids'));
        Schema::dropIfExists('person_person_group');
        Schema::dropIfExists('person_groups');
    }
};
