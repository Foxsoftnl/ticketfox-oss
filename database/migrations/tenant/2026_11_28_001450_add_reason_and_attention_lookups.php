<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Algemene opzoeklijsten in gebruik nemen: Reden van wijziging (op de wijziging), Attentie (op persoon en organisatie)
 * en Reden voor tijdregistratie (bij bestede tijd op een melding; de vrije tekst blijft als toelichting).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('changes', fn (Blueprint $t) => $t->foreignId('change_reason_id')->nullable()->constrained('lookup_values')->nullOnDelete());
        Schema::table('persons', fn (Blueprint $t) => $t->foreignId('attention_id')->nullable()->constrained('lookup_values')->nullOnDelete());
        Schema::table('organisations', fn (Blueprint $t) => $t->foreignId('attention_id')->nullable()->constrained('lookup_values')->nullOnDelete());
        Schema::table('ticket_actions', fn (Blueprint $t) => $t->foreignId('time_reason_id')->nullable()->constrained('lookup_values')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('ticket_actions', fn (Blueprint $t) => $t->dropConstrainedForeignId('time_reason_id'));
        Schema::table('organisations', fn (Blueprint $t) => $t->dropConstrainedForeignId('attention_id'));
        Schema::table('persons', fn (Blueprint $t) => $t->dropConstrainedForeignId('attention_id'));
        Schema::table('changes', fn (Blueprint $t) => $t->dropConstrainedForeignId('change_reason_id'));
    }
};
