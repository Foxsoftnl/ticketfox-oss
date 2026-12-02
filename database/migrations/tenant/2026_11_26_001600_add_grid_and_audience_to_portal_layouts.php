<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SSP-designer: rasterindeling (grootte per tegel, instellingen van widgets) en ontwerpen per doelgroep
 * (naast het standaardontwerp live voor bepaalde organisaties of persoonsgroepen, met een volgorde).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal_tiles', function (Blueprint $t) {
            $t->string('size', 5)->nullable();
            $t->jsonb('options')->nullable();
        });
        Schema::table('portal_layouts', function (Blueprint $t) {
            $t->boolean('audience_live')->default(false);
            $t->jsonb('organisation_ids')->nullable();
            $t->jsonb('person_group_ids')->nullable();
            $t->integer('priority')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('portal_tiles', fn (Blueprint $t) => $t->dropColumn(['size', 'options']));
        Schema::table('portal_layouts', fn (Blueprint $t) => $t->dropColumn(['audience_live', 'organisation_ids', 'person_group_ids', 'priority']));
    }
};
