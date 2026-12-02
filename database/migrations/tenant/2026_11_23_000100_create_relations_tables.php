<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stap 1 – Relaties & bakken: organisaties, vestigingen, personen, behandelaars(groepen), rechtengroepen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('number')->nullable()->index(); // debiteuren-/klantnummer
            $table->foreignId('parent_id')->nullable()->constrained('organisations')->nullOnDelete();
            $table->boolean('is_own')->default(false); // eigen organisatie
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('street')->nullable();
            $table->string('postcode', 16)->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('street')->nullable();
            $table->string('postcode', 16)->nullable();
            $table->string('city')->nullable();
            $table->string('phone')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('persons', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('customer'); // employee | customer | contact
            $table->string('first_name')->nullable();
            $table->string('name_prefix')->nullable(); // tussenvoegsel
            $table->string('last_name');
            $table->string('initials')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('number')->nullable()->index(); // personeels-/klantnummer
            $table->string('job_title')->nullable();
            $table->string('department')->nullable();
            $table->foreignId('organisation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('ssp_access')->default(false);
            $table->text('notes')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable();
            $table->boolean('is_admin')->default(false); // applicatiebeheerder: alle rechten
            $table->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->index();
        });

        Schema::create('operator_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('organisation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->jsonb('tasks')->nullable(); // ["first_line","second_line","planning",…]
            $table->text('notes')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('operator_group_user', function (Blueprint $table) {
            $table->foreignId('operator_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['operator_group_id', 'user_id']);
        });

        Schema::create('permission_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->jsonb('permissions')->nullable(); // {"relations.persons": ["read","write",…], …}
            $table->text('notes')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('operator_group_permission_group', function (Blueprint $table) {
            $table->foreignId('operator_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_group_id')->constrained()->cascadeOnDelete();
            $table->primary(['operator_group_id', 'permission_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operator_group_permission_group');
        Schema::dropIfExists('permission_groups');
        Schema::dropIfExists('operator_group_user');
        Schema::dropIfExists('operator_groups');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('person_id');
            $table->dropColumn(['phone', 'is_admin', 'archived_at']);
        });
        Schema::dropIfExists('persons');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('organisations');
    }
};
