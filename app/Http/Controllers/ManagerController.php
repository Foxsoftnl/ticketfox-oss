<?php

namespace App\Http\Controllers;

use App\Http\Middleware\InitializeTenancy;
use App\Jobs\ManagerTask;
use App\Manager\Acceptance;
use App\Manager\Backups;
use App\Manager\Logs;
use App\Manager\ManagerStore;
use App\Manager\Updates;
use App\Support\SystemInfo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Beheerpagina van een eigen installatie (eigen poort, eigen wachtwoord): status, updates, back-ups,
 * acceptatieomgeving en logboek. Geen platformbeheer: één installatie, één organisatie.
 */
class ManagerController extends Controller
{
    public function login(): Response
    {
        return Inertia::render('beheer/login', ['configured' => filled(config('ticketfox.manager_password'))]);
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $password = (string) $request->validate(['password' => ['required', 'string', 'max:200']])['password'];
        $expected = (string) config('ticketfox.manager_password');
        $ok = $expected !== '' && (str_starts_with($expected, '$2y$') ? Hash::check($password, $expected) : hash_equals($expected, $password));
        if (! $ok) {
            throw ValidationException::withMessages(['password' => __('This password is not correct.')]);
        }
        $request->session()->regenerate();
        $request->session()->put('manager.auth', true);

        return redirect()->route('manager.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('manager.auth');

        return redirect()->route('manager.login');
    }

    public function index(Request $request): Response
    {
        $production = InitializeTenancy::singleTenant();
        $acceptance = Acceptance::current();

        return Inertia::render('beheer/index', [
            'tab' => $request->query('tab', 'status'),
            'installation' => [
                'version' => SystemInfo::version(),
                'resources' => SystemInfo::resources(),
                'server' => SystemInfo::server(),
                'database_mb' => $this->databaseSize(),
                'queue' => ['waiting' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()],
                'helper' => Updates::helperAlive(),
                'containers' => ManagerStore::read('status', 'containers')['containers'] ?? [],
            ],
            'environments' => [
                'production' => $production ? ['name' => $production->name, 'url' => $production->url()] : null,
                'acceptance' => $acceptance ? ['url' => $acceptance->url(), 'status' => $acceptance->status, 'refreshed_at' => $acceptance->refreshed_at?->toIso8601String()] : null,
            ],
            'ports' => config('ticketfox.ports'),
            'task' => ManagerStore::read('status', 'task'),
            'updates' => ['current' => Updates::current(), 'latest' => Updates::latest(), 'available' => Updates::available(), 'status' => Updates::status()],
            'backups' => ['list' => Backups::list(), 'keep_days' => (int) config('ticketfox.backup_keep_days'), 'configured' => filled(config('ticketfox.backup_password'))],
            'logs' => fn () => $request->query('tab') === 'logboek' ? Logs::recent(300, $request->boolean('fouten')) : [],
        ]);
    }

    public function task(Request $request): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'in:'.implode(',', ManagerTask::ACTIONS)], 'argument' => ['nullable', 'string', 'max:200']]);
        try {
            if ($data['action'] === 'restore') {
                Backups::path((string) ($data['argument'] ?? ''));
            }
            ManagerTask::start($data['action'], $data['argument'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back();
    }

    public function update(Request $request): RedirectResponse
    {
        $tag = (string) $request->validate(['tag' => ['required', 'string', 'regex:/^v?[0-9][0-9A-Za-z.\-]*$/', 'max:40']])['tag'];
        if (! Updates::helperAlive()) {
            return back()->with('error', __('The update helper is not running. Update with: docker compose pull && docker compose up -d'));
        }
        Updates::request($tag);

        return back();
    }

    public function checkUpdates(): RedirectResponse
    {
        Updates::latest(fresh: true);

        return back();
    }

    public function download(string $backup): BinaryFileResponse
    {
        $path = Backups::path($backup);
        abort_unless(is_file($path), 404);

        return response()->download($path);
    }

    public function deleteBackup(string $backup): RedirectResponse
    {
        @unlink(Backups::path($backup));

        return back();
    }

    protected function databaseSize(): ?float
    {
        try {
            $bytes = (int) DB::selectOne('SELECT sum(pg_database_size(datname)) AS b FROM pg_database WHERE datname LIKE ? OR datname = current_database()', [config('tenancy.database.prefix').'%'])->b;

            return round($bytes / 1048576, 1);
        } catch (\Throwable) {
            return null;
        }
    }
}
