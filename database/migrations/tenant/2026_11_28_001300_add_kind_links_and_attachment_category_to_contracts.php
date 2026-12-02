<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contracten: soort contract en soort bijlage als opzoeklijst (door de klant uit te breiden), koppelingen met
 * meldingen, wijzigingen, problemen en personen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->foreignId('contract_type_id')->nullable()->after('reference')->constrained('lookup_values')->nullOnDelete();
        });

        Schema::create('contract_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->morphs('linkable');
            $table->timestamp('created_at')->nullable();
            $table->unique(['contract_id', 'linkable_type', 'linkable_id']);
        });

        Schema::table('attachments', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained('lookup_values')->nullOnDelete();
        });

        // Standaardwaarden van de nieuwe opzoeklijsten (alleen als de lijst nog leeg is)
        // Standaardwaarden in de hoofdtaal (Engelse brontekst; in een Nederlandse omgeving dezelfde namen als altijd)
        $locale = Locales::default();
        $seed = function (string $list, array $items) use ($locale) {
            if (DB::table('lookup_values')->where('list', $list)->exists()) {
                return;
            }
            foreach ($items as $i => [$name, $meta]) {
                DB::table('lookup_values')->insert(['list' => $list, 'name' => __($name, [], $locale), 'position' => $i, 'meta' => $meta ? json_encode($meta) : null,
                    'created_at' => now(), 'updated_at' => now()]);
            }
        };
        $seed('contract_types', [['Purchase', null], ['Sale', ['sale' => true]]]);
        $seed('contract_attachment_types', [['Contract', null], ['Invoice', null], ['Other', null]]);
        // Bestaande contracten: inkoop
        DB::table('contracts')->whereNull('contract_type_id')->update(['contract_type_id' => DB::table('lookup_values')->where('list', 'contract_types')->orderBy('position')->value('id')]);

        // Bestaande herinneringsmeldingen ook als koppeling (tabblad Koppelingen op het contract)
        DB::statement("insert into contract_links (contract_id, linkable_type, linkable_id, created_at)
            select contract_id, 'App\\Models\\Ticket', id, created_at from tickets where contract_id is not null on conflict do nothing");
    }

    public function down(): void
    {
        Schema::table('attachments', fn (Blueprint $table) => $table->dropConstrainedForeignId('category_id'));
        Schema::dropIfExists('contract_links');
        Schema::table('contracts', fn (Blueprint $table) => $table->dropConstrainedForeignId('contract_type_id'));
        DB::table('lookup_values')->whereIn('list', ['contract_types', 'contract_attachment_types'])->delete();
    }
};
