<?php

namespace Tests;

use App\Models\OperatorGroup;
use App\Models\PermissionGroup;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /** SaaS Admin (beheerrol) die via een bak ook alle overige rechten heeft. */
    protected function fullRightsUser(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $this->makeSaasAdmin($user);
        $rights = PermissionGroup::create(['name' => 'Volledig '.uniqid(), 'permissions' => Permissions::all()]);
        $group = OperatorGroup::create(['name' => 'Beheer '.uniqid(), 'tasks' => []]);
        $group->permissionGroups()->attach($rights);
        $group->operators()->attach($user);

        return $user;
    }

    /** Lid maken van de rechtengroep SaaS Admin (de beheerrol); $permissions = rechten van die groep bij aanmaken. */
    protected function makeSaasAdmin(User $user, ?array $permissions = null): User
    {
        $group = PermissionGroup::firstOrCreate(['name' => PermissionGroup::SAAS_ADMIN], ['permissions' => $permissions ?? Permissions::all()]);
        $user->permissionGroups()->syncWithoutDetaching([$group->id]);

        return $user;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
