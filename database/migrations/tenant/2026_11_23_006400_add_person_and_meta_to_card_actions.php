<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tijdlijnregels door een persoon (bv. akkoord van een leidinggevende via het portaal) en besluiten met extra gegevens. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_actions', function (Blueprint $t) {
            $t->foreignId('author_person_id')->nullable()->constrained('persons')->nullOnDelete();
            $t->jsonb('meta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('card_actions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('author_person_id');
            $t->dropColumn('meta');
        });
    }
};
