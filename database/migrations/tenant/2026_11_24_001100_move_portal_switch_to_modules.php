<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * "Selfserviceportal gebruiken" verhuist naar Instellingen → Functies (modules.enabled.portal).
 * Stond het portaal al uit, dan blijft het uit.
 */
return new class extends Migration
{
    public function up(): void
    {
        $portal = json_decode((string) DB::table('settings')->where('key', 'portal.settings')->value('value'), true) ?: [];
        if (($portal['enabled'] ?? true) !== false) {
            return;
        }
        $modules = json_decode((string) DB::table('settings')->where('key', 'modules.enabled')->value('value'), true) ?: [];
        $modules['portal'] = false;
        DB::table('settings')->updateOrInsert(['key' => 'modules.enabled'], ['value' => json_encode($modules), 'updated_at' => now(), 'created_at' => now()]);
        Cache::forget('setting:modules.enabled');
    }

    public function down(): void {}
};
