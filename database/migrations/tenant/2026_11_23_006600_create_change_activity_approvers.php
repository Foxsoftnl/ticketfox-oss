<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Autorisatie door meerdere mensen (bv. CAB: 12 mensen moeten akkoord geven): behandelaars beslissen op de kaart,
 * personen via de selfserviceportal. Iedereen moet akkoord zijn, of één akkoord is genoeg.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_activity_approvers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('change_activity_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $t->string('status', 10)->default('pending'); // pending / approved / rejected
            $t->text('note')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
        Schema::table('change_activities', fn (Blueprint $t) => $t->string('approval_mode', 5)->default('all')); // all / any

        // Bestaande "Akkoord via SSP" (één persoon) → goedkeurder
        foreach (DB::table('change_activities')->whereNotNull('approver_person_id')->get() as $a) {
            $pa = DB::table('portal_approvals')->where('subject_type', 'App\\Models\\ChangeActivity')->where('subject_id', $a->id)->where('status', '!=', 'cancelled')->orderByDesc('id')->first();
            DB::table('change_activity_approvers')->insert(['change_activity_id' => $a->id, 'person_id' => $a->approver_person_id,
                'status' => $pa->status ?? 'pending', 'note' => $pa->note ?? null, 'decided_at' => $pa->decided_at ?? null, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('change_activity_approvers');
        Schema::table('change_activities', fn (Blueprint $t) => $t->dropColumn('approval_mode'));
    }
};
