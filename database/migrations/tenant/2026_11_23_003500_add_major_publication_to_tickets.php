<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Major melding: publiceren in de selfserviceportal, eventueel alleen voor bepaalde organisaties. */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->boolean('major_published')->default(false);
            $table->jsonb('major_organisation_ids')->nullable(); // null = iedereen
            $table->index('major_ticket_id');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['major_ticket_id']);
            $table->dropColumn(['major_published', 'major_organisation_ids']);
        });
    }
};
