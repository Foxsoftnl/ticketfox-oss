<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Eenmalig portaalwachtwoord: bij de eerste keer inloggen op de selfserviceportal een eigen wachtwoord kiezen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->boolean('ssp_password_must_change')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->dropColumn('ssp_password_must_change');
        });
    }
};
