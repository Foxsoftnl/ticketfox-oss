<?php

namespace App\Support;

use App\Models\Person;
use App\Models\Setting;
use App\Resources\PersonResource;

/**
 * Instellingen → Ondersteunende bestanden → Personen:
 * velden op de persoonskaart (zichtbaar/verplicht), namen van de vrije velden, tabbladen,
 * standaardwaarden voor nieuwe personen en controles (uniek e-mailadres).
 * Opgeslagen in de setting "persons.settings" (samen met number_label).
 */
class PersonSettings
{
    /** Velden die je kunt verbergen of verplicht maken (achternaam en nummer liggen vast). @return array<string, string> */
    public static function catalog(): array
    {
        $g = self::get();

        return [
            'first_name' => __('First name'),
            'initials' => __('Initials'),
            'name_prefix' => __('Name prefix'),
            'birth_name' => __('Birth name'),
            'title' => __('Title'),
            'phone' => __('Phone'),
            'mobile' => __('Mobile number'),
            'fax' => __('Fax number'),
            'email' => __('Email'),
            'job_title' => __('Job title'),
            'department' => __('Department'),
            'cost_centre' => __('Cost centre'),
            'network_login' => __('Network login'),
            'manager_id' => __('Manager'),
            'attention_id' => __('Attention'),
            'extra_1' => $g['extra_1_label'] ?: __('Extra 1'),
            'extra_2' => $g['extra_2_label'] ?: __('Extra 2'),
            'organisation_id' => __('Organisation'),
            'location_id' => __('Site'),
        ];
    }

    public static function defaults(): array
    {
        return [
            'fields' => [],
            'extra_1_label' => '',
            'extra_2_label' => '',
            'show_private' => true,
            'show_contract' => true,
            'email_unique' => false,
            'default_type' => '',
            'default_language' => 'nl',
            'default_ssp_access' => false,
            'default_ssp_requests' => 'own',
            'default_ssp_assets' => 'own',
            'default_is_requester' => true,
        ];
    }

    public static function get(): array
    {
        return array_replace(self::defaults(), array_intersect_key((array) Setting::get('persons.settings', []), self::defaults()));
    }

    /** @return array<string, array{visible: bool, required: bool}> */
    public static function fields(): array
    {
        $saved = (array) (self::get()['fields'] ?? []);
        $out = [];
        foreach (array_keys(self::catalog()) as $k) {
            $visible = (bool) ($saved[$k]['visible'] ?? true);
            // Een verborgen veld kan niet verplicht zijn
            $out[$k] = ['visible' => $visible, 'required' => $visible && (bool) ($saved[$k]['required'] ?? false)];
        }

        return $out;
    }

    /** Standaardsoort voor nieuwe personen (leeg = volgens het type omgeving). */
    public static function defaultType(): string
    {
        $t = self::get()['default_type'];

        return isset(Person::TYPES[$t]) ? $t : Terminology::defaultPersonType();
    }

    /** Waarden voor een nieuwe persoonskaart. */
    public static function newPersonDefaults(): array
    {
        $g = self::get();

        return [
            'type' => self::defaultType(),
            'language' => isset(PersonResource::LANGUAGES[$g['default_language']]) ? $g['default_language'] : 'nl',
            'ssp_access' => (bool) $g['default_ssp_access'],
            'ssp_visibility_requests' => isset(PersonResource::SSP_REQUESTS[$g['default_ssp_requests']]) ? $g['default_ssp_requests'] : 'own',
            'ssp_visibility_assets' => isset(PersonResource::SSP_ASSETS[$g['default_ssp_assets']]) ? $g['default_ssp_assets'] : 'own',
            'is_requester' => (bool) $g['default_is_requester'],
        ];
    }
}
