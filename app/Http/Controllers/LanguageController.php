<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\User;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Taal kiezen: behandelaar (profiel), persoon in de selfserviceportal (persoonskaart) of niet ingelogd (sessie).
 * Alleen talen die de organisatie aanbiedt. De pagina laadt daarna opnieuw in de nieuwe taal.
 */
class LanguageController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $language = $request->validate([
            'language' => ['required', 'string', Rule::in(Locales::available())],
        ])['language'];

        $user = Auth::guard('web')->user();
        if ($user instanceof User) {
            $user->forceFill(['preferences' => [...($user->preferences ?? []), 'language' => $language]])->save();
        } elseif (($person = Auth::guard('portal')->user()) instanceof Person) {
            $person->forceFill(['language' => $language])->save();
        }
        $request->session()->put(Locales::SESSION_KEY, $language);

        return back();
    }
}
