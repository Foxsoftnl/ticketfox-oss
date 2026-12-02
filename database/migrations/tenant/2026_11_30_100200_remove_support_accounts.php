<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Supportlogin vanuit het beheerportaal bestaat niet meer. De verborgen supportgebruiker van deze omgeving wordt
 * niet verwijderd (acties, historie en de auditlog verwijzen er nog naar), maar gearchiveerd en onbruikbaar gemaakt:
 * geen toegang, geen beheerrechten, onbekend wachtwoord, geen tweestapsverificatie, passkeys, sessies of apparaten.
 * Daarna verdwijnt de kolom is_support, de instelling "Externe toegang" en het bijbehorende recht.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'is_support')) {
            $ids = DB::table('users')->where('is_support', true)->pluck('id');
            if ($ids->isNotEmpty()) {
                $emails = DB::table('users')->whereIn('id', $ids)->pluck('email')->filter();
                DB::table('users')->whereIn('id', $ids)->update([
                    'can_login' => false,
                    'is_admin' => false,
                    'password' => Hash::make(Str::random(64)),
                    'remember_token' => null,
                    'two_factor_secret' => null,
                    'two_factor_recovery_codes' => null,
                    'two_factor_confirmed_at' => null,
                    'archived_at' => DB::raw('coalesce(archived_at, current_timestamp)'),
                    'updated_at' => now(),
                ]);
                foreach (['passkeys', 'sessions', 'mobile_devices', 'push_subscriptions', 'permission_group_user', 'operator_group_user'] as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->whereIn('user_id', $ids)->delete();
                    }
                }
                if ($emails->isNotEmpty() && Schema::hasTable('password_reset_tokens')) {
                    DB::table('password_reset_tokens')->whereIn('email', $emails)->delete();
                }
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['is_support']);
                $table->dropColumn('is_support');
            });
        }

        // Instellingen → Externe toegang en het recht daarvoor bestaan niet meer
        DB::table('settings')->where('key', 'support.access')->delete();
        Cache::forget('setting:support.access');
        foreach (DB::table('permission_groups')->get(['id', 'permissions']) as $g) {
            $p = json_decode((string) $g->permissions, true) ?: [];
            if (array_key_exists('admin.support_access', $p)) {
                unset($p['admin.support_access']);
                DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($p)]);
            }
        }
    }

    /** Niet terug te draaien: de supportlogin komt niet terug. */
    public function down(): void {}
};
