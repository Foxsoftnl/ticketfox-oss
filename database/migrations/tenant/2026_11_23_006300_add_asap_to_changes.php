<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Planning "zo snel mogelijk" in plaats van vaste datums (wijziging en activiteit). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('changes', fn (Blueprint $t) => $t->boolean('asap')->default(false));
        Schema::table('change_activities', fn (Blueprint $t) => $t->boolean('asap')->default(false));
    }

    public function down(): void
    {
        Schema::table('changes', fn (Blueprint $t) => $t->dropColumn('asap'));
        Schema::table('change_activities', fn (Blueprint $t) => $t->dropColumn('asap'));
    }
};
