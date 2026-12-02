<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Object zonder assetkaart (keuzelijst, bv. "Overig" of "Bestelling") als alternatief voor een asset in het objectveld. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('object_value_id')->nullable()->after('asset_id')->constrained('lookup_values')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('object_value_id');
        });
    }
};
