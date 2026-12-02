<?php

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Leveranciers en leverancierscontactpersonen (Ondersteunende bestanden): eigen kaarten,
 * te koppelen aan meldingen, problemen, wijzigingen en assets (veldsoort Leverancier).
 * Wijzigingen wezen tot nu toe naar een organisatie als leverancier; dat wordt een echte leverancier.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('specification', 255)->nullable();
            $t->string('debtor_number', 100)->nullable();      // debiteurennummer (ons nummer bij de leverancier)
            $t->string('phone', 50)->nullable();
            $t->string('fax', 50)->nullable();
            // Bezoekadres
            $t->string('country', 100)->nullable();
            $t->string('street', 150)->nullable();
            $t->string('house_number', 20)->nullable();
            $t->string('postcode', 16)->nullable();
            $t->string('city', 100)->nullable();
            // Postadres
            $t->string('postal_country', 100)->nullable();
            $t->string('postal_street', 150)->nullable();
            $t->string('postal_house_number', 20)->nullable();
            $t->string('postal_postcode', 16)->nullable();
            $t->string('postal_city', 100)->nullable();
            // Internet
            $t->string('email', 150)->nullable();
            $t->string('website', 200)->nullable();
            $t->unsignedBigInteger('main_contact_id')->nullable(); // hoofdcontactpersoon (FK hieronder)
            // Taken + wijzigingen
            $t->boolean('for_first_line')->default(true);
            $t->boolean('for_second_line')->default(true);
            $t->boolean('for_service')->default(false);
            $t->boolean('for_changes')->default(true);
            $t->text('notes')->nullable();
            $t->timestamp('archived_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('supplier_contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $t->string('last_name', 100);
            $t->string('first_name', 100)->nullable();
            $t->string('initials', 20)->nullable();
            $t->string('name_prefix', 30)->nullable();
            $t->string('title', 50)->nullable();
            $t->string('job_title', 100)->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('mobile', 50)->nullable();
            $t->string('fax', 50)->nullable();
            $t->string('email', 150)->nullable();
            $t->text('details')->nullable();                    // Diversen
            $t->text('notes')->nullable();
            $t->timestamp('archived_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::table('suppliers', fn (Blueprint $t) => $t->foreign('main_contact_id')->references('id')->on('supplier_contacts')->nullOnDelete());

        Schema::table('tickets', fn (Blueprint $t) => $t->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete());
        Schema::table('problems', fn (Blueprint $t) => $t->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete());

        // Wijziging: leverancier was een organisatie → echte leverancier (bestaande koppelingen omzetten naar een leverancier met die naam)
        $orgIds = DB::table('changes')->whereNotNull('supplier_id')->distinct()->pluck('supplier_id');
        Schema::table('changes', fn (Blueprint $t) => $t->dropForeign(['supplier_id']));
        $map = [];
        foreach (DB::table('organisations')->whereIn('id', $orgIds)->get() as $o) {
            $map[$o->id] = DB::table('suppliers')->insertGetId([
                'name' => $o->name, 'phone' => $o->phone ?? null, 'email' => $o->email ?? null, 'website' => $o->website ?? null,
                'street' => $o->street ?? null, 'postcode' => $o->postcode ?? null, 'city' => $o->city ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach ($map as $org => $sup) {
            DB::table('changes')->where('supplier_id', $org)->update(['supplier_id' => $sup]);
        }
        DB::table('changes')->whereNotNull('supplier_id')->whereNotIn('supplier_id', array_values($map) ?: [0])->update(['supplier_id' => null]);
        Schema::table('changes', fn (Blueprint $t) => $t->foreign('supplier_id')->references('id')->on('suppliers')->nullOnDelete());

        // Rechtengroep SaaS Admin: ook leveranciers
        foreach (DB::table('permission_groups')->where('name', 'SaaS Admin')->get() as $g) {
            $perms = json_decode($g->permissions ?? '{}', true) ?: [];
            $perms['relations.suppliers'] = Permissions::items()['relations.suppliers'] ?? ['read', 'write', 'create', 'archive', 'delete'];
            DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($perms)]);
        }
    }

    public function down(): void
    {
        Schema::table('changes', fn (Blueprint $t) => $t->dropForeign(['supplier_id']));
        DB::table('changes')->update(['supplier_id' => null]);
        Schema::table('changes', fn (Blueprint $t) => $t->foreign('supplier_id')->references('id')->on('organisations')->nullOnDelete());
        Schema::table('problems', fn (Blueprint $t) => $t->dropConstrainedForeignId('supplier_id'));
        Schema::table('tickets', fn (Blueprint $t) => $t->dropConstrainedForeignId('supplier_id'));
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropForeign(['main_contact_id']));
        Schema::dropIfExists('supplier_contacts');
        Schema::dropIfExists('suppliers');
    }
};
