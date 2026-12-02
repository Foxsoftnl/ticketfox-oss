<?php

namespace App\Actions\Tenants;

use App\Models\PermissionGroup;
use App\Models\Person;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Audit;
use App\Support\Locales;
use App\Support\PlatformSettings;

/**
 * Eigen installatie: de organisatie aanmaken met een eerste beheerder (in plaats van het startaccount DefaultUser1)
 * en eventueel de mailserver van de installatie. Gebruikt door de installatiewizard (/setup) en ticketfox:install.
 */
class InstallOrganisation
{
    /** Vaste naam van de omgeving bij een eigen installatie (database tf_tenant_main). */
    public const ID = 'main';

    /**
     * @param  array{name: string, mode?: string, locale?: string|null, admin: array{first_name: string, last_name: string, email: string, password: string}, mail?: array<string, mixed>|null}  $data
     */
    public function __invoke(array $data): Tenant
    {
        $locale = Locales::isSupported($data['locale'] ?? null) ? $data['locale'] : null;
        if (! empty($data['mail'])) {
            PlatformSettings::put('mail', $data['mail']);
        }

        $tenant = app(CreateTenant::class)([
            'slug' => self::ID, 'name' => $data['name'], 'mode' => $data['mode'] ?? 'internal', 'locale' => $locale,
        ])['tenant'];

        $tenant->run(fn () => Audit::mute(function () use ($data, $locale) {
            $a = $data['admin'];
            $person = Person::create(['first_name' => $a['first_name'], 'last_name' => $a['last_name'], 'email' => $a['email']]);
            $user = new User;
            $user->forceFill([
                'name' => trim($a['first_name'].' '.$a['last_name']),
                'email' => $a['email'],
                'password' => $a['password'],
                'person_id' => $person->id,
                'can_login' => true,
                'preferences' => $locale ? ['language' => $locale] : null,
            ])->save();
            $user->permissionGroups()->attach(PermissionGroup::query()->where('name', PermissionGroup::SAAS_ADMIN)->value('id'));
            // Eigen beheerder aanwezig: het gedeelde startaccount is niet nodig
            User::query()->where('is_default_account', true)->get()->each->delete();
        }));

        return $tenant;
    }
}
