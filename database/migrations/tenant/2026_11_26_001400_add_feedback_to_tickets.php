<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback (klanttevredenheid): X dagen na gereedmelden een mail met 1–5 sterren; de
 * aanmelder geeft één keer per melding een beoordeling (met toelichting) via een openbare link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('feedback_requested_at')->nullable()->index();
            $table->string('feedback_token_hash', 64)->nullable()->unique();
            $table->foreignId('feedback_operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('feedback_rating')->nullable()->index();
            $table->text('feedback_comment')->nullable();
            $table->timestamp('feedback_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('feedback_operator_id');
            $table->dropColumn(['feedback_requested_at', 'feedback_token_hash', 'feedback_rating', 'feedback_comment', 'feedback_at']);
        });
    }
};
