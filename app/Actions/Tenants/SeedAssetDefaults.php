<?php

namespace App\Actions\Tenants;

use App\Models\AssetField;
use App\Models\AssetType;
use App\Support\Locales;
use Illuminate\Support\Facades\App;

/** Standaard middelsoorten met sjablonen (aan te passen in de Sjabloondesigner). */
class SeedAssetDefaults
{
    public function __invoke(?string $locale = null): void
    {
        // Namen en labels in de gekozen taal (standaard de hoofdtaal); ook de bloktitels uit AssetType::normalizeLayout
        App::withLocale($locale ?? Locales::default(), fn () => $this->seed());
    }

    protected function seed(): void
    {
        $f = function (string $key, string $label, string $type = 'text', ?array $options = null) {
            return AssetField::firstOrCreate(['key' => $key], ['label' => __($label), 'type' => $type, 'options' => $options])->key;
        };

        $merk = $f('merk', 'Brand', 'lookup', ['Dell', 'HP', 'Lenovo', 'Apple', 'Microsoft', 'Samsung', 'Advantech', 'Brother', 'Canon', 'Ubiquiti', 'Cisco']);
        $type = $f('type', 'Model');
        $serie = $f('serienummer', 'Serial number');
        $naam = $f('naam', 'Name / hostname');
        $os = $f('besturingssysteem', 'Operating system', 'lookup', ['Windows 11', 'Windows 10', 'macOS', 'Linux', 'iOS', 'Android', 'ChromeOS']);
        $mac = $f('mac_adres', 'MAC address');
        $ip = $f('ip_adres', 'IP address');
        $tel = $f('telefoonnummer', 'Phone number');
        $imei = $f('imei', 'IMEI');
        $inch = $f('schermgrootte', 'Screen size (inch)', 'number');
        $versie = $f('versie', 'Version');
        $aantal = $f('aantal_licenties', 'Number of licences', 'number');
        $sleutel = $f('licentiesleutel', 'Licence key');
        $eigendom = $f('eigendom', 'Ownership', 'lookup', [__('Owned'), __('Lease'), __('Rental'), __('Customer')]);
        $aanschaf = $f('aanschafdatum', 'Purchase date', 'date');
        $prijs = $f('aankoopbedrag', 'Purchase price (€)', 'number');
        $garantie = $f('garantie_tot', 'Warranty until', 'date');
        $leverancier = $f('leverancier', 'Supplier');
        $verloopt = $f('verloopt_op', 'Expires on', 'date');

        $financieel = ['title' => __('Financial'), 'fields' => array_map(fn ($k) => ['key' => $k, 'required' => false], [$eigendom, $aanschaf, $prijs, $garantie, $leverancier])];
        $types = [
            [__('PC / laptop'), 'laptop', 'PC-{YY}', [$naam, $merk, $type, $serie, $os, $mac, $ip], [$merk, $type], [$merk, $type, $serie]],
            [__('Monitor'), 'screen', 'MON-{YY}', [$merk, $type, $serie, $inch], [$merk, $type], [$merk]],
            [__('Mobile phone'), 'phone', 'TEL-{YY}', [$merk, $type, $serie, $imei, $tel, $os], [$merk, $type], [$merk]],
            [__('Printer'), 'printer', 'PR-{YY}', [$naam, $merk, $type, $serie, $ip, $mac], [$merk, $type], [$merk]],
            [__('Network device'), 'router', 'NET-{YY}', [$naam, $merk, $type, $serie, $ip, $mac], [$naam], [$merk]],
            [__('Software licence'), 'license', 'LIC-{YY}', [$naam, $versie, $aantal, $sleutel, $verloopt], [$naam, $versie], [$naam]],
        ];
        foreach ($types as [$name, $icon, $prefix, $details, $summary, $required]) {
            AssetType::firstOrCreate(['name' => $name], [
                'icon' => $icon, 'number_prefix' => $prefix, 'number_length' => 4, 'number_next' => 1, 'auto_number' => true,
                'summary_fields' => $summary,
                'layout' => AssetType::normalizeLayout([
                    ['title' => __('Specifications'), 'fields' => array_map(fn ($k) => ['key' => $k, 'required' => in_array($k, $required, true)], $details)],
                    $financieel,
                ]),
            ]);
        }
    }
}
