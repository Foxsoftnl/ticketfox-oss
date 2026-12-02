<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Taken (Operationeel beheer): losse taken (T2611 001) en takenreeksen die op een schema taken vooruit
 * aanmaken. Afronden met Gereed / Overgeslagen / Afwijking, elk met reden. Bestede tijd per actie in de tijdlijn.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_series', function (Blueprint $t) {
            $t->id();
            $t->string('subject', 255);
            // In voorbereiding (activated_at leeg) → actief
            $t->timestamp('activated_at')->nullable();
            $t->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            // Sjabloon van de taak
            $t->text('description')->nullable();
            $t->foreignId('task_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('status_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->unsignedInteger('duration_minutes')->default(60);
            // Schema (zelfde opbouw als de vroegere periodieke taken)
            $t->string('frequency', 20)->default('monthly');
            $t->jsonb('weekdays')->nullable();
            $t->string('month_mode', 10)->default('day');
            $t->unsignedTinyInteger('month_day')->default(1);
            $t->smallInteger('month_week')->default(1);
            $t->unsignedTinyInteger('month_weekday')->default(1);
            $t->string('time', 5)->default('08:00');
            $t->date('start_date');
            $t->date('end_date')->nullable();
            // Tot en met dit moment zijn de taken aangemaakt (vooruit plannen)
            $t->timestamp('generated_until')->nullable();
            $t->foreignId('archive_reason_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->unique();
            $t->string('subject', 255);
            $t->foreignId('task_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->timestamp('start_at')->nullable()->index();
            $t->timestamp('end_at')->nullable()->index();
            $t->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('status_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->text('description')->nullable();
            // Afronden: done = Gereed, skipped = Overgeslagen, anomaly = Afwijking (elk met reden)
            $t->string('outcome', 10)->nullable()->index();
            $t->text('outcome_reason')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            // Uit een reeks: het geplande moment, uniek per reeks (nooit dubbel)
            $t->foreignId('task_series_id')->nullable()->constrained('task_series')->nullOnDelete();
            $t->timestamp('occurrence_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('archive_reason_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
            $t->unique(['task_series_id', 'occurrence_at']);
        });

        // Koppelingen van een taak of reeks (sjabloon) met meldingen en locaties; objecten gaan via asset_links
        Schema::create('task_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $t->foreignId('task_series_id')->nullable()->constrained('task_series')->cascadeOnDelete();
            $t->string('linkable_type');
            $t->unsignedBigInteger('linkable_id');
            $t->timestamp('created_at')->nullable();
            $t->index(['linkable_type', 'linkable_id']);
        });

        // Bestede tijd bij een actie in de tijdlijn (taken; zelfde venster als bij meldingen)
        Schema::table('card_actions', function (Blueprint $t) {
            $t->unsignedInteger('time_spent_minutes')->nullable();
            $t->string('time_reason', 255)->nullable();
            $t->foreignId('time_reason_id')->nullable()->constrained('lookup_values')->nullOnDelete();
        });

        // Standaardwaarden in de hoofdtaal (Engelse brontekst; in een Nederlandse omgeving dezelfde namen als altijd)
        $locale = Locales::default();
        $now = now();
        $seed = function (string $list, array $names) use ($now, $locale) {
            if (DB::table('lookup_values')->where('list', $list)->exists()) {
                return;
            }
            foreach ($names as $i => $name) {
                DB::table('lookup_values')->insert(['list' => $list, 'name' => __($name, [], $locale), 'position' => $i, 'created_at' => $now, 'updated_at' => $now]);
            }
        };
        $seed('task_types', ['Maintenance', 'Check', 'Updates', 'Backup']);
        $seed('task_statuses', ['Planned', 'Being handled', 'Waiting']);
    }

    public function down(): void
    {
        Schema::table('card_actions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('time_reason_id');
            $t->dropColumn(['time_spent_minutes', 'time_reason']);
        });
        Schema::dropIfExists('task_links');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('task_series');
        DB::table('lookup_values')->whereIn('list', ['task_types', 'task_statuses'])->delete();
    }
};
