<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stap 2 – Meldingen (incidentbeheer).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_sequences', function (Blueprint $table) {
            $table->string('scope')->primary(); // bv. "20261123" (dagelijks), "202611", "2026", "all"
            $table->unsignedBigInteger('last')->default(0);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->unsignedTinyInteger('line')->default(1); // 1 = eerstelijns, 2 = tweedelijns

            // Aanmelder
            $table->foreignId('caller_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->string('caller_name')->nullable();   // niet-geregistreerde aanmelder
            $table->string('caller_email')->nullable();
            $table->string('caller_phone')->nullable();
            $table->foreignId('caller_organisation_id')->nullable()->constrained('organisations')->nullOnDelete();
            $table->foreignId('caller_location_id')->nullable()->constrained('locations')->nullOnDelete();

            // Details
            $table->string('subject');
            $table->foreignId('ticket_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('entry_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('external_number')->nullable();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete(); // betreft locatie

            // Planning
            $table->foreignId('impact_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('urgency_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('priority_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('duration_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->timestamp('deadline_at')->nullable()->index();

            // Afhandeling
            $table->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('status_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->boolean('on_hold')->default(false);
            $table->timestamp('on_hold_since')->nullable();
            $table->unsignedInteger('on_hold_minutes')->default(0);
            $table->timestamp('completed_at')->nullable()->index(); // gereed
            $table->timestamp('closed_at')->nullable()->index();    // afgemeld
            $table->foreignId('closure_code_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->unsignedInteger('time_spent_minutes')->default(0);

            // Escalatie / major
            $table->timestamp('escalated_at')->nullable();
            $table->string('escalation_reason')->nullable();
            $table->boolean('is_major')->default(false);
            $table->foreignId('major_ticket_id')->nullable()->constrained('tickets')->nullOnDelete();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();

            $table->index(['line', 'completed_at']);
            $table->index(['operator_group_id', 'completed_at']);
            $table->index(['operator_id', 'completed_at']);
        });

        // Tijdlijn: verzoek, acties, interne notities, systeemgebeurtenissen
        Schema::create('ticket_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // request | action | system
            $table->text('body');
            $table->boolean('visible_to_caller')->default(true);
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('author_person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->unsignedInteger('time_spent_minutes')->default(0);
            $table->timestamps();
            $table->index(['ticket_id', 'created_at']);
        });

        // Wijzigingslog per melding (tab Geschiedenis)
        Schema::create('ticket_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('field');
            $table->text('old')->nullable();
            $table->text('new')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('ticket_bookmarks', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'ticket_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_bookmarks');
        Schema::dropIfExists('ticket_history');
        Schema::dropIfExists('ticket_actions');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('ticket_sequences');
    }
};
