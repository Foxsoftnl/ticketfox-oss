<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * DefaultUser1 (startaccount van een nieuwe omgeving) verdwijnt zodra een andere behandelaar met de rechtengroep
 * "SaaS Admin" inlogt: de organisatie heeft dan een eigen beheeraccount en het gedeelde startaccount is overbodig.
 */
class RemoveDefaultAccount
{
    public function handle(Login $event): void
    {
        $user = $event->user;
        if ($event->guard !== 'web' || ! tenant() || ! $user instanceof User || $user->is_default_account) {
            return;
        }
        if (! User::query()->where('is_default_account', true)->exists() || ! $user->isSaasAdmin()) {
            return;
        }
        User::query()->where('is_default_account', true)->get()->each->delete();
    }
}
