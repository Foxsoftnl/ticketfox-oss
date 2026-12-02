<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contractbeheer: contracten met einddatum, opzegtermijn en verlenging. Vóór de einddatum (of opzegdatum) maakt
 * TicketFox een herinneringsmelding; "Verlengen" zet de einddatum één looptijd verder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('reference', 100)->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('organisation_id')->nullable()->constrained('organisations')->nullOnDelete();
            $table->foreignId('contact_person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedSmallInteger('renewal_months')->default(12);
            $table->unsignedSmallInteger('notice_amount')->default(0);
            $table->string('notice_unit', 10)->default('months'); // days | months
            $table->boolean('auto_renew')->default(false);
            $table->decimal('costs', 12, 2)->nullable();
            $table->string('costs_period', 10)->default('year'); // month | quarter | year | once
            $table->text('notes')->nullable();
            // Herinnering: X dagen vóór de opzegdatum (of einddatum); leeg = de standaard uit de instellingen
            $table->unsignedSmallInteger('remind_days')->nullable();
            $table->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('reminded_for')->nullable(); // einddatum waarvoor al een herinnering is gemaakt (nooit dubbel)
            $table->foreignId('archive_reason_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['archived_at', 'end_date']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('contract_id')->nullable()->constrained('contracts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contract_id');
        });
        Schema::dropIfExists('contracts');
    }
};
