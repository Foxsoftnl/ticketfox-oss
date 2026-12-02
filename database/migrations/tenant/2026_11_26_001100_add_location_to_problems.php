<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Probleem: blok Object/locatie (zoals melding en wijziging) — naast het object ook een vestiging. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('problems', function (Blueprint $t) {
            $t->foreignId('location_id')->nullable()->after('asset_id')->constrained('locations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('problems', function (Blueprint $t) {
            $t->dropConstrainedForeignId('location_id');
        });
    }
};
