<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Inloggen als behandelaar gaat voortaan met de gegevens van de persoonskaart. Wie een andere inlognaam had dan het
 * e-mailadres van de persoon, houdt die: hij komt in het veld Inlognaam op de persoonskaart (als dat nog leeg is).
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('users')->join('persons', 'persons.id', '=', 'users.person_id')
            ->whereRaw("lower(users.email) <> lower(coalesce(persons.email, ''))")
            ->whereRaw("coalesce(persons.ssp_login, '') = ''")
            ->get(['persons.id as person_id', 'users.email']);
        foreach ($rows as $r) {
            $taken = DB::table('persons')->whereRaw('lower(ssp_login) = ?', [mb_strtolower($r->email)])->exists();
            if (! $taken && filled($r->email)) {
                DB::table('persons')->where('id', $r->person_id)->update(['ssp_login' => $r->email]);
            }
        }
    }

    public function down(): void {}
};
