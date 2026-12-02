<?php

namespace App\Http\Controllers;

use App\Actions\Tenants\InstallOrganisation;
use App\Environments\EnvironmentPackage;
use App\Models\Tenant;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Installatiewizard van een eigen installatie (/setup): alleen zolang er nog geen organisatie is, en pas na de
 * eenmalige setupcode die de installer toonde (TICKETFOX_SETUP_CODE). Nieuw beginnen of een export importeren.
 */
class SetupController extends Controller
{
    public const MAX_UPLOAD_MB = 45;

    public function show(Request $request): Response
    {
        return Inertia::render('setup', [
            'unlocked' => (bool) $request->session()->get('setup.unlocked'),
            'hasCode' => filled(config('ticketfox.setup_code')),
            'languages' => Locales::supportedOptions(),
            'language' => app()->getLocale(),
            'modes' => array_map(fn ($l) => __($l), Tenant::MODES),
            'address' => config('app.url'),
            'maxMb' => self::MAX_UPLOAD_MB,
        ]);
    }

    public function unlock(Request $request): RedirectResponse
    {
        $code = (string) $request->validate(['code' => ['required', 'string', 'max:40']])['code'];
        $expected = (string) config('ticketfox.setup_code');
        $normalize = fn (string $c) => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $c));
        if ($expected === '' || ! hash_equals($normalize($expected), $normalize($code))) {
            throw ValidationException::withMessages(['code' => __('This setup code is not correct.')]);
        }
        $request->session()->put('setup.unlocked', true);

        return back();
    }

    public function store(Request $request, InstallOrganisation $install): RedirectResponse
    {
        $this->ensureUnlocked($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'mode' => ['required', Rule::in(array_keys(Tenant::MODES))],
            'language' => ['required', Rule::in(array_keys(Locales::SUPPORTED))],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:250'],
            'password' => ['required', 'confirmed', Password::min(12)],
            'mail' => ['nullable', 'array'],
            'mail.host' => ['nullable', 'required_with:mail.from', 'string', 'max:250'],
            'mail.port' => ['nullable', 'integer', 'between:1,65535'],
            'mail.encryption' => ['nullable', Rule::in(['tls', 'ssl'])],
            'mail.username' => ['nullable', 'string', 'max:250'],
            'mail.password' => ['nullable', 'string', 'max:500'],
            'mail.from' => ['nullable', 'email', 'max:250'],
        ], [], ['name' => __('Organisation name'), 'first_name' => __('First name'), 'last_name' => __('Last name')]);

        $mail = filled($data['mail']['host'] ?? null) ? [
            'mode' => 'smtp', 'smtp_host' => $data['mail']['host'], 'smtp_port' => (int) ($data['mail']['port'] ?? 587),
            'smtp_encryption' => $data['mail']['encryption'] ?? 'tls', 'smtp_username' => $data['mail']['username'] ?? null,
            'smtp_password' => $data['mail']['password'] ?? null, 'from_address' => $data['mail']['from'] ?? null,
        ] : null;

        $install([
            'name' => $data['name'], 'mode' => $data['mode'], 'locale' => $data['language'], 'mail' => $mail,
            'admin' => ['first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'email' => $data['email'], 'password' => $data['password']],
        ]);

        return $this->done($request);
    }

    public function import(Request $request, EnvironmentPackage $package): RedirectResponse
    {
        $this->ensureUnlocked($request);
        $data = $request->validate([
            'file' => ['required', 'file', 'max:'.(self::MAX_UPLOAD_MB * 1024)],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $file = base_path('storage/app/setup-import-'.bin2hex(random_bytes(6)).'.'.EnvironmentPackage::EXTENSION);
        $request->file('file')->move(dirname($file), basename($file));
        try {
            $package->importAsNew($file, $data['password'], ['id' => InstallOrganisation::ID]);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        } finally {
            File::delete($file);
        }

        return $this->done($request);
    }

    protected function done(Request $request): RedirectResponse
    {
        $request->session()->forget('setup.unlocked');

        // Naar het inlogscherm van de nieuwe organisatie (volledige paginalading: nu met de omgeving)
        return redirect()->to('/login')->with('status', __('TicketFox is ready. Sign in with the account you just created.'));
    }

    protected function ensureUnlocked(Request $request): void
    {
        abort_unless($request->session()->get('setup.unlocked'), 403, __('Enter the setup code first.'));
    }
}
