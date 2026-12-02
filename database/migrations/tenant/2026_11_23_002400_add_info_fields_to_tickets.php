<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tabblad Informatie: aanmelddatum (wijzigbaar), triage, wie heeft ge(de-)escaleerd. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('reported_at')->nullable();
            $table->foreignId('triage_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('triage_at')->nullable();
            $table->foreignId('escalated_by')->nullable()->constrained('users')->nullOnDelete();
        });
        DB::table('tickets')->whereNull('reported_at')->update(['reported_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('triage_by');
            $table->dropConstrainedForeignId('escalated_by');
            $table->dropColumn(['reported_at', 'triage_at']);
        });
    }
};
