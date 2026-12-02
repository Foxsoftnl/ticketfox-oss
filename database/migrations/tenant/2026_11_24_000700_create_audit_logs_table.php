<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Auditlog: elke wijziging, koppeling, inlogpoging en export in de omgeving (wie, wanneer, wat, oud → nieuw).
 * Alleen toevoegen; niemand kan regels wijzigen of verwijderen (behalve het automatisch opschonen na de bewaartermijn).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('created_at', 3)->useCurrent()->index();
            // Wie: behandelaar, persoon (selfserviceportal) of systeem (mailimport, geplande taken)
            $table->string('actor_type', 20);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 200)->nullable();
            // Wat
            $table->string('event', 30)->index();
            $table->string('subject_type', 60)->nullable();
            // Tekst: niet elke kaart heeft een getal als sleutel (instellingen hebben bv. "knowledge.settings")
            $table->string('subject_id', 100)->nullable();
            $table->string('subject_label', 300)->nullable();
            $table->string('parent_type', 60)->nullable();
            $table->string('parent_id', 100)->nullable();
            $table->string('parent_label', 300)->nullable();
            /** @var list<array{f: string, o: ?string, n: ?string}> */
            $table->jsonb('changes')->nullable();
            $table->string('description', 500)->nullable();
            // Waarvandaan
            $table->string('source', 20);
            $table->string('ip', 45)->nullable();
            $table->string('url', 300)->nullable();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['parent_type', 'parent_id']);
            $table->index(['actor_type', 'actor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
