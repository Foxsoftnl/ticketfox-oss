<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rechten fijner: "Instellingen omgeving" (admin.settings) opgesplitst in losse rechten, en de SSP-designer en
 * spampreventie apart. Rechtengroepen die het oude recht hadden, krijgen de nieuwe rechten erbij (niets verandert).
 */
return new class extends Migration
{
    public function up(): void
    {
        $fromSettings = ['admin.branding', 'admin.login', 'admin.mail', 'admin.modules', 'admin.support_access', 'admin.privacy',
            'admin.transfer', 'admin.mobile', 'admin.persons', 'portal.settings'];
        foreach (DB::table('permission_groups')->get(['id', 'permissions']) as $g) {
            $p = json_decode((string) $g->permissions, true) ?: [];
            $before = $p;
            if (! empty($p['admin.settings'])) {
                foreach ($fromSettings as $k) {
                    $p[$k] = array_values(array_unique(array_merge($p[$k] ?? [], array_intersect($p['admin.settings'], ['read', 'write']))));
                }
            }
            if (! empty($p['portal.services'])) {
                $p['portal.designer'] = array_values(array_unique(array_merge($p['portal.designer'] ?? [], $p['portal.services'])));
            }
            if (! empty($p['admin.mail_import'])) {
                $p['admin.mail_spam'] = array_values(array_unique(array_merge($p['admin.mail_spam'] ?? [], array_intersect($p['admin.mail_import'], ['read', 'write']))));
            }
            if ($p !== $before) {
                ksort($p);
                DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($p)]);
            }
        }
    }

    public function down(): void {}
};
