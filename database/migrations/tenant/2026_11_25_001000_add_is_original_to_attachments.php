<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bijlage "Originele aanvraag" (pdf van het ingevulde portaalformulier): onderaan het verzoek tonen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', fn (Blueprint $t) => $t->boolean('is_original')->default(false));
    }

    public function down(): void
    {
        Schema::table('attachments', fn (Blueprint $t) => $t->dropColumn('is_original'));
    }
};
