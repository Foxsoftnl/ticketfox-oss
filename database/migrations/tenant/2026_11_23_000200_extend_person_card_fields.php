<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persoonskaart compleet maken.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Bestond eerder onder een andere bestandsnaam: op bestaande omgevingen is dit al gedaan.
        if (Schema::hasColumn('persons', 'birth_name')) {
            return;
        }

        Schema::table('persons', function (Blueprint $table) {
            // Algemeen
            $table->string('birth_name')->nullable();           // geboortenaam
            $table->string('title')->nullable();                // titel (ing., dr., …)
            $table->string('salutation')->nullable();           // aanspreekvorm
            $table->string('language', 5)->default('nl');
            $table->string('fax')->nullable();
            // Details
            $table->string('cost_centre')->nullable();          // kostenplaats
            $table->string('network_login')->nullable();        // inlognaam netwerk
            $table->foreignId('manager_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->string('extra_1')->nullable();
            $table->string('extra_2')->nullable();
            // Selfserviceportaal
            $table->string('ssp_login')->nullable();
            $table->string('ssp_visibility_requests')->default('own'); // own|department|cost_centre|organisation|organisation_tree|all
            $table->string('ssp_visibility_assets')->default('own');   // own|organisation|organisation_tree
            // Rollen
            $table->boolean('is_requester')->default(true);
            $table->boolean('is_manager')->default(false);
            // Privé
            $table->string('private_street')->nullable();
            $table->string('private_postcode', 16)->nullable();
            $table->string('private_city')->nullable();
            $table->string('private_phone')->nullable();
            $table->string('private_mobile')->nullable();
            $table->string('private_email')->nullable();
            $table->date('birth_date')->nullable();
            // Contract
            $table->date('employment_start')->nullable();
            $table->date('employment_end')->nullable();
            $table->string('contract_type')->nullable();
            $table->decimal('hours_per_week', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_id');
            $table->dropColumn([
                'birth_name', 'title', 'salutation', 'language', 'fax', 'cost_centre', 'network_login', 'extra_1', 'extra_2',
                'ssp_login', 'ssp_visibility_requests', 'ssp_visibility_assets', 'is_requester', 'is_manager',
                'private_street', 'private_postcode', 'private_city', 'private_phone', 'private_mobile', 'private_email', 'birth_date',
                'employment_start', 'employment_end', 'contract_type', 'hours_per_week',
            ]);
        });
    }
};
