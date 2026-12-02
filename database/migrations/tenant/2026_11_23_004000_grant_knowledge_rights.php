<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Bestaande rechtengroepen met meldingenrechten krijgen het kennissysteem erbij (lezen; met schrijven ook bewerken). */
    public function up(): void
    {
        foreach (DB::table('permission_groups')->get(['id', 'permissions']) as $g) {
            $p = json_decode($g->permissions ?? '{}', true) ?: [];
            $t = array_unique([...($p['tickets.first_line'] ?? []), ...($p['tickets.second_line'] ?? [])]);
            if (! $t || isset($p['knowledge.items'])) {
                continue;
            }
            $p['knowledge.items'] = in_array('write', $t, true) ? ['read', 'write', 'create', 'archive'] : ['read'];
            ksort($p);
            DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($p)]);
        }
    }

    public function down(): void {}
};
