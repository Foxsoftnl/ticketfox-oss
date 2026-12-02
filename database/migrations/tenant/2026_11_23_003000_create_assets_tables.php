<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Asset Management ("Middelen"):
 * - asset_types   = middelsoorten met eigen sjabloon (blokken + velden), nummering en samenvatting
 * - asset_fields  = gedeelde veldbibliotheek (een veld kan in meerdere soorten gebruikt worden)
 * - assets        = middelen; veldwaarden in jsonb
 * - toewijzingen (persoon/vestiging/organisatie), relaties tussen middelen, geschiedenis, koppeling met meldingen
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_fields', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();          // veld-ID, bv. "serienummer"
            $table->string('label');
            $table->string('type');                   // text | textarea | number | lookup | date | datetime | checkbox
            $table->jsonb('options')->nullable();     // opzoeklijst-waarden
            $table->unsignedInteger('max_length')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('icon')->default('asset');
            $table->string('number_prefix')->default('');   // tokens: {YYYY} {YY} {MM}
            $table->unsignedTinyInteger('number_length')->default(4);
            $table->unsignedInteger('number_next')->default(1);
            $table->boolean('auto_number')->default(true);
            $table->jsonb('summary_fields')->default('[]'); // veld-keys voor de samenvatting
            $table->jsonb('layout')->default('[]');         // [{title, fields: [{key, required}]}]
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_type_id')->constrained()->restrictOnDelete();
            $table->string('number')->unique();              // middel-ID, bv. PC-260001
            $table->string('summary')->nullable();           // berekend uit de samenvattingsvelden
            $table->jsonb('data')->default('{}');
            $table->boolean('auto_status')->default(true);
            $table->boolean('operational')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
            $table->index(['asset_type_id', 'archived_at']);
        });

        // Toewijzingen: een middel hoort bij personen, vestigingen en/of organisaties
        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->morphs('assignable');                     // App\Models\Person | Location | Organisation
            $table->timestamps();
            $table->unique(['asset_id', 'assignable_type', 'assignable_id']);
        });

        // Relaties tussen middelen (bv. monitor "aangesloten op" PC, licentie "geïnstalleerd op" laptop)
        Schema::create('asset_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('kind')->default('related');
            $table->timestamps();
            $table->unique(['asset_id', 'related_asset_id']);
        });

        Schema::create('asset_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event');                         // created | changed | assigned | unassigned | related | unrelated | ticket
            $table->string('field')->nullable();
            $table->text('old')->nullable();
            $table->text('new')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['asset_id', 'created_at']);
        });

        // Meldingen ↔ middelen (Koppelingen → Middelen; het eerste middel staat ook in het blok "Object" van de melding)
        Schema::create('asset_ticket', function (Blueprint $table) {
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['asset_id', 'ticket_id']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete(); // "Object" op de melding
        });
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $table) => $table->dropConstrainedForeignId('asset_id'));
        foreach (['asset_ticket', 'asset_history', 'asset_relations', 'asset_assignments', 'assets', 'asset_types', 'asset_fields'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
