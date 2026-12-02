<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Overeenkomsten (Contractbeheer): bv. een gebruikersovereenkomst bij een leenlaptop. Sjablonen met plaatsaanduidingen,
 * overeenkomsten per persoon met assets, ondertekenen in de selfserviceportal (of op papier), en uitreiken/innemen
 * van assets.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agreement_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('body')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('archive_reason_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('agreement_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 12)->default('to_sign'); // to_sign | signed | ended
            $table->text('body')->nullable(); // vastgelegde tekst bij ondertekenen
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_name')->nullable();
            $table->text('signature')->nullable(); // getekende handtekening (afbeelding als data-URL)
            $table->string('signed_via', 10)->nullable(); // portal | paper
            $table->foreignId('signed_by_user_id')->nullable()->constrained('users')->nullOnDelete(); // bij papier: wie het registreerde
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('archive_reason_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['person_id', 'status']);
        });

        Schema::table('asset_assignments', function (Blueprint $table) {
            $table->timestamp('handed_out_at')->nullable();
            $table->foreignId('handed_out_by')->nullable()->constrained('users')->nullOnDelete();
        });

        // Standaardsjabloon (aan te passen of te vervangen)
        // In de hoofdtaal (Engelse brontekst); de {veldcodes} en [velden] zijn vaste codes en blijven zoals ze zijn
        $locale = Locales::default();
        $t = fn (string $text) => __($text, [], $locale);
        DB::table('agreement_templates')->insert(['name' => $t('Loan user agreement'), 'active' => true, 'created_at' => now(), 'updated_at' => now(),
            'body' => '<p>'.$t('The undersigned, {naam} ({organisatie}), receives on loan on {datum}:').'</p><p>{assets-lijst}</p>'
                .'<p>'.$t('I will handle the items with care, use them only for my work and return them when asked or when I leave the organisation. I will report damage or loss to the service desk immediately.').'</p>']);

        // Actiebeheer: mail aan de persoon als er een overeenkomst klaarstaat (uit te zetten in Actiebeheer)
        $actionId = DB::table('mail_actions')->insertGetId(['name' => $t('Sign agreement → Person'), 'lines' => json_encode([1, 2]), 'active' => true, 'manual' => false,
            'to' => '[E-mail_persoon]', 'subject' => $t('Sign agreement: [Asset_ID]'), 'format' => 'editor', 'created_at' => now(), 'updated_at' => now(),
            'body' => '<p>'.$t('Dear [Naam_persoon],').'</p><p>'.$t('An agreement is ready for you for [Asset_ID] ([Samenvatting]). Read and sign it in the self-service portal:').'</p>'
                .'<p>[Link_overeenkomst]</p><p>'.$t('Kind regards,').'<br>[Omgeving]</p>',
            'description' => $t('Sent to the person when an agreement is ready to be signed (Contract management → Agreements).')]);
        $eventId = DB::table('action_events')->insertGetId(['name' => $t('Agreement ready to sign'), 'subject' => 'asset', 'trigger' => 'agreement_to_sign',
            'lines' => json_encode([1, 2]), 'active' => true, 'match' => 'all', 'conditions' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('action_event_mail_action')->insert(['action_event_id' => $eventId, 'mail_action_id' => $actionId, 'match' => 'all', 'conditions' => json_encode([]), 'position' => 0]);
    }

    public function down(): void
    {
        $event = DB::table('action_events')->where('trigger', 'agreement_to_sign')->pluck('id');
        DB::table('action_event_mail_action')->whereIn('action_event_id', $event)->delete();
        DB::table('action_events')->whereIn('id', $event)->delete();
        DB::table('mail_actions')->whereIn('name', array_unique(['Overeenkomst ondertekenen → Persoon', __('Sign agreement → Person', [], Locales::default())]))->delete();
        Schema::table('asset_assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('handed_out_by');
            $table->dropColumn('handed_out_at');
        });
        Schema::dropIfExists('agreements');
        Schema::dropIfExists('agreement_templates');
    }
};
