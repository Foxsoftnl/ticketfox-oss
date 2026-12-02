<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deelmeldingen: een tweedelijns melding opsplitsen in delen voor andere groepen. Een deelmelding
 * is een melding met een hoofdmelding; nummer = nummer hoofdmelding + "-n".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('parent_ticket_id')->nullable()->after('major_ticket_id')->constrained('tickets')->nullOnDelete();
            $table->index('parent_ticket_id');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_ticket_id');
        });
    }
};
