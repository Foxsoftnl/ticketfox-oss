<?php

use App\Actions\Tenants\SeedActionDefaults;
use App\Models\MailAction;
use App\Support\Audit;
use Illuminate\Database\Migrations\Migration;

/** Mailsjabloon "Mail → Behandelaar" (puntjes naast Behandelaar opent de mail in TicketFox, niet in Outlook). */
return new class extends Migration
{
    public function up(): void
    {
        // Alleen bij omgevingen die al mailsjablonen hebben (een lege nieuwe omgeving krijgt hem bij het inrichten)
        if (MailAction::query()->exists() && ! MailAction::query()->where('manual', true)->where('to', 'like', '%[E-mail_behandelaar]%')->exists()) {
            Audit::mute(fn () => MailAction::create(SeedActionDefaults::operatorTemplate()));
        }
    }

    public function down(): void {}
};
