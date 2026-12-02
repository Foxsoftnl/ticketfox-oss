<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Samenvatting als tekst met velden, bv. "SN: {serienummer} - {model}" (leeg = summary_fields met spaties). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_types', fn (Blueprint $t) => $t->string('summary_template', 300)->nullable()->after('summary_fields'));
    }

    public function down(): void
    {
        Schema::table('asset_types', fn (Blueprint $t) => $t->dropColumn('summary_template'));
    }
};
