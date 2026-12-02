<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extra mappen per mailbox met eigen instellingen, bv. map "Infra" → tweedelijns, groep Infrabeheer.
 * [{folder, label, line, operator_group_id, category_id}] — leeg = de instellingen van de mailbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mail_accounts', function (Blueprint $table) {
            $table->jsonb('folder_rules')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mail_accounts', function (Blueprint $table) {
            $table->dropColumn('folder_rules');
        });
    }
};
