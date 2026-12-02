<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uitgebreide wijziging "Met acceptatiefase": Aanvraag → Acceptatie → Evaluatie acceptatie → In uitvoering → (Evaluatie) → Gesloten.
 * Fasesleutels: acceptance, acc_eval.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['changes', 'change_templates'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->boolean('acceptance')->default(false)->after('evaluation'));
        }
    }

    public function down(): void
    {
        foreach (['changes', 'change_templates'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('acceptance'));
        }
    }
};
