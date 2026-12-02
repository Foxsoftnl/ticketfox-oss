<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kennissysteem: mappen, kennisitems (KI 0001), koppeling aan meldingen, weergaven en feedback. */
    public function up(): void
    {
        Schema::create('knowledge_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('knowledge_folders')->nullOnDelete();
            $table->string('name');
            $table->integer('position')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('knowledge_items', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('title');
            $table->foreignId('folder_id')->nullable()->constrained('knowledge_folders')->nullOnDelete();
            $table->text('description')->nullable();     // korte omschrijving (probleem/vraag)
            $table->text('content')->nullable();         // inhoud (oplossing)
            $table->text('operator_note')->nullable();   // toelichting voor behandelaars (nooit in SSP)
            $table->text('keywords')->nullable();        // steekwoorden, komma-gescheiden
            $table->string('status', 20)->default('in_use'); // concept / in_use / obsolete
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ssp', 20)->default('hidden');    // hidden / visible / period
            $table->date('ssp_from')->nullable();
            $table->date('ssp_until')->nullable();
            $table->unsignedInteger('helpful')->default(0);
            $table->unsignedInteger('not_helpful')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        // Volledige tekst (Nederlands): titel en steekwoorden wegen het zwaarst
        DB::statement("ALTER TABLE knowledge_items ADD COLUMN search tsvector GENERATED ALWAYS AS (
            setweight(to_tsvector('dutch', coalesce(title, '')), 'A') ||
            setweight(to_tsvector('dutch', coalesce(keywords, '')), 'A') ||
            setweight(to_tsvector('dutch', regexp_replace(coalesce(description, ''), '<[^>]+>', ' ', 'g')), 'B') ||
            setweight(to_tsvector('dutch', regexp_replace(coalesce(content, ''), '<[^>]+>', ' ', 'g')), 'C')
        ) STORED");
        DB::statement('CREATE INDEX knowledge_items_search_idx ON knowledge_items USING gin(search)');

        Schema::create('knowledge_item_ticket', function (Blueprint $table) {
            $table->foreignId('knowledge_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['knowledge_item_id', 'ticket_id']);
        });

        Schema::create('knowledge_item_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knowledge_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('viewed_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['knowledge_item_views', 'knowledge_item_ticket', 'knowledge_items', 'knowledge_folders'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
