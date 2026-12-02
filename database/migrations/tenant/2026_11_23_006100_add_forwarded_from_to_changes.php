<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Doorgezette wijziging onthoudt waar hij vandaan kwam (om terug te kunnen zetten). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('changes', function (Blueprint $t) {
            $t->foreignId('forwarded_from_group_id')->nullable()->constrained('operator_groups')->nullOnDelete();
            $t->foreignId('forwarded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('forwarded_at')->nullable();
            $t->text('forward_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('changes', function (Blueprint $t) {
            $t->dropConstrainedForeignId('forwarded_from_group_id');
            $t->dropConstrainedForeignId('forwarded_by');
            $t->dropColumn(['forwarded_at', 'forward_reason']);
        });
    }
};
