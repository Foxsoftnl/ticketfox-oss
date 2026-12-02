<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\ContractService;
use App\Support\Modules;
use Illuminate\Console\Command;

/** Contractbeheer: automatisch verlengen en herinneringsmeldingen, alle omgevingen. */
class RunContracts extends Command
{
    protected $signature = 'contracts:run {--tenant= : Alleen deze omgeving}';

    protected $description = 'Contracten: automatisch verlengen en herinneringsmeldingen aanmaken';

    public function handle(): int
    {
        $tenants = $this->option('tenant') ? Tenant::whereKey($this->option('tenant'))->get() : Tenant::query()->hostedHere()->where('status', 'active')->get();
        foreach ($tenants as $tenant) {
            $tenant->run(function () use ($tenant) {
                if (! Modules::enabled('contracts')) {
                    return;
                }
                $r = app(ContractService::class)->runDue();
                if ($r['renewed'] || $r['reminded']) {
                    $this->info("{$tenant->id}: {$r['renewed']} verlengd, {$r['reminded']} herinnering(en)");
                }
            });
        }

        return self::SUCCESS;
    }
}
