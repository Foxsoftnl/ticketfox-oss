<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Labels die afhangen van het type omgeving (intern / dienstverlener / hybride).
 * Later per tenant te overschrijven via Instellingen → Aanpasbare namen.
 */
class Terminology
{
    public static function mode(): string
    {
        return (string) (tenant('mode') ?? 'hybrid');
    }

    public static function personNumber(): string
    {
        $custom = Setting::get('persons.settings', [])['number_label'] ?? null;
        if ($custom) {
            return $custom;
        }

        return match (self::mode()) {
            'internal' => __('Employee number'),
            'service_provider' => __('Customer number'),
            default => __('Employee/customer number'),
        };
    }

    public static function organisationNumber(): string
    {
        return self::mode() === 'internal' ? __('Cost centre') : __('Debtor number');
    }

    public static function defaultPersonType(): string
    {
        return self::mode() === 'internal' ? 'employee' : 'customer';
    }
}
