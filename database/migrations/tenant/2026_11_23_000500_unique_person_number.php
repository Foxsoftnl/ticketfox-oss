<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Personeels-/klantnummer is de zoeksleutel van een persoon: uniek (hoofdletterongevoelig).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE UNIQUE INDEX persons_number_unique ON persons (lower(number)) WHERE number IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS persons_number_unique');
    }
};
