<?php

use App\Models\AssetType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kaartindeling: kolomverhouding + Algemeen/widgets als verplaatsbare items in de layout. */
    public function up(): void
    {
        Schema::table('asset_types', function (Blueprint $table) {
            $table->string('layout_columns', 20)->default('equal');
        });

        foreach (DB::table('asset_types')->get(['id', 'layout']) as $row) {
            $layout = AssetType::normalizeLayout(json_decode($row->layout ?? '[]', true) ?: []);
            DB::table('asset_types')->where('id', $row->id)->update(['layout' => json_encode($layout)]);
        }
    }

    public function down(): void
    {
        Schema::table('asset_types', function (Blueprint $table) {
            $table->dropColumn('layout_columns');
        });
    }
};
