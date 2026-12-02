<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Systeeminstellingen per omgeving: losse instellingen, opzoeklijsten en categorieën.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary(); // bv. "tickets.numbering"
            $table->jsonb('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Beheerbare keuzelijsten: soort melding, binnenkomst, impact, urgentie, prioriteit, doorlooptijd, status, …
        Schema::create('lookup_values', function (Blueprint $table) {
            $table->id();
            $table->string('list')->index();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->jsonb('meta')->nullable(); // bv. {"minutes": 480} of {"on_hold": true} of {"color": "#dc2626"}
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['list', 'name']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            // Standaardbehandeling: melding in deze (sub)categorie gaat naar deze bak
            $table->foreignId('first_line_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $table->foreignId('second_line_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settings_audit', function (Blueprint $table) {
            $table->id();
            $table->string('page');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('changes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings_audit');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('lookup_values');
        Schema::dropIfExists('settings');
    }
};
