<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SSP-designer: de startpagina van het portaal bestaat uit tegels die de beheerder zelf indeelt.
     * Een subpagina is ook een tegel (met eigen tegels eronder). De huidige vaste tegels en diensten worden overgezet,
     * zodat het portaal er na de migratie hetzelfde uitziet.
     */
    public function up(): void
    {
        Schema::create('portal_tiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('portal_tiles')->cascadeOnDelete();
            $t->unsignedInteger('position')->default(0);
            $t->string('type', 30);           // new_ticket, my_requests, my_assets, knowledge, service, form, knowledge_item, link, page, text
            $t->string('title', 150)->nullable();
            $t->string('subtitle', 300)->nullable();
            $t->string('icon', 30)->nullable();
            $t->unsignedBigInteger('target_id')->nullable(); // dienst, formulier of kennisitem
            $t->string('url', 500)->nullable();
            $t->boolean('new_tab')->default(false);
            $t->text('body')->nullable();     // tekst-tegel
            $t->jsonb('organisation_ids')->nullable(); // leeg = iedereen
            $t->boolean('active')->default(true);
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
            $t->index(['parent_id', 'position']);
        });

        $pos = 0;
        $now = now();
        foreach (['new_ticket', 'my_requests', 'my_assets', 'knowledge'] as $type) {
            DB::table('portal_tiles')->insert(['type' => $type, 'position' => $pos++, 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach (DB::table('portal_services')->whereNull('archived_at')->orderBy('position')->orderBy('name')->pluck('id') as $id) {
            DB::table('portal_tiles')->insert(['type' => 'service', 'target_id' => $id, 'position' => $pos++, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_tiles');
    }
};
