<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per koppeling gebeurtenis ↔ mailactie instelbaar hoe de mail gaat:
 * - door een behandelaar (werkplek): tabblad openen, eerst vragen, direct versturen of niet versturen;
 * - automatisch (portaal, mailimport, planner): direct versturen of niet versturen.
 * Leeg = standaard (oude gedrag): mail aan de aanmelder = tabblad openen, interne mail = direct; automatisch = direct.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('action_event_mail_action', function (Blueprint $t) {
            $t->string('operator_mode', 10)->nullable();
            $t->string('auto_mode', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('action_event_mail_action', fn (Blueprint $t) => $t->dropColumn(['operator_mode', 'auto_mode']));
    }
};
