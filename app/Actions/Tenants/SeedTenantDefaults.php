<?php

namespace App\Actions\Tenants;

use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\User;
use App\Support\Locales;
use App\Support\Permissions;
use Illuminate\Support\Facades\DB;

/**
 * Standaardinrichting van een nieuwe omgeving (draait binnen de tenant-context, na de migraties):
 * zo leeg mogelijk, zodat de organisatie zelf inricht. Alle functies aan, alle instellingen op standaard,
 * lege categorieën, geen kennisitems/nieuws/sjablonen/mailacties.
 *
 * Wel:
 * - standaardwaarden in de opzoeklijsten (binnenkomst, soort, status, impact, urgentie, prioriteit + matrix, …;
 *   zie SeedDefaultLists);
 * - rechtengroep "SaaS Admin" (alle rechten);
 * - behandelaarsgroepen "1e lijns meldingen" en "2e lijns meldingen";
 * - DefaultUser1 (inlognaam "DefaultUser1", lid van SaaS Admin) met een eenmalig wachtwoord.
 *   Foxsoft levert dit account aan de klant; het verdwijnt vanzelf zodra een andere behandelaar met
 *   SaaS Admin inlogt (zie App\Listeners\RemoveDefaultAccount).
 */
class SeedTenantDefaults
{
    public const ADMIN_GROUP = PermissionGroup::SAAS_ADMIN;

    public const DEFAULT_LOGIN = 'defaultuser1';

    /**
     * @param  string|null  $locale  taal van de standaardwaarden (leeg = hoofdtaal van de omgeving)
     * @return array{user: User, login: string, password: string}
     */
    public function __invoke(?string $locale = null): array
    {
        $locale ??= Locales::default();
        $this->clearSeededContent();
        app(SeedDefaultLists::class)($locale);

        $admin = PermissionGroup::create(['name' => self::ADMIN_GROUP, 'permissions' => Permissions::all()]);
        OperatorGroup::create(['name' => __('1st-line tickets', [], $locale), 'tasks' => ['first_line']]);
        OperatorGroup::create(['name' => __('2nd-line tickets', [], $locale), 'tasks' => ['second_line']]);

        $password = self::password();
        $user = new User;
        $user->forceFill([
            'name' => 'DefaultUser1',
            'email' => self::DEFAULT_LOGIN,
            'password' => $password,
            'can_login' => true,
            'is_default_account' => true,
        ])->save();
        $user->permissionGroups()->attach($admin);

        return ['user' => $user, 'login' => 'DefaultUser1', 'password' => $password];
    }

    /** Wachtwoord dat je kunt voorlezen/overtypen: geen verwarrende tekens, wel lang. */
    public static function password(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < 16; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            if ($i % 4 === 3 && $i < 15) {
                $out .= '-';
            }
        }

        return $out;
    }

    /**
     * Wat oudere migraties zelf aanmaken (statussen, binnenkomstsoorten, kennismappen, een nieuwsbericht,
     * een wijzigingssjabloon, mailacties) weghalen: een nieuwe omgeving begint leeg.
     */
    protected function clearSeededContent(): void
    {
        foreach ([
            'action_event_mail_action', 'action_events', 'mail_actions', 'change_templates',
            'knowledge_items', 'knowledge_folders', 'categories', 'lookup_values',
        ] as $table) {
            DB::table($table)->delete();
        }
    }
}
