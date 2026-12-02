<?php

namespace App\Console\Commands;

use App\Models\MailAccount;
use App\Models\Tenant;
use App\Services\MailImportService;
use Illuminate\Console\Command;

/** Mailimport: alle actieve mailboxen van alle omgevingen ophalen (elke minuut via de planner). */
class ImportMail extends Command
{
    protected $signature = 'mail:import {--tenant= : Alleen deze omgeving}';

    protected $description = 'Mail ophalen uit de mailboxen van de mailimport en omzetten in meldingen/acties';

    public function handle(MailImportService $svc): int
    {
        $tenants = $this->option('tenant') ? Tenant::whereKey($this->option('tenant'))->get() : Tenant::query()->hostedHere()->where('status', 'active')->get();
        foreach ($tenants as $tenant) {
            $tenant->run(function () use ($tenant, $svc) {
                foreach (MailAccount::query()->whereNull('archived_at')->where('active', true)->get() as $account) {
                    $r = $svc->run($account);
                    if ($r['processed'] || $r['error']) {
                        $this->line("{$tenant->id} / {$account->name}: {$r['processed']} verwerkt".($r['error'] ? " (fout: {$r['error']})" : ''));
                    }
                }
            });
        }

        return self::SUCCESS;
    }
}
