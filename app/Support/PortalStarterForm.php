<?php

namespace App\Support;

use App\Models\PortalForm;
use App\Models\PortalService;
use App\Models\Setting;

/**
 * Er is geen vast meldingsformulier in de selfserviceportal: elk formulier maakt de beheerder in de formulierdesigner.
 * Om mee te beginnen krijgt elke omgeving een gewoon formulier "Melding maken" (zelf aan te passen of te verwijderen).
 * Bestaande omgevingen krijgen het met de velden die ze bij Instellingen → Selfserviceportal aan hadden staan.
 */
class PortalStarterForm
{
    /** Eigen sleutel: niet in portal.settings, zodat opslaan van andere portaalinstellingen hem niet overschrijft. */
    public const SETTING = 'portal.starter_form_id';

    /**
     * Het formulier achter "Melding maken" (tegel en links in het portaal): wat bij Selfserviceportal gekozen is,
     * anders het formulier "Melding maken" waarmee de omgeving begon. Null als dat er niet (meer) is.
     */
    public static function current(): ?PortalForm
    {
        $chosen = (int) (((array) Setting::get('portal.settings', []))['new_ticket_form_id'] ?? 0);
        foreach (array_filter([$chosen, (int) Setting::get(self::SETTING, 0)]) as $id) {
            if ($form = PortalForm::query()->where('active', true)->find($id)) {
                return $form;
            }
        }

        return null;
    }

    /**
     * Formulier "Melding maken" aanmaken (één keer) en instellen als formulier achter "Melding maken".
     *
     * @param  array<string, mixed>|null  $old  oude instellingen van het vaste formulier (null = standaard)
     */
    public static function ensure(?array $old = null): PortalForm
    {
        if ($form = self::current()) {
            return $form;
        }
        $old ??= [];
        $required = (array) ($old['required_fields'] ?? []);
        // Standaardteksten in de hoofdtaal van de organisatie (daarna gewone, zelf aan te passen gegevens)
        $locale = Locales::default();
        $tr = fn (?string $text) => $text === null ? null : __($text, [], $locale);
        $field = fn (string $key, string $type, string $label, bool $req = false, ?string $maps = null, ?string $help = null) => [
            'key' => $key, 'type' => $type, 'label' => $tr($label), 'help' => $tr($help), 'required' => $req, 'options' => null, 'maps_to' => $maps,
        ];

        $fields = [
            $field('onderwerp', 'text', 'Brief description', true, 'subject'),
            $field('omschrijving', 'textarea', 'Description', false, 'request', "What's going on, and since when?"),
        ];
        if ($old['show_categories'] ?? true) {
            $fields[] = $field('categorie', 'category', 'Category', in_array('category', $required, true));
        }
        if ($old['form_type'] ?? false) {
            $fields[] = $field('soort', 'ticket_type', 'Ticket type', in_array('type', $required, true));
        }
        if (($old['form_object'] ?? true) && Modules::enabled('assets')) {
            $fields[] = ['asset_scope' => 'own'] + $field('object', 'asset', 'Which object is it about?', in_array('object', $required, true), 'asset');
        }
        if ($old['form_phone'] ?? false) {
            $fields[] = $field('telefoon', 'phone', 'Phone number to call you back', in_array('phone', $required, true));
        }
        if ($old['allow_attachments'] ?? true) {
            $fields[] = $field('bijlagen', 'file', 'Attachments');
        }

        $name = $tr('Create ticket');
        $service = PortalService::query()->firstOrCreate(['name' => $name], [
            'description' => $tr("Something isn't working or you have a question"), 'icon' => 'ticket', 'position' => 0, 'active' => true,
        ]);
        $form = PortalForm::create([
            'portal_service_id' => $service->id, 'name' => $name, 'position' => 0, 'active' => true, 'result' => 'ticket1',
            'fields' => $fields,
            // Korte omschrijving niet voorafgaan door de naam van het formulier; vaste soort melding uit de oude instelling
            'defaults' => array_filter(['subject_prefix' => false, 'ticket_type_id' => ((int) ($old['ticket_type_id'] ?? 0)) ?: null], fn ($v) => $v !== null),
        ]);
        Setting::put(self::SETTING, $form->id);

        return $form;
    }
}
