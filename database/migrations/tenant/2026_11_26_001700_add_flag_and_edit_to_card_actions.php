<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Acties op problemen, wijzigingen en activiteiten: markeren en bewerken (zoals bij meldingen). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_actions', function (Blueprint $t) {
            $t->boolean('flagged')->default(false);
            $t->timestamp('edited_at')->nullable();
            $t->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('card_actions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('edited_by');
            $t->dropColumn(['flagged', 'edited_at']);
        });
    }
};
