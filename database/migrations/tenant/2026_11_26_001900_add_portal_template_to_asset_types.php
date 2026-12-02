<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per sjabloon: omschrijving in de selfserviceportal (Mijn objecten), met {veld}-codes zoals de samenvatting. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_types', function (Blueprint $t) {
            $t->string('portal_template', 300)->nullable();
            $t->boolean('portal_hidden')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('asset_types', fn (Blueprint $t) => $t->dropColumn(['portal_template', 'portal_hidden']));
    }
};
