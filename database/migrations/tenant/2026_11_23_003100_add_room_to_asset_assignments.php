<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Toewijzing aan een locatie = vestiging + optioneel ruimte. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_assignments', function (Blueprint $table) {
            $table->string('room')->nullable();
            $table->dropUnique(['asset_id', 'assignable_type', 'assignable_id']);
        });
    }

    public function down(): void
    {
        Schema::table('asset_assignments', fn (Blueprint $table) => $table->dropColumn('room'));
    }
};
