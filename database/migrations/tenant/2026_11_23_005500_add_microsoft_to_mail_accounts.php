<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mailimport via Microsoft 365 (Graph API, app-registratie met client credentials) naast IMAP. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mail_accounts', function (Blueprint $t) {
            $t->string('provider', 10)->default('imap')->after('active'); // imap / microsoft
            $t->string('ms_tenant_id', 100)->nullable();
            $t->string('ms_client_id', 100)->nullable();
            $t->text('ms_client_secret')->nullable(); // versleuteld
            $t->string('mailbox')->nullable(); // mailadres van de gedeelde mailbox
        });
        Schema::table('mail_accounts', function (Blueprint $t) {
            $t->string('host')->nullable()->change();
            $t->string('username')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('mail_accounts', fn (Blueprint $t) => $t->dropColumn(['provider', 'ms_tenant_id', 'ms_client_id', 'ms_client_secret', 'mailbox']));
    }
};
