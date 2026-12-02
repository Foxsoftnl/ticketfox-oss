<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Naam van de organisatie zoals de klant hem zelf instelt (Instellingen → Algemeen → Bedrijfsnaam), met als terugval
 * de naam van de omgeving uit het beheerportaal. Getoond in het hoofdmenu, op inlogschermen, in het portaal en in rapporten.
 */
class CompanyName
{
    public static function get(): string
    {
        $name = trim((string) ((Setting::get('general', []) ?? [])['company_name'] ?? ''));

        return $name !== '' ? $name : (string) tenant('name');
    }
}
