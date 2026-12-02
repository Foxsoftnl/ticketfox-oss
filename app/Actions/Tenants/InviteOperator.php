<?php

namespace App\Actions\Tenants;

use App\Mail\OperatorInvitation;
use App\Models\User;
use App\Support\Locales;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

/** Stuurt een behandelaar een link om een (nieuw) wachtwoord in te stellen (binnen de huidige tenant). */
class InviteOperator
{
    public function __invoke(User $user, bool $reset = false): void
    {
        $tenant = tenant();
        $token = Password::broker()->createToken($user);
        $url = $tenant->url('/reset-password/'.$token.'?email='.urlencode($user->email));

        Mail::to($user->email)->locale(Locales::forUser($user))->send(new OperatorInvitation($tenant->name, $user->name, $url, $tenant->url(), $reset));
    }
}
