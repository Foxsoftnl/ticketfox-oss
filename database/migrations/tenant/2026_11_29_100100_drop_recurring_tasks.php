<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Periodieke taken (meldingen op schema) vervallen: vervangen door de module Taken met takenreeksen.
 * Meldingen die ze ooit aanmaakten blijven gewoon bestaan; alleen de verwijzing en de tabel gaan weg.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('tickets', 'recurring_task_id')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->dropConstrainedForeignId('recurring_task_id');
            });
        }
        Schema::dropIfExists('recurring_tasks');
    }

    public function down(): void
    {
        // Niet terug te zetten: de functie bestaat niet meer
    }
};
