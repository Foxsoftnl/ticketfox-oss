<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Locaties (ruimtes) binnen een vestiging (Huisvestingsbeheer). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete(); // vestiging
            $table->string('name');                 // bv. "A2.05"
            $table->string('description')->nullable();
            $table->string('building')->nullable(); // gebouw
            $table->string('floor')->nullable();    // verdieping
            $table->string('room_type')->nullable(); // soort ruimte
            $table->unsignedInteger('capacity')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['location_id', 'name']);
        });

        Schema::table('asset_assignments', fn (Blueprint $table) => $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete());

        // Bestaande vrije-tekst-ruimtes omzetten naar locatiekaarten
        foreach (DB::table('asset_assignments')->whereNotNull('room')->where('assignable_type', 'App\\Models\\Location')->get() as $a) {
            $roomId = DB::table('rooms')->where('location_id', $a->assignable_id)->where('name', $a->room)->value('id')
                ?? DB::table('rooms')->insertGetId(['location_id' => $a->assignable_id, 'name' => $a->room, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('asset_assignments')->where('id', $a->id)->update(['room_id' => $roomId]);
        }
    }

    public function down(): void
    {
        Schema::table('asset_assignments', fn (Blueprint $table) => $table->dropConstrainedForeignId('room_id'));
        Schema::dropIfExists('rooms');
    }
};
