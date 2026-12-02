<?php

use App\Models\Setting;
use App\Support\Audit;
use App\Support\PortalStarterForm;
use Illuminate\Database\Migrations\Migration;

/**
 * Geen vast meldingsformulier meer in de selfserviceportal: het wordt een gewoon formulier "Melding maken" in de
 * formulierdesigner, met de velden die bij Instellingen → Selfserviceportal aan stonden.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tegels "Melding maken" blijven staan en openen voortaan dit formulier (zie PortalTile::present)
        // Inrichting door TicketFox zelf: niet in het logboek van de klant
        Audit::mute(fn () => PortalStarterForm::ensure((array) Setting::get('portal.settings', [])));
    }

    public function down(): void {}
};
