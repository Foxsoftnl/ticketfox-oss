<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Probleemkaart uitbreiden: Afhandeling (doorlooptijd, bestede tijd, onkosten), Beheer (begroot/te verwachten),
 * Extra informatie (afsluitcode, extern nummer), Aantekeningen, en een volledige "Bekende fout"-fase met eigen velden.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Bestond eerder onder een andere bestandsnaam: op bestaande omgevingen is dit al gedaan.
        if (Schema::hasColumn('problems', 'duration_id')) {
            return;
        }

        Schema::table('problems', function (Blueprint $t) {
            $t->foreignId('duration_id')->nullable()->after('priority_id')->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('closure_code_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->string('external_number', 100)->nullable();
            $t->unsignedInteger('time_spent_minutes')->default(0);
            $t->decimal('costs', 12, 2)->default(0);
            $t->unsignedInteger('budget_minutes')->default(0);
            $t->decimal('budget_costs', 12, 2)->default(0);
            $t->unsignedInteger('expected_minutes')->default(0);
            $t->decimal('expected_costs', 12, 2)->default(0);
            $t->text('time_notes')->nullable();
            $t->text('cost_notes')->nullable();
            $t->text('notes')->nullable();
            // Bekende fout
            $t->string('ke_subject')->nullable();
            $t->foreignId('ke_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('ke_subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('ke_cause_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('ke_impact_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('ke_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('ke_duration_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->timestamp('ke_deadline_at')->nullable();
            $t->foreignId('ke_operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('ke_operator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('ke_status_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->timestamp('ke_completed_at')->nullable();
            $t->timestamp('ke_closed_at')->nullable();
            $t->text('ke_solution')->nullable();
            $t->unsignedInteger('ke_time_spent_minutes')->default(0);
            $t->decimal('ke_costs', 12, 2)->default(0);
        });

        Schema::create('knowledge_item_problem', function (Blueprint $t) {
            $t->foreignId('knowledge_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('problem_id')->constrained()->cascadeOnDelete();
            $t->primary(['knowledge_item_id', 'problem_id']);
        });

        // Standaardwaarden in de hoofdtaal (Engelse brontekst; in een Nederlandse omgeving dezelfde namen als altijd)
        $locale = Locales::default();
        $now = now();
        $seed = function (string $list, array $items) use ($now, $locale) {
            foreach ($items as $i => [$name, $meta]) {
                DB::table('lookup_values')->insertOrIgnore(['list' => $list, 'name' => __($name, [], $locale), 'position' => $i, 'meta' => $meta ? json_encode($meta) : null, 'created_at' => $now, 'updated_at' => $now]);
            }
        };
        $seed('known_error_causes', [['Hardware', null], ['Software', null], ['Configuration', null], ['Supplier', null], ['Human error', null], ['Unknown', null]]);
        $seed('known_error_statuses', [['Registered', null], ['Being handled', null], ['Waiting for change', null], ['Solved', ['completes' => true]], ['Closed', ['closes' => true]]]);
        $seed('problem_closure_codes', [['Solved', null], ['Solved with change', null], ['Workaround is sufficient', null], ['Not reproducible', null], ['Lapsed', null]]);
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_item_problem');
        Schema::table('problems', function (Blueprint $t) {
            foreach (['duration_id', 'closure_code_id', 'ke_category_id', 'ke_subcategory_id', 'ke_cause_id', 'ke_impact_id', 'ke_manager_id', 'ke_duration_id', 'ke_operator_group_id', 'ke_operator_id', 'ke_status_id'] as $fk) {
                $t->dropConstrainedForeignId($fk);
            }
            $t->dropColumn(['external_number', 'time_spent_minutes', 'costs', 'budget_minutes', 'budget_costs', 'expected_minutes', 'expected_costs', 'time_notes', 'cost_notes', 'notes',
                'ke_subject', 'ke_deadline_at', 'ke_completed_at', 'ke_closed_at', 'ke_solution', 'ke_time_spent_minutes', 'ke_costs']);
        });
    }
};
