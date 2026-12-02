<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DefaultUser1: het startaccount van een nieuwe omgeving (geleverd door Foxsoft). Wordt automatisch verwijderd
 * zodra een andere behandelaar met de rechtengroep "SaaS Admin" inlogt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_default_account')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_default_account');
        });
    }
};
