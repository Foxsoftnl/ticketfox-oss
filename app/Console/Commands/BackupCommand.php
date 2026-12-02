<?php

namespace App\Console\Commands;

use App\Manager\Backups;
use Illuminate\Console\Command;
use Throwable;

/** Eigen installatie: volledige, versleutelde back-up van de productieomgeving (elke nacht via de planner). */
class BackupCommand extends Command
{
    protected $signature = 'ticketfox:backup';

    protected $description = 'Maak een versleutelde back-up van de productieomgeving (eigen installatie)';

    public function handle(): int
    {
        try {
            $name = Backups::make();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            report($e);

            return self::FAILURE;
        }
        $this->info(__('Backup created: :name', ['name' => $name]));

        return self::SUCCESS;
    }
}
