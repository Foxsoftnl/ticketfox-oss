<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Rapportages: rechtengroepen met volledige meldingenrechten (verwijderen) krijgen alles, andere met meldingenrechten mogen rapporten bekijken en eigen rapporten opslaan. */
    public function up(): void
    {
        foreach (DB::table('permission_groups')->get(['id', 'permissions']) as $g) {
            $p = json_decode($g->permissions ?? '{}', true) ?: [];
            $t = array_unique([...($p['tickets.first_line'] ?? []), ...($p['tickets.second_line'] ?? [])]);
            if (! $t || isset($p['reports.reports'])) {
                continue;
            }
            $p['reports.reports'] = in_array('delete', $t, true) ? ['read', 'create', 'write', 'delete'] : ['read', 'create'];
            ksort($p);
            DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($p)]);
        }
    }

    public function down(): void {}
};
