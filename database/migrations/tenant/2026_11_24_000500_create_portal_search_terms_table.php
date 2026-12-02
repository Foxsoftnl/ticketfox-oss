<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Zoektermen in de selfserviceportal (anoniem: alleen de term en het aantal resultaten) voor het overzicht. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_search_terms', function (Blueprint $table) {
            $table->id();
            $table->string('term', 200)->index();
            $table->unsignedInteger('results')->default(0);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_search_terms');
    }
};
