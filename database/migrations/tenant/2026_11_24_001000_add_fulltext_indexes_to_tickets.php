<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Volledige tekst zoeken in meldingen ("Melding zoeken"): korte omschrijving/aanmelder/extern nummer en de tekst van alle acties. */
    public function up(): void
    {
        DB::statement("CREATE INDEX IF NOT EXISTS tickets_fulltext_idx ON tickets USING gin (to_tsvector('dutch', coalesce(subject, '') || ' ' || coalesce(caller_name, '') || ' ' || coalesce(external_number, '')))");
        DB::statement("CREATE INDEX IF NOT EXISTS ticket_actions_fulltext_idx ON ticket_actions USING gin (to_tsvector('dutch', regexp_replace(coalesce(body, ''), '<[^>]+>', ' ', 'g')))");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS tickets_fulltext_idx');
        DB::statement('DROP INDEX IF EXISTS ticket_actions_fulltext_idx');
    }
};
