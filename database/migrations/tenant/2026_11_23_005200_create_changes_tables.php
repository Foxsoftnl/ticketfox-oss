<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wijzigingsbeheer: eenvoudige en uitgebreide wijzigingen (W2611 001) met fasen
 * (Wijzigingsaanvraag → In uitvoering → Evaluatie → Gesloten), goedkeuring per fase (traject),
 * wijzigingsactiviteiten (A2611 001, gewoon of autorisatie) en sjablonen met vaste activiteiten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('kind', 10)->default('simple'); // simple / extended
            $t->foreignId('change_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('subject')->nullable();
            $t->text('request')->nullable();
            $t->boolean('evaluation')->default(false);
            $t->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->jsonb('activities')->nullable(); // [{subject, kind, phase, operator_group_id, operator_id, offset_days, duration_days, description}]
            $t->text('description')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('changes', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->string('kind', 10)->default('simple');
            $t->string('phase', 12)->default('request'); // request / progress / evaluation / closed / rejected
            $t->foreignId('template_id')->nullable()->constrained('change_templates')->nullOnDelete();
            $t->foreignId('caller_id')->nullable()->constrained('persons')->nullOnDelete();
            $t->string('subject');
            $t->text('request')->nullable();
            $t->foreignId('change_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->boolean('evaluation')->default(false);
            $t->string('external_number', 100)->nullable();
            $t->string('regarding', 10)->default('object'); // object / location
            $t->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $t->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $t->boolean('emergency')->default(false);
            $t->foreignId('impact_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('urgency_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('priority_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('status_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            // Eenvoudige wijziging: afhandeling
            $t->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained('organisations')->nullOnDelete();
            // Goedkeuring per fase: behandelaar(sgroep)
            $t->foreignId('approver_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            // Data (gepland / gerealiseerd)
            $t->timestamp('requested_at')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamp('planned_authorization_at')->nullable();
            $t->timestamp('authorized_at')->nullable();
            $t->timestamp('planned_start_at')->nullable();
            $t->timestamp('planned_implementation_at')->nullable();
            $t->timestamp('planned_end_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('implemented_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->unsignedInteger('time_spent_minutes')->default(0);
            $t->decimal('costs', 12, 2)->default(0);
            $t->unsignedInteger('budget_minutes')->default(0);
            $t->decimal('budget_costs', 12, 2)->default(0);
            $t->text('remarks')->nullable();
            // Impact / risico / communicatie
            $t->text('involved_internal')->nullable();
            $t->text('involved_external')->nullable();
            $t->boolean('new_application')->default(false);
            $t->text('risks')->nullable();
            $t->text('communication')->nullable();
            $t->text('fallback')->nullable();
            // Test en acceptatie
            $t->string('test_method', 150)->nullable();
            $t->string('tested_by', 150)->nullable();
            $t->text('test_notes')->nullable();
            $t->string('acceptance_method', 150)->nullable();
            $t->string('acceptant', 150)->nullable();
            $t->boolean('known_errors')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
            $t->index(['phase', 'kind']);
        });

        Schema::create('change_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('change_id')->constrained()->cascadeOnDelete();
            $t->string('number', 20)->unique();
            $t->string('subject');
            $t->text('description')->nullable();
            $t->string('kind', 14)->default('normal'); // normal / authorization
            $t->string('phase', 12)->default('progress'); // request / progress / evaluation
            $t->unsignedInteger('position')->default(0);
            $t->foreignId('depends_on_id')->nullable()->constrained('change_activities')->nullOnDelete();
            $t->timestamp('planned_start_at')->nullable();
            $t->timestamp('planned_end_at')->nullable();
            $t->boolean('fixed_planning')->default(false);
            $t->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('status_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->boolean('skipped')->default(false);
            $t->string('skip_reason')->nullable();
            $t->string('approval', 10)->nullable(); // authorization: approved / rejected
            $t->timestamp('approval_at')->nullable();
            $t->unsignedInteger('time_spent_minutes')->default(0);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['change_id', 'phase', 'position']);
        });

        Schema::create('change_phase_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('change_id')->constrained()->cascadeOnDelete();
            $t->string('from_phase', 12)->nullable();
            $t->string('to_phase', 12);
            $t->string('decision', 10)->default('approved'); // approved / rejected
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('approved_as')->nullable(); // "Behandelaar" / "Manager" / groepsnaam
            $t->text('note')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        // Koppelingen: meldingen en problemen die de wijziging oplost of door de wijziging zijn veroorzaakt
        Schema::create('change_ticket', function (Blueprint $t) {
            $t->foreignId('change_id')->constrained()->cascadeOnDelete();
            $t->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $t->string('relation', 8)->default('solves'); // solves / caused
            $t->primary(['change_id', 'ticket_id']);
        });
        Schema::create('change_problem', function (Blueprint $t) {
            $t->foreignId('change_id')->constrained()->cascadeOnDelete();
            $t->foreignId('problem_id')->constrained()->cascadeOnDelete();
            $t->string('relation', 8)->default('solves');
            $t->primary(['change_id', 'problem_id']);
        });

        // Standaardwaarden in de hoofdtaal (Engelse brontekst; in een Nederlandse omgeving dezelfde namen als altijd)
        $locale = Locales::default();
        $now = now();
        $seed = function (string $list, array $items) use ($now, $locale) {
            foreach ($items as $i => [$name, $meta]) {
                DB::table('lookup_values')->insertOrIgnore(['list' => $list, 'name' => __($name, [], $locale), 'position' => $i, 'meta' => $meta ? json_encode($meta) : null, 'created_at' => $now, 'updated_at' => $now]);
            }
        };
        $seed('change_types', [['Standard change', null], ['Normal change', null], ['Major change (CAB approval)', null]]);
        $seed('change_statuses', [['Not started', null], ['Being handled', null], ['Waiting for supplier', null], ['Planned', null], ['Carried out', null]]);
        $seed('activity_statuses', [['Not started', null], ['Being handled', null], ['Waiting', null], ['Resolved', ['completes' => true]]]);

        // Rechten (per rol): wie tweedelijns meldingen behandelt, mag wijzigingen en activiteiten behandelen;
        // wie de omgeving beheert, is wijzigingscoördinator en mag de instellingen beheren
        foreach (DB::table('permission_groups')->get(['id', 'permissions']) as $g) {
            $p = json_decode($g->permissions ?? '{}', true) ?: [];
            $second = $p['tickets.second_line'] ?? [];
            if (in_array('write', $second, true)) {
                $p['changes.changes'] ??= array_values(array_intersect(['read', 'write', 'create', 'archive'], $second));
                $p['changes.activities'] ??= ['read', 'write', 'create'];
            }
            if (in_array('write', $p['admin.settings'] ?? [], true) || in_array('write', $p['tickets.settings'] ?? [], true)) {
                $p['changes.coordinator'] ??= ['write'];
                $p['changes.settings'] ??= ['read', 'write', 'create', 'archive'];
            }
            ksort($p);
            DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($p)]);
        }
    }

    public function down(): void
    {
        foreach (['change_problem', 'change_ticket', 'change_phase_logs', 'change_activities', 'changes', 'change_templates'] as $t) {
            Schema::dropIfExists($t);
        }
        DB::table('lookup_values')->whereIn('list', ['change_types', 'change_statuses', 'activity_statuses'])->delete();
    }
};
