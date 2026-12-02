<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Imports (CSV/Excel) via Modules → Importeren: per import een batch met wat er is aangemaakt en welke velden zijn
 * bijgewerkt (oude en nieuwe waarde), zodat de import ongedaan gemaakt kan worden.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 40);                       // personen | organisaties | vestigingen | leveranciers | assets
            $table->foreignId('asset_type_id')->nullable()->constrained('asset_types')->nullOnDelete();
            $table->string('file_name')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('options')->nullable();              // kolomtoewijzing, herkennen op, nieuw/bijwerken
            $table->string('status', 20)->default('running'); // running | done | undoing | undone
            $table->unsignedInteger('rows')->default(0);
            $table->unsignedInteger('created')->default(0);
            $table->unsignedInteger('updated')->default(0);
            $table->unsignedInteger('unchanged')->default(0);
            $table->unsignedInteger('skipped')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->json('undo_result')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('undone_at')->nullable();
            $table->foreignId('undone_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['kind', 'created_at']);
        });

        Schema::create('import_batch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row')->nullable();       // regelnummer in het bestand
            $table->string('subject_type', 40);               // personen | organisaties | … | assets
            $table->unsignedBigInteger('subject_id');
            $table->string('action', 10);                     // created | updated
            $table->json('old')->nullable();                  // veld => waarde vóór de import (alleen bij bijwerken)
            $table->json('new')->nullable();                  // veld => waarde die de import schreef
            $table->json('extra')->nullable();                // bv. toewijzingen die de import aanmaakte
            $table->string('undo', 10)->nullable();           // na ongedaan maken: deleted | archived | restored | partial | kept | missing | error
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batch_items');
        Schema::dropIfExists('import_batches');
    }
};
