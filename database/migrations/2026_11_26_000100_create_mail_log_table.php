<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verzonden mails per server (centrale database): voor het beheerportaal (Mailserver → Verzonden mails en
 * per omgeving alleen wat via de mailserver van Foxsoft ging). Alleen gegevens van de envelop, geen inhoud.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_log', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->string('via', 20);              // platform / default (servers van Foxsoft) / smtp / microsoft (eigen server klant)
            $table->string('route')->nullable();    // leesbaar: "Mailserver van Foxsoft", "Eigen SMTP-server smtp.x.nl"
            $table->string('from')->nullable();
            $table->text('to')->nullable();
            $table->text('cc')->nullable();
            $table->string('subject', 500)->nullable();
            $table->string('status', 10)->default('sent');
            $table->text('error')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_log');
    }
};
