<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Bestaande meldingen met een Object: ook onder Koppelingen → Middelen tonen. */
    public function up(): void
    {
        DB::statement('INSERT INTO asset_ticket (asset_id, ticket_id) SELECT t.asset_id, t.id FROM tickets t
            WHERE t.asset_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM asset_ticket at WHERE at.asset_id = t.asset_id AND at.ticket_id = t.id)');
    }

    public function down(): void {}
};
