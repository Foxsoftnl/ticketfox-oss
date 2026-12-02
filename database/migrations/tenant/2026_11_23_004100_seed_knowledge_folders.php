<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Startmappen voor het kennissysteem (aan te passen in het overzicht). */
    public function up(): void
    {
        if (DB::table('knowledge_folders')->exists()) {
            return;
        }
        // Standaardwaarden in de hoofdtaal (Engelse brontekst; in een Nederlandse omgeving dezelfde namen als altijd)
        $locale = Locales::default();
        foreach (['General', 'Accounts and passwords', 'Hardware', 'Software', 'Network and internet', 'Telephony'] as $i => $name) {
            DB::table('knowledge_folders')->insert(['name' => __($name, [], $locale), 'position' => $i, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void {}
};
