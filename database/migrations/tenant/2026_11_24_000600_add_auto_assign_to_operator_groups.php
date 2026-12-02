<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Automatische toewijzing per behandelaarsgroep: uit / om de beurt / minst druk. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operator_groups', function (Blueprint $table) {
            $table->string('auto_assign', 20)->default('off');
            $table->foreignId('last_assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('operator_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_assigned_user_id');
            $table->dropColumn('auto_assign');
        });
    }
};
