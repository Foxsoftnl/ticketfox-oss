<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migraties die later een andere bestandsnaam kregen (de inhoud bestaat nog onder de nieuwe naam). Hun oude naam
 * staat nog in de tabel migrations van bestaande omgevingen. Opgeslagen als sha256 van de oude naam.
 */
class RetiredMigrations
{
    public const HASHES = [
        'ca74cba65c053356c39782b417785133ad5e1d18c16d7e8a4c32477d28ab45f1', // → 2026_11_23_000200_extend_person_card_fields
        '7ff712d8d442a25767b2708008a125397360d148299eb80af388831ceeb39b5d', // → 2026_11_23_005100_extend_problem_card_and_known_errors
    ];

    public static function isRetired(string $migration): bool
    {
        return in_array(hash('sha256', $migration), self::HASHES, true);
    }

    /** Regels van vervallen migraties uit de tabel migrations van de huidige database halen. */
    public static function forget(): int
    {
        if (! Schema::hasTable('migrations')) {
            return 0;
        }
        $ids = DB::table('migrations')->get(['id', 'migration'])
            ->filter(fn ($m) => self::isRetired($m->migration))->pluck('id');

        return $ids->isEmpty() ? 0 : DB::table('migrations')->whereIn('id', $ids)->delete();
    }
}
