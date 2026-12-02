<?php

namespace App\Jobs;

use App\Environments\EnvironmentExports;
use App\Environments\EnvironmentPackage;
use App\Models\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Throwable;

/**
 * Volledige export van een omgeving maken (kan bij een grote omgeving even duren). Het wachtwoord gaat versleuteld
 * mee in de wachtrij en wordt niet bewaard.
 */
class ExportEnvironment implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 7200;

    public function __construct(public string $tenantId, public string $exportId, public string $encryptedPassword) {}

    public function handle(EnvironmentPackage $package): void
    {
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant || ! EnvironmentExports::find($this->tenantId, $this->exportId)) {
            return;
        }
        EnvironmentExports::update($this->tenantId, $this->exportId, ['status' => 'running']);
        $file = EnvironmentExports::file($this->tenantId, $this->exportId);
        try {
            $manifest = $package->export($tenant, Crypt::decryptString($this->encryptedPassword), $file);
            EnvironmentExports::update($this->tenantId, $this->exportId, [
                'status' => 'ready', 'size' => filesize($file), 'counts' => $manifest['counts'] ?? [],
                'version' => $manifest['ticketfox_version'] ?? null, 'finished_at' => now()->toIso8601String(),
            ]);
        } catch (Throwable $e) {
            report($e);
            @unlink($file);
            EnvironmentExports::update($this->tenantId, $this->exportId, ['status' => 'failed', 'error' => Str::limit($e->getMessage(), 300)]);
        }
    }
}
