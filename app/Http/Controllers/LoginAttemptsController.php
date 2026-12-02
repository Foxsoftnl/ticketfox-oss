<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\User;
use App\Support\Audit;
use App\Support\LoginThrottle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Mislukte inlogpogingen en tweestapsverificatie resetten (persoons- of behandelaarskaart → Meer), zodat een geblokkeerd account meteen weer kan inloggen. */
class LoginAttemptsController extends Controller
{
    public function person(Request $request, Person $person): RedirectResponse
    {
        abort_unless($request->user()->permits('relations.persons', 'write'), 403);
        LoginThrottle::reset(PortalController::linkedOperator($person), $person);

        return back()->with('success', __('The sign-in attempts of :name have been reset. They can sign in again straight away.', ['name' => $person->display_name]));
    }

    public function operator(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.operators', 'write'), 403);
        LoginThrottle::reset($user, $user->person);

        return back()->with('success', __('The sign-in attempts of :name have been reset. They can sign in again straight away.', ['name' => $user->name]));
    }

    /** Tweestapsverificatie van een behandelaar uitzetten (telefoon kwijt, geen herstelcodes). Bij verplichte 2FA stelt hij het bij de volgende inlog opnieuw in. */
    public function twoFactor(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->permits('admin.operator_passwords', 'write') && (! $user->isSaasAdmin() || $actor->isSaasAdmin()), 403);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        Audit::record('two_factor_reset', $user, [], __('Two-factor authentication reset by :name', ['name' => $actor->name]));

        return back()->with('success', __('Two-factor authentication for :name has been reset. They can set it up again at their next sign-in.', ['name' => $user->name]));
    }
}
