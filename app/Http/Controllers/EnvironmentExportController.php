<?php

namespace App\Http\Controllers;

use App\Environments\EnvironmentExports;
use App\Environments\EnvironmentPackage;
use App\Jobs\ExportEnvironment;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Instellingen → Omgeving exporteren: de hele omgeving als versleuteld bestand, om te verhuizen naar een eigen
 * server of naar ticketfox.cloud (zie EnvironmentPackage). De lijst staat op de instellingenpagina zelf.
 */
class EnvironmentExportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.environment_export', 'write'), 403);
        $data = $request->validate([
            'password' => ['required', 'string', 'min:12', 'max:200', 'confirmed'],
        ], [], ['password' => __('Password')]);

        $export = EnvironmentExports::create(tenant('id'), [
            'by' => $request->user()->name,
        ]);
        ExportEnvironment::dispatch(tenant('id'), $export['id'], Crypt::encryptString($data['password']));
        Audit::record('environment_export', null, [], __('Export of the whole environment started'));

        return back();
    }

    public function download(Request $request, string $export): BinaryFileResponse
    {
        abort_unless($request->user()->permits('admin.environment_export', 'write'), 403);
        $meta = EnvironmentExports::find(tenant('id'), $export);
        $file = EnvironmentExports::file(tenant('id'), $export);
        abort_unless($meta && ($meta['status'] ?? '') === 'ready' && is_file($file), 404);
        Audit::record('environment_export_download', null, [], __('Export of the whole environment downloaded'));

        $name = tenant('id').'-'.substr((string) $meta['created_at'], 0, 10).'.'.EnvironmentPackage::EXTENSION;

        return response()->download($file, $name, ['Content-Type' => 'application/octet-stream']);
    }

    public function destroy(Request $request, string $export): RedirectResponse
    {
        abort_unless($request->user()->permits('admin.environment_export', 'write'), 403);
        EnvironmentExports::delete(tenant('id'), $export);

        return back();
    }
}
