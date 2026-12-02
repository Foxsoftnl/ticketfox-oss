<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indelingen van de selfserviceportal: naast de live indeling kun je er een voorbereiden (bv. voor de
 * lancering van een nieuwe app) en die later live zetten. De live indeling zelf staat in portal_tiles; een indeling
 * die niet live is bewaart haar tegels en startpagina-instellingen als JSON in `data`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_layouts', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('description', 300)->nullable();
            $t->jsonb('data')->nullable();
            $t->boolean('is_live')->default(false);
            $t->timestamp('published_at')->nullable();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::table('portal_tiles', function (Blueprint $t) {
            // Brede tegel: beslaat twee kolommen
            $t->boolean('wide')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_layouts');
        Schema::table('portal_tiles', fn (Blueprint $t) => $t->dropColumn('wide'));
    }
};
