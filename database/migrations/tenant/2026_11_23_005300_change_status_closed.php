<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Status "Afgesloten" (betekent gesloten) voor wijzigingen: wordt gezet bij sluiten, bij heropenen weer teruggezet. */
return new class extends Migration
{
    public function up(): void
    {
        // In de hoofdtaal (Engelse brontekst; Nederlands: "Afgesloten")
        DB::table('lookup_values')->insertOrIgnore(['list' => 'change_statuses', 'name' => __('Finalised', [], Locales::default()), 'position' => 99,
            'meta' => json_encode(['closes' => true]), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('lookup_values')->where('list', 'change_statuses')->where('name', __('Finalised', [], Locales::default()))->delete();
    }
};
