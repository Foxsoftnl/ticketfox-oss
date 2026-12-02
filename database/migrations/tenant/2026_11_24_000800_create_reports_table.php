<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Opgeslagen rapporten (eigen of gedeeld): "Mijn rapporten". De definitie is de rapportinstelling (bron, meting, groepering, filters). */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            $table->string('source', 30);
            $table->jsonb('definition');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('shared')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
