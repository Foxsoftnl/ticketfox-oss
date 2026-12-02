<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kennisitems koppelen aan een wijziging (zoals bij problemen), bv. de handleiding van een nieuwe functie. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_knowledge_item', function (Blueprint $t) {
            $t->foreignId('change_id')->constrained()->cascadeOnDelete();
            $t->foreignId('knowledge_item_id')->constrained()->cascadeOnDelete();
            $t->primary(['change_id', 'knowledge_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_knowledge_item');
    }
};
