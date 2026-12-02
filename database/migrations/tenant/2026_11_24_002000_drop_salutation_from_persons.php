<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Aanspreekvorm wordt niet gebruikt: veld helemaal weg. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('persons', 'salutation')) {
            Schema::table('persons', fn (Blueprint $t) => $t->dropColumn('salutation'));
        }
    }

    public function down(): void
    {
        Schema::table('persons', fn (Blueprint $t) => $t->string('salutation')->nullable());
    }
};
