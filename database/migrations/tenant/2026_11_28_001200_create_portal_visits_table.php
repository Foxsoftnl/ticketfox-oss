<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gebruik van de selfserviceportal: per persoon, per dag en per soort pagina één regel met het aantal weergaven.
 * Geen IP-adres of browsergegevens; alleen geaggregeerd te zien in Rapportages. Bewaartermijn: Verantwoord datagebruik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_visits', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('organisation_id')->nullable()->constrained('organisations')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('page', 20); // start | knowledge | service | tickets | search | assets | disruptions
            $table->unsignedInteger('views')->default(1);
            $table->unique(['date', 'person_id', 'page']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_visits');
    }
};
