<?php

use App\Support\RetiredMigrations;
use Illuminate\Database\Migrations\Migration;

/** Oude namen van hernoemde migraties uit de tabel migrations halen (zie RetiredMigrations). */
return new class extends Migration
{
    public function up(): void
    {
        RetiredMigrations::forget();
    }

    public function down(): void {}
};
