<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Koppeling gebeurtenis ↔ mailactie krijgt een eigen ALS-voorwaarde en volgorde: bv. bij "Melding aangemaakt" de
 * gewone bevestiging alleen als de prioriteit niet P1/P2 is, en een spoedbevestiging alleen als hij dat wel is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('action_event_mail_action', function (Blueprint $t) {
            $t->string('match', 3)->default('all');
            $t->jsonb('conditions')->default('[]');
            $t->integer('position')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('action_event_mail_action', fn (Blueprint $t) => $t->dropColumn(['match', 'conditions', 'position']));
    }
};
