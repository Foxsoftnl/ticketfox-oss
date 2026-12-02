<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uniek veld (Asset Management): null = niet uniek, "type" = uniek binnen de middelsoort,
 * "all" = uniek over alle middelsoorten (bv. serienummer).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_fields', fn (Blueprint $t) => $t->string('unique', 10)->nullable()->after('max_length'));
    }

    public function down(): void
    {
        Schema::table('asset_fields', fn (Blueprint $t) => $t->dropColumn('unique'));
    }
};
