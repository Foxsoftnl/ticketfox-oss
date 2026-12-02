<?php

use App\Support\Locales;
use Foxsoft\TicketFoxCloud\Actions\WelcomeNews;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Welkomstbericht (KI 0001) bijwerken naar het huidige menu (Personen in de zijbalk, Modules → Behandelaars) en
 * zonder dubbele openingszin. Alleen als niemand het bericht zelf heeft aangepast.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Welkomstbericht bestaat alleen in TicketFox Cloud
        if (! class_exists(WelcomeNews::class)) {
            return;
        }
        // Titel van toen (Nederlands) en die in de hoofdtaal
        $locale = Locales::default();
        DB::table('knowledge_items')->whereIn('title', array_unique(['Welkom bij TicketFox!', WelcomeNews::title($locale)]))->whereNull('updated_by')
            ->where('content', 'like', '%Nieuw → Persoon%')->get(['id', 'content'])
            ->each(function ($item) use ($locale) {
                // Contactpersoon uit de oude tekst behouden
                $contact = preg_match('/contact op met (.+?)\.<\/p>/u', (string) $item->content, $m) ? $m[1] : 'Foxsoft';
                DB::table('knowledge_items')->where('id', $item->id)->update([
                    'description' => WelcomeNews::description($locale),
                    'content' => WelcomeNews::content($contact, $locale),
                ]);
            });
    }

    public function down(): void {}
};
