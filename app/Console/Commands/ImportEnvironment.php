<?php

namespace App\Console\Commands;

use App\Environments\EnvironmentPackage;
use Illuminate\Console\Command;
use Throwable;

/**
 * Een omgeving uit een .tfx-bestand als nieuwe omgeving op deze server zetten (zie EnvironmentPackage).
 * Bv. php artisan ticketfox:import /tmp/foxsoft.tfx foxsoft
 */
class ImportEnvironment extends Command
{
    protected $signature = 'ticketfox:import {file : Het .tfx-bestand} {tenant : Naam van de nieuwe omgeving (subdomein)}
        {--name= : Weergavenaam (standaard: die uit de export)}
        {--domain= : Domein of subdomein (standaard: de naam van de omgeving)}
        {--kind=production : production of acceptance}
        {--password= : Wachtwoord van de export (anders wordt erom gevraagd)}';

    protected $description = 'Importeer een volledige omgeving uit een versleuteld exportbestand';

    public function handle(EnvironmentPackage $package): int
    {
        $file = (string) $this->argument('file');
        $password = (string) ($this->option('password') ?? '') ?: (string) $this->secret(__('Password of the export'));

        try {
            $manifest = $package->inspect($file, $password);
            $this->info(__('Export of :name (:host), TicketFox :version, made on :date', [
                'name' => $manifest['environment']['name'] ?? '?', 'host' => $manifest['source']['host'] ?? '?',
                'version' => $manifest['ticketfox_version'] ?? '?', 'date' => $manifest['exported_at'] ?? '?',
            ]));
            foreach ($manifest['counts'] ?? [] as $what => $n) {
                $this->line("  {$what}: {$n}");
            }

            $tenant = $package->importAsNew($file, $password, [
                'id' => (string) $this->argument('tenant'),
                'name' => $this->option('name') ?: null,
                'domain' => $this->option('domain') ?: null,
                'kind' => (string) $this->option('kind'),
            ]);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(__('Environment :id has been imported.', ['id' => $tenant->id]));
        foreach (EnvironmentPackage::noteTexts((array) $tenant->import_notes) as $note) {
            $this->warn('- '.$note);
        }

        return self::SUCCESS;
    }
}
