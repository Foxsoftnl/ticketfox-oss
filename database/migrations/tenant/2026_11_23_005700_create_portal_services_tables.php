<?php

use App\Support\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Selfserviceportal: diensten (tegels) met formulieren. Een formulier maakt een melding (1e/2e lijn) of een eenvoudige
 * wijziging, of verwijst naar een externe link. Optioneel eerst akkoord van de manager van de aanvrager (goedkeuringen).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_services', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('icon', 40)->default('ticket');
            $t->string('keywords')->nullable();
            $t->unsignedInteger('position')->default(0);
            $t->boolean('active')->default(true);
            $t->jsonb('organisation_ids')->nullable(); // null = iedereen
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('portal_forms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('portal_service_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->text('intro')->nullable();
            $t->unsignedInteger('position')->default(0);
            $t->boolean('active')->default(true);
            $t->string('result', 12)->default('ticket1'); // ticket1 / ticket2 / change / link
            $t->string('link_url')->nullable();
            $t->jsonb('fields')->nullable(); // [{key,type,label,required,help,options,maps_to}]
            $t->jsonb('defaults')->nullable(); // kaartwaarden: ticket_type_id, category_id, operator_group_id, change_type_id, …
            $t->boolean('needs_approval')->default(false);
            $t->jsonb('knowledge_item_ids')->nullable(); // getoond boven het formulier ("misschien helpt dit al")
            $t->timestamps();
        });

        Schema::create('portal_approvals', function (Blueprint $t) {
            $t->id();
            $t->morphs('subject'); // melding of wijziging
            $t->foreignId('requester_id')->constrained('persons')->cascadeOnDelete();
            $t->foreignId('approver_id')->nullable()->constrained('persons')->nullOnDelete();
            $t->foreignId('portal_form_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 10)->default('pending'); // pending / approved / rejected
            $t->text('note')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
            $t->index(['approver_id', 'status']);
        });

        Schema::table('tickets', fn (Blueprint $t) => $t->foreignId('portal_form_id')->nullable()->constrained()->nullOnDelete());
        Schema::table('changes', fn (Blueprint $t) => $t->foreignId('portal_form_id')->nullable()->constrained()->nullOnDelete());

        // Status "Wacht op akkoord" (aanvragen die eerst door de manager goedgekeurd moeten worden)
        // Naam in de hoofdtaal, zoals PortalRequestService hem zoekt (Nederlands: "Wacht op akkoord")
        $waiting = __('Awaiting approval', [], Locales::default());
        foreach (['statuses' => ['on_hold' => true], 'change_statuses' => null] as $list => $meta) {
            if (! DB::table('lookup_values')->where('list', $list)->where('name', $waiting)->exists()) {
                DB::table('lookup_values')->insert(['list' => $list, 'name' => $waiting, 'position' => 50, 'meta' => $meta ? json_encode($meta) : null, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        // Rechten: wie de omgeving beheert, beheert de diensten van het portaal
        foreach (DB::table('permission_groups')->get(['id', 'permissions']) as $g) {
            $p = json_decode($g->permissions ?? '{}', true) ?: [];
            if (in_array('write', $p['admin.settings'] ?? [], true)) {
                $p['portal.services'] ??= ['read', 'write', 'create', 'archive', 'delete'];
                ksort($p);
                DB::table('permission_groups')->where('id', $g->id)->update(['permissions' => json_encode($p)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('changes', fn (Blueprint $t) => $t->dropConstrainedForeignId('portal_form_id'));
        Schema::table('tickets', fn (Blueprint $t) => $t->dropConstrainedForeignId('portal_form_id'));
        Schema::dropIfExists('portal_approvals');
        Schema::dropIfExists('portal_forms');
        Schema::dropIfExists('portal_services');
    }
};
