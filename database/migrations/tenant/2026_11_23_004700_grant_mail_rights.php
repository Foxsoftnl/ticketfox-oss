<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Wie meldingen mag bewerken, mag ook mailen vanuit een melding (standaard). */
    public function up(): void
    {
        foreach (DB::table('permission_groups')->get(['id', 'permissions']) as $g) {
            $p = json_decode($g->permissions ?? '{}', true) ?: [];
            $w = in_array('write', [...($p['tickets.first_line'] ?? []), ...($p['tickets.second_line'] ?? [])], true);
            if ($w && ! isset($p['tickets.mail'])) {
                $p['tickets.mail'] = ['write'];
                ksort($p);
                DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($p)]);
            }
        }
    }

    public function down(): void {}
};
