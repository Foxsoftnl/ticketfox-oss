<?php

namespace App\Console\Commands;

use App\Environments\EnvironmentPackage;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Throwable;

/**
 * Een volledige omgeving exporteren naar een versleuteld .tfx-bestand (zie EnvironmentPackage).
 * Bv. php artisan ticketfox:export foxsoft /tmp/foxsoft.tfx
 */
class ExportEnvironment extends Command
{
    protected $signature = 'ticketfox:export {tenant : Naam van de omgeving} {file : Doelbestand (.tfx)}
        {--password= : Wachtwoord (anders wordt erom gevraagd; minimaal 12 tekens)}';

    protected $description = 'Exporteer een volledige omgeving naar een versleuteld bestand';

    public function handle(EnvironmentPackage $package): int
    {
        $tenant = Tenant::find((string) $this->argument('tenant'));
        if (! $tenant) {
            $this->error(__('Environment :id does not exist on this server.', ['id' => $this->argument('tenant')]));

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?? '');
        if ($password === '') {
            $password = (string) $this->secret(__('Password for the export (at least 12 characters)'));
            if ($password !== (string) $this->secret(__('Repeat the password'))) {
                $this->error(__('The passwords do not match.'));

                return self::FAILURE;
            }
        }

        try {
            $this->info(__('Exporting :name…', ['name' => $tenant->name]));
            $manifest = $package->export($tenant, $password, (string) $this->argument('file'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(__('Done: :file (:size MB)', ['file' => $this->argument('file'), 'size' => round(filesize((string) $this->argument('file')) / 1048576, 1)]));
        foreach ($manifest['counts'] ?? [] as $what => $n) {
            $this->line("  {$what}: {$n}");
        }
        $this->warn(__('Keep the password safe: without it the export cannot be opened.'));

        return self::SUCCESS;
    }
}
