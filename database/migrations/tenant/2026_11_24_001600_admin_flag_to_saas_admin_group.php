<?php

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Het vinkje "Applicatiebeheerder" verdwijnt: de beheerrol is voortaan lidmaatschap van de rechtengroep
 * "SaaS Admin". Bestaande applicatiebeheerders worden daar rechtstreeks lid van (groep wordt aangemaakt als hij ontbreekt).
 */
return new class extends Migration
{
    public function up(): void
    {
        $admins = DB::table('users')->where('is_admin', true)->where('is_support', false)->pluck('id');
        if ($admins->isNotEmpty()) {
            $groupId = DB::table('permission_groups')->where('name', 'SaaS Admin')->value('id')
                ?? DB::table('permission_groups')->insertGetId([
                    'name' => 'SaaS Admin', 'permissions' => json_encode(Permissions::all()), 'created_at' => now(), 'updated_at' => now(),
                ]);
            foreach ($admins as $id) {
                DB::table('permission_group_user')->insertOrIgnore(['permission_group_id' => $groupId, 'user_id' => $id]);
            }
        }
        DB::table('users')->where('is_support', false)->update(['is_admin' => false]);
    }

    public function down(): void {}
};
