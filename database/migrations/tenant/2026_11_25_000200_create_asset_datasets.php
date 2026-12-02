<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datasets: een tabelblok op de assetkaart met eigen kolommen (bv. geïnstalleerde software,
 * uitbreidingen). Een dataset kan in meerdere sjablonen staan; de regels staan per middel in data['@ds:<id>'].
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_datasets', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->json('columns');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_datasets');
    }
};
