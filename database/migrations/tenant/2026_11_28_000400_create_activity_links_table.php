<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Koppelingen van een wijzigingsactiviteit: meldingen, problemen, wijzigingen, kennisitems en personen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('change_activity_id')->constrained()->cascadeOnDelete();
            $table->morphs('linkable');
            $table->timestamp('created_at')->nullable();
            $table->unique(['change_activity_id', 'linkable_type', 'linkable_id'], 'activity_links_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_links');
    }
};
