<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Na inloggen met een eenmalig wachtwoord: eigen wachtwoord kiezen (eisen uit Instellingen → Inloggen → Wachtwoordbeleid). */
class ChoosePasswordController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->password_must_change) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('auth/choose-password', [
            'email' => $user->email,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->password_must_change, 403);
        $data = $request->validate([
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], ['password.confirmed' => __('The two passwords do not match.')]);
        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => __('Choose a password other than the one-time password.')]);
        }
        $user->forceFill(['password' => $data['password'], 'password_must_change' => false])->save();
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
