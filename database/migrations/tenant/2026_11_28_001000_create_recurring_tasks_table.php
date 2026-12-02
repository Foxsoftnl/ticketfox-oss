<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Periodieke taken: op een schema automatisch een gewone melding aanmaken (bv. elke maand "Proxmox-updates draaien").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('active')->default(true);
            // Sjabloon van de melding
            $table->unsignedTinyInteger('line')->default(1);
            $table->string('subject', 200);
            $table->text('request')->nullable();
            $table->foreignId('caller_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->foreignId('ticket_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('impact_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('urgency_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->unsignedSmallInteger('deadline_days')->nullable();
            // Schema
            $table->string('frequency', 20)->default('monthly'); // daily | weekly | monthly | quarterly | yearly
            $table->jsonb('weekdays')->nullable(); // wekelijks: [1..7] (ma = 1)
            $table->string('month_mode', 10)->default('day'); // day = vaste dag, weekday = bv. eerste maandag
            $table->unsignedTinyInteger('month_day')->default(1); // 1-31 (31 in korte maanden = laatste dag)
            $table->smallInteger('month_week')->default(1); // 1-4, of -1 = laatste
            $table->unsignedTinyInteger('month_weekday')->default(1); // 1-7 (ma = 1)
            $table->string('time', 5)->default('08:00');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamp('last_run_at')->nullable();
            $table->foreignId('archive_reason_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('recurring_task_id')->nullable()->constrained('recurring_tasks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recurring_task_id');
        });
        Schema::dropIfExists('recurring_tasks');
    }
};
