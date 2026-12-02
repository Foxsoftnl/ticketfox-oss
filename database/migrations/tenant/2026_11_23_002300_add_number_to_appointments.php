<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Afspraaknummer: AP + jaar + maand + volgnummer per maand (AP2611 0001). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->string('number')->nullable()->unique());

        foreach (DB::table('appointments')->orderBy('id')->get() as $a) {
            $at = Carbon::parse($a->created_at ?? now());
            $scope = 'ap'.$at->format('Ym');
            $last = DB::selectOne('INSERT INTO ticket_sequences (scope, last) VALUES (?, 1) ON CONFLICT (scope) DO UPDATE SET last = ticket_sequences.last + 1 RETURNING last', [$scope])->last;
            DB::table('appointments')->where('id', $a->id)->update(['number' => 'AP'.$at->format('ym').' '.str_pad((string) $last, 4, '0', STR_PAD_LEFT)]);
        }
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn('number'));
    }
};
