<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Selfserviceportal: ook inloggen met inlognaam/e-mail + wachtwoord (bijv. een gedeeld storingsaccount van een klant). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persons', function (Blueprint $t) {
            $t->string('ssp_password')->nullable();
            $t->timestamp('ssp_password_set_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('persons', fn (Blueprint $t) => $t->dropColumn(['ssp_password', 'ssp_password_set_at']));
    }
};
