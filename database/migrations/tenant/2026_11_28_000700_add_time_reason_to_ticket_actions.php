<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bestede tijd: korte reden bij de geregistreerde tijd (Instellingen → Meldingenbeheer → Bestede tijd → Reden vragen). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_actions', function (Blueprint $table) {
            $table->string('time_reason', 255)->nullable()->after('time_spent_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_actions', function (Blueprint $table) {
            $table->dropColumn('time_reason');
        });
    }
};
