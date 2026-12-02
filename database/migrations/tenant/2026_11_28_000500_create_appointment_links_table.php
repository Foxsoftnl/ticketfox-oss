<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Koppelingen van een afspraak: meldingen, problemen, wijzigingen, activiteiten, kennisitems, personen en objecten. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->morphs('linkable');
            $table->timestamp('created_at')->nullable();
            $table->unique(['appointment_id', 'linkable_type', 'linkable_id'], 'appointment_links_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_links');
    }
};
