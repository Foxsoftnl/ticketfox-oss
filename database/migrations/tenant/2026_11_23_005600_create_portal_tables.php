<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Selfserviceportal: aanmelders (personen) loggen in met een inloglink per e-mail (geen wachtwoorden),
 * doen meldingen, volgen ze, reageren en lezen kennisitems/nieuws.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persons', function (Blueprint $t) {
            $t->rememberToken();
            $t->timestamp('ssp_last_login_at')->nullable();
        });
        Schema::create('portal_login_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->nullable();
        });
        // Naam in de hoofdtaal, zoals PortalRequestService hem zoekt (Nederlands: "Selfserviceportal")
        $entry = __('Self-service portal', [], Locales::default());
        if (! DB::table('lookup_values')->where('list', 'entry_types')->whereRaw('lower(name) = ?', [mb_strtolower($entry)])->exists()) {
            DB::table('lookup_values')->insert(['list' => 'entry_types', 'name' => $entry, 'position' => 3, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_login_tokens');
        Schema::table('persons', fn (Blueprint $t) => $t->dropColumn(['remember_token', 'ssp_last_login_at']));
    }
};
