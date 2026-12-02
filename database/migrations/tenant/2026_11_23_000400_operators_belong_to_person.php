<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Een behandelaar valt altijd onder een persoon (1 persoon ↔ max. 1 behandelaar).
 * Bestaande behandelaars zonder persoon krijgen automatisch een persoonskaart.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('users')->whereNull('person_id')->get() as $user) {
            $parts = preg_split('/\s+/', trim($user->name), 2);
            $personId = DB::table('persons')->insertGetId([
                'first_name' => count($parts) > 1 ? $parts[0] : null,
                'last_name' => count($parts) > 1 ? $parts[1] : $parts[0],
                'email' => $user->email,
                'phone' => $user->phone ?? null,
                'type' => 'employee',
                'organisation_id' => DB::table('organisations')->where('is_own', true)->value('id'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('users')->where('id', $user->id)->update(['person_id' => $personId]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('person_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['person_id']);
        });
    }
};
