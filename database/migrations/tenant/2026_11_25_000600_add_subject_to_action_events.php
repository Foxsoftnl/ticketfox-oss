<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Gebeurtenissen gelden voor meldingen (zoals tot nu toe) of voor assets (aanmaken, wijzigen, toewijzen). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('action_events', fn (Blueprint $t) => $t->string('subject', 20)->default('ticket'));
    }

    public function down(): void
    {
        Schema::table('action_events', fn (Blueprint $t) => $t->dropColumn('subject'));
    }
};
