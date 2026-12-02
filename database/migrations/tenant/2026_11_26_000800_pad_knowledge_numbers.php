<?php

use App\Models\KnowledgeItem;
use Illuminate\Database\Migrations\Migration;

/** Kennisitemnummers aanvullen tot het ingestelde aantal cijfers (Foxsoft ging van 4 naar 6: "KI 0012" → "KI 000012"). */
return new class extends Migration
{
    public function up(): void
    {
        KnowledgeItem::padNumbers();
    }

    public function down(): void {}
};
