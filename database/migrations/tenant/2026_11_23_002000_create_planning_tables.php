<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Planbord: rollen (dienst/vrij/…), dagindelingen (segmenten met rol),
 * rooster per behandelaar per dag en afspraken.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planning_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('color', 7)->default('#5b9bc4');
            $table->boolean('striped')->default(false);
            $table->string('presence')->default('present'); // present | absent
            $table->boolean('all_groups')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('day_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->jsonb('segments')->default('[]'); // [{start:"09:00", end:"17:00", role_id:1}]
            $table->boolean('all_groups')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('operator_group_planning_role', function (Blueprint $table) {
            $table->foreignId('operator_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('planning_role_id')->constrained()->cascadeOnDelete();
            $table->primary(['operator_group_id', 'planning_role_id']);
        });

        Schema::create('day_schedule_operator_group', function (Blueprint $table) {
            $table->foreignId('day_schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operator_group_id')->constrained()->cascadeOnDelete();
            $table->primary(['day_schedule_id', 'operator_group_id']);
        });

        // Rooster: per behandelaar per dag een kopie van de segmenten (dagindeling mag later wijzigen)
        Schema::create('roster_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('day_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->jsonb('segments')->default('[]');
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        foreach (['appointments', 'roster_days', 'day_schedule_operator_group', 'operator_group_planning_role', 'day_schedules', 'planning_roles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
