<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\ActionService;
use Illuminate\Console\Command;

/** Actiebeheer: kaartdatum-gebeurtenissen uitvoeren (bv. "7 dagen na gereed" → mail), alle omgevingen. */
class RunDateEvents extends Command
{
    protected $signature = 'actions:date-events {--tenant= : Alleen deze omgeving}';

    protected $description = 'Kaartdatum-gebeurtenissen van Actiebeheer uitvoeren';

    public function handle(): int
    {
        $tenants = $this->option('tenant') ? Tenant::whereKey($this->option('tenant'))->get() : Tenant::query()->hostedHere()->where('status', 'active')->get();
        foreach ($tenants as $tenant) {
            $tenant->run(function () use ($tenant) {
                $n = app(ActionService::class)->runDateEvents();
                if ($n) {
                    $this->info("{$tenant->id}: {$n} gebeurtenis(sen) uitgevoerd");
                }
            });
        }

        return self::SUCCESS;
    }
}
