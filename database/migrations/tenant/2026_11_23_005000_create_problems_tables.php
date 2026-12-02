<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Probleembeheer: problemen met oorzaak, workaround, oplossing en "bekende fout",
 * gekoppelde meldingen, en een gedeelde tijdlijn (card_actions) voor problemen/wijzigingen/activiteiten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_actions', function (Blueprint $t) {
            $t->id();
            $t->morphs('subject');
            $t->string('type', 10)->default('action'); // action / system
            $t->text('body');
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('problems', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->string('subject');
            $t->text('description')->nullable();
            $t->foreignId('problem_type_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('impact_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('urgency_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('priority_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('status_id')->nullable()->constrained('lookup_values')->nullOnDelete();
            $t->foreignId('operator_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $t->timestamp('deadline_at')->nullable();
            $t->text('cause')->nullable();
            $t->text('workaround')->nullable();
            $t->text('solution')->nullable();
            $t->boolean('known_error')->default(false);
            $t->timestamp('known_error_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::table('tickets', fn (Blueprint $t) => $t->foreignId('problem_id')->nullable()->after('major_ticket_id')->constrained('problems')->nullOnDelete());

        // Standaardwaarden in de hoofdtaal (Engelse brontekst; in een Nederlandse omgeving dezelfde namen als altijd)
        $locale = Locales::default();
        $now = now();
        $seed = function (string $list, array $items) use ($now, $locale) {
            foreach ($items as $i => [$name, $meta]) {
                DB::table('lookup_values')->insert(['list' => $list, 'name' => __($name, [], $locale), 'position' => $i, 'meta' => $meta ? json_encode($meta) : null, 'created_at' => $now, 'updated_at' => $now]);
            }
        };
        $seed('problem_types', [['Reactive (based on tickets)', null], ['Proactive', null]]);
        $seed('problem_statuses', [
            ['Registered', null], ['Under investigation', null], ['Known error', null],
            ['Waiting for change', null], ['Solved', ['completes' => true]], ['Closed', ['closes' => true]],
        ]);

        // Rechten: wie tweedelijns meldingen bewerkt, mag problemen behandelen; meldingeninstellingen → probleeminstellingen
        foreach (DB::table('permission_groups')->get(['id', 'permissions']) as $g) {
            $p = json_decode($g->permissions ?? '{}', true) ?: [];
            if (in_array('write', $p['tickets.second_line'] ?? [], true) && ! isset($p['problems.problems'])) {
                $p['problems.problems'] = array_values(array_intersect(['read', 'write', 'create', 'archive'], $p['tickets.second_line']));
            }
            if (in_array('write', $p['tickets.settings'] ?? [], true) && ! isset($p['problems.settings'])) {
                $p['problems.settings'] = ['read', 'write'];
            }
            ksort($p);
            DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($p)]);
        }
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $t) => $t->dropConstrainedForeignId('problem_id'));
        Schema::dropIfExists('problems');
        Schema::dropIfExists('card_actions');
        DB::table('lookup_values')->whereIn('list', ['problem_types', 'problem_statuses'])->delete();
    }
};
