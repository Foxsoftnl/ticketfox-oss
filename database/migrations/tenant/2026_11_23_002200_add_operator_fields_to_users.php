<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Behandelaarskaart: taken, uurtarief en "heeft toegang". */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->jsonb('tasks')->default('[]');
            $table->decimal('hourly_rate', 8, 2)->nullable();
            $table->boolean('can_login')->default(true);
        });
        // Bestaande behandelaars: standaard eerste- en tweedelijns meldingbehandelaar
        DB::table('users')->update(['tasks' => json_encode(['first_line', 'second_line'])]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['tasks', 'hourly_rate', 'can_login']));
    }
};
