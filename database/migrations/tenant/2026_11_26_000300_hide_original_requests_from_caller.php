<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Originele aanvraag (pdf) en originele e-mail zijn intern: niet zichtbaar voor de aanmelder in het portaal. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('attachments')->where('is_original', true)->update(['visible_to_caller' => false]);
    }

    public function down(): void {}
};
