<?php

namespace App\Actions\Tenants;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Beheerder stelt het wachtwoord van een behandelaar in (binnen de huidige tenant); eenmalig = bij eerste keer inloggen zelf een nieuw kiezen. */
class SetOperatorPassword
{
    public function __invoke(User $user, string $password, bool $once = false): void
    {
        $user->forceFill([
            'password' => $password,
            'password_must_change' => $once,
            'remember_token' => Str::random(60), // "Ingelogd blijven" op andere apparaten vervalt
        ])->save();

        // Openstaande resetlinks vervallen
        Password::broker()->deleteToken($user);
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }
}
