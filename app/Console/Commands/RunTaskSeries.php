<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TaskSeriesService;
use App\Support\Modules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/** Takenreeksen: taken vooruit aanmaken (horizon uit Instellingen → Taken), alle omgevingen. */
class RunTaskSeries extends Command
{
    protected $signature = 'tasks:series {--tenant= : Alleen deze omgeving}';

    protected $description = 'Takenreeksen: taken vooruit aanmaken (nooit dubbel)';

    public function handle(): int
    {
        $tenants = $this->option('tenant') ? Tenant::whereKey($this->option('tenant'))->get() : Tenant::query()->hostedHere()->where('status', 'active')->get();
        foreach ($tenants as $tenant) {
            $tenant->run(function () use ($tenant) {
                if (! Modules::enabled('tasks') || ! Schema::hasTable('task_series')) {
                    return;
                }
                if ($n = app(TaskSeriesService::class)->runAll()) {
                    $this->info("{$tenant->id}: {$n} taak/taken aangemaakt");
                }
            });
        }

        return self::SUCCESS;
    }
}
