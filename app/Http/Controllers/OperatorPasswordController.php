<?php

namespace App\Http\Controllers;

use App\Actions\Tenants\InviteOperator;
use App\Actions\Tenants\SetOperatorPassword;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Wachtwoord van een behandelaar instellen of een resetlink mailen (recht: admin.operator_passwords). */
class OperatorPasswordController extends Controller
{
    public function __invoke(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->permits('admin.operator_passwords', 'write'), 403);
        // Geen rechtenverhoging: alleen een applicatiebeheerder mag het wachtwoord van een applicatiebeheerder wijzigen.
        abort_if($user->isSaasAdmin() && ! $actor->isSaasAdmin(), 403, __('Only a SaaS Admin can change the password of a SaaS Admin.'));

        $data = $request->validate([
            'mode' => ['required', Rule::in(['set', 'link'])],
            'password' => $request->input('mode') === 'set' ? ['required', 'string', Password::default()] : ['nullable'],
            'once' => ['boolean'],
        ]);

        if ($data['mode'] === 'link') {
            app(InviteOperator::class)($user, reset: true);

            return back();
        }

        app(SetOperatorPassword::class)($user, $data['password'], (bool) ($data['once'] ?? false));

        return back();
    }
}
