<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Autorisatie-activiteit laten goedkeuren door een persoon (bv. leidinggevende) via de selfserviceportal. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('change_activities', fn (Blueprint $t) => $t->foreignId('approver_person_id')->nullable()->constrained('persons')->nullOnDelete());
        // Akkoordverzoek kan ook van een behandelaar komen (geen aanvrager-persoon)
        Schema::table('portal_approvals', fn (Blueprint $t) => $t->foreignId('requester_id')->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('change_activities', fn (Blueprint $t) => $t->dropConstrainedForeignId('approver_person_id'));
    }
};
