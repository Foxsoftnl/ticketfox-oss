<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** E-mailacties en verstuurde mails: 'editor' (opgemaakte tekst in de huisstijl) of 'html' (volledig eigen HTML). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mail_actions', fn (Blueprint $t) => $t->string('format', 10)->default('editor')->after('subject'));
        Schema::table('ticket_emails', fn (Blueprint $t) => $t->string('format', 10)->default('editor')->after('subject'));
    }

    public function down(): void
    {
        Schema::table('mail_actions', fn (Blueprint $t) => $t->dropColumn('format'));
        Schema::table('ticket_emails', fn (Blueprint $t) => $t->dropColumn('format'));
    }
};
