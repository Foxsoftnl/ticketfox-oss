<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Standaardoplossingen (standaardantwoorden): per categorie/subcategorie, vullen velden van de melding in. */
    public function up(): void
    {
        Schema::create('standard_solutions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->jsonb('lines')->default('[1,2]');
            $table->jsonb('fields')->default('{}');   // alleen ingevulde velden worden toegepast
            $table->text('request')->nullable();       // verzoek (html), bij een nieuwe melding
            $table->text('action')->nullable();        // actie (html)
            $table->boolean('action_internal')->default(false);
            $table->unsignedInteger('used')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standard_solutions');
    }
};
