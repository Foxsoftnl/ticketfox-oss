<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Actiebeheer: e-mailacties (sjablonen) en gebeurtenissen (triggers met voorwaarden). */
    public function up(): void
    {
        Schema::create('mail_actions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->jsonb('lines')->default('[1,2]');        // eerstelijns / tweedelijns
            $table->boolean('active')->default(true);
            $table->boolean('manual')->default(false);       // beschikbaar in "Mail naar …" op de melding
            $table->string('from_address')->nullable();
            $table->string('to')->default('[E-mail_aanmelder]');
            $table->string('cc')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->text('description')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('action_events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->jsonb('lines')->default('[1,2]');
            $table->boolean('active')->default(true);
            $table->string('trigger', 20);                    // created / updated / date
            $table->string('match', 3)->default('all');      // all (EN) / any (OF)
            $table->jsonb('conditions')->default('[]');      // [{field, op, value}]
            $table->string('date_field', 30)->nullable();    // completed_at / deadline_at / created_at / closed_at
            $table->integer('date_offset')->default(0);      // dagen erna (negatief = ervoor)
            $table->text('description')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('action_event_mail_action', function (Blueprint $table) {
            $table->foreignId('action_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mail_action_id')->constrained()->cascadeOnDelete();
            $table->primary(['action_event_id', 'mail_action_id']);
        });

        // Kaartdatum-gebeurtenissen maar één keer per melding uitvoeren
        Schema::create('action_event_runs', function (Blueprint $table) {
            $table->foreignId('action_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->timestamp('ran_at')->useCurrent();
            $table->primary(['action_event_id', 'ticket_id']);
        });

        // Verstuurde mail bij een melding (Bijlagen → E-mailberichten)
        Schema::create('ticket_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 3)->default('out'); // out / in
            $table->string('from')->nullable();
            $table->text('to');
            $table->text('cc')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->foreignId('mail_action_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('sent');  // sent / blocked / failed
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ticket_emails', 'action_event_runs', 'action_event_mail_action', 'action_events', 'mail_actions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
