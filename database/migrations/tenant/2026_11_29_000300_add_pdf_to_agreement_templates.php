<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Overeenkomstsjabloon als pdf: de servicedesk uploadt een eigen pdf die de persoon in het portaal leest en ondertekent.
 * Bij ondertekenen wordt het origineel ongewijzigd bewaard met een ondertekeningsbewijs; document_hash = SHA-256 van het origineel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agreement_templates', function (Blueprint $table) {
            $table->string('kind', 10)->default('text'); // text | pdf
        });
        Schema::table('agreements', function (Blueprint $table) {
            $table->string('document_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agreements', fn (Blueprint $t) => $t->dropColumn('document_hash'));
        Schema::table('agreement_templates', fn (Blueprint $t) => $t->dropColumn('kind'));
    }
};
