<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Blokrooster per behandelaar: cyclus van N weken die zich herhaalt (uitzonderingen blijven per dag in roster_days). */
    public function up(): void
    {
        Schema::create('roster_patterns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weeks')->default(4);
            $table->date('start_date');          // maandag van week 1
            $table->jsonb('days')->default('{}'); // {"1-1": day_schedule_id, ...} = week-weekdag (1=ma)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roster_patterns');
    }
};
