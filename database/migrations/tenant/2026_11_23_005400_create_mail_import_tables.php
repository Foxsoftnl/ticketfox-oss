<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mailimport: mailboxen (IMAP) die nieuwe mail omzetten in meldingen, en antwoorden met een
 * nummer in het onderwerp (melding, wijziging W…, activiteit A…, probleem P…) als actie toevoegen. Met logboek.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->boolean('active')->default(true);
            $t->string('host');
            $t->unsignedSmallInteger('port')->default(993);
            $t->string('encryption', 8)->default('ssl'); // ssl / tls / none
            $t->boolean('validate_cert')->default(true);
            $t->string('username');
            $t->text('password')->nullable(); // versleuteld
            $t->string('folder')->default('INBOX');
            $t->string('after_import', 8)->default('move'); // move / delete / read
            $t->string('processed_folder')->default('Verwerkt');
            // Standaardwaarden voor nieuwe meldingen
            $t->unsignedTinyInteger('line')->default(1);
            $t->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('ticket_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('entry_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('impact_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('urgency_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->boolean('known_senders_only')->default(false);
            $t->boolean('reopen_completed')->default(true);
            $t->timestamp('last_run_at')->nullable();
            $t->text('last_error')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('mail_import_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mail_account_id')->constrained()->cascadeOnDelete();
            $t->string('message_id', 500)->nullable()->index();
            $t->string('from')->nullable();
            $t->string('subject', 500)->nullable();
            $t->string('result', 12); // created / appended / ignored / error
            $t->string('target')->nullable(); // bv. "Melding 26 11 23 012"
            $t->string('target_url')->nullable();
            $t->text('note')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        // Soort binnenkomst "E-mail" bestaat in de standaardlijst; zo niet, aanmaken
        if (! DB::table('lookup_values')->where('list', 'entry_types')->whereRaw('lower(name) = ?', ['e-mail'])->exists()) {
            DB::table('lookup_values')->insert(['list' => 'entry_types', 'name' => 'E-mail', 'position' => 2, 'created_at' => now(), 'updated_at' => now()]);
        }

        // Recht: mailimport beheren (wie de omgeving beheert)
        foreach (DB::table('permission_groups')->get(['id', 'permissions']) as $g) {
            $p = json_decode($g->permissions ?? '{}', true) ?: [];
            if (in_array('write', $p['admin.settings'] ?? [], true)) {
                $p['admin.mail_import'] ??= ['read', 'write', 'create', 'archive', 'delete'];
                ksort($p);
                DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($p)]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_import_logs');
        Schema::dropIfExists('mail_accounts');
    }
};
