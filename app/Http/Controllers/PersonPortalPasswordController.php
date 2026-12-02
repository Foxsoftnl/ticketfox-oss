<?php

namespace App\Http\Controllers;

use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Portaalwachtwoord van een persoon instellen, weghalen of een inloglink mailen (vanaf de persoonskaart). */
class PersonPortalPasswordController extends Controller
{
    public function __invoke(Request $request, Person $person): RedirectResponse
    {
        abort_unless($request->user()->permits('relations.persons', 'write'), 403);
        $data = $request->validate([
            'mode' => ['required', Rule::in(['set', 'link', 'clear'])],
            'password' => $request->input('mode') === 'set' ? ['required', 'string', Password::default()] : ['nullable'],
            'once' => ['boolean'],
        ]);

        if ($data['mode'] === 'link') {
            abort_if(blank($person->email), 422, __('This person has no email address.'));
            PortalController::mailLoginLink($person, $request->ip());

            return back()->with('success', __('A sign-in link has been emailed to :email.', ['email' => $person->email]));
        }
        $person->forceFill([
            'ssp_password' => $data['mode'] === 'set' ? Hash::make($data['password']) : null,
            'ssp_password_set_at' => $data['mode'] === 'set' ? now() : null,
            'ssp_password_must_change' => $data['mode'] === 'set' && (bool) ($data['once'] ?? false),
            'remember_token' => Str::random(60), // andere apparaten niet meer automatisch ingelogd
        ])->save();

        return back();
    }
}
