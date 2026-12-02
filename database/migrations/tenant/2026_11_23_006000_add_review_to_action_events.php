<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Actiebeheer: "E-mail eerst tonen" — bij opslaan door een behandelaar opent de mail om aan te passen,
 * bijlagen toe te voegen en te versturen of weg te gooien. Standaard aan voor de gereedmelding.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('action_events', fn (Blueprint $t) => $t->boolean('review')->default(false));
        DB::table('action_events')->whereRaw("lower(name) like '%gereed%'")->update(['review' => true]);
    }

    public function down(): void
    {
        Schema::table('action_events', fn (Blueprint $t) => $t->dropColumn('review'));
    }
};
