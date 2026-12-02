<?php

use App\Actions\Tenants\SeedDefaultLists;
use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Standaardredenen voor archiveren in bestaande omgevingen (alleen als de lijst nog leeg is). */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('lookup_values')->where('list', 'archive_reasons')->exists()) {
            return;
        }
        $now = now();
        // In de hoofdtaal (in een nieuwe omgeving staat die al ingesteld; anders de taal van de installatie)
        foreach (SeedDefaultLists::archiveReasons(Locales::default()) as $i => $name) {
            DB::table('lookup_values')->insert(['list' => 'archive_reasons', 'name' => $name, 'position' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        // Niets: de klant kan ze inmiddels gebruiken of aangepast hebben
    }
};
