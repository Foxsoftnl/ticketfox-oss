<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Melding → Koppelingen → Personen (betrokkenen naast de aanmelder). */
    public function up(): void
    {
        Schema::create('person_ticket', function (Blueprint $table) {
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['ticket_id', 'person_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('person_ticket');
    }
};
