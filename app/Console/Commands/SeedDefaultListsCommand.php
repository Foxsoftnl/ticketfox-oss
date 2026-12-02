<?php

namespace App\Console\Commands;

use App\Actions\Tenants\SeedDefaultLists;
use App\Models\Tenant;
use App\Support\Audit;
use Illuminate\Console\Command;

/** Standaardwaarden in lege opzoeklijsten van bestaande omgevingen (wat al is ingericht blijft staan). */
class SeedDefaultListsCommand extends Command
{
    protected $signature = 'ticketfox:standaardlijsten {tenant?* : omgeving(en); leeg = alle omgevingen op deze server}';

    protected $description = 'Lege opzoeklijsten (meldingen, problemen, wijzigingen) vullen met de standaardwaarden';

    public function handle(): int
    {
        $ids = $this->argument('tenant');
        $tenants = Tenant::query()->hostedHere()->when($ids, fn ($q) => $q->whereIn('id', $ids))->orderBy('id')->get();
        foreach ($tenants as $tenant) {
            $filled = $tenant->run(fn () => Audit::mute(fn () => app(SeedDefaultLists::class)()));
            $this->line($tenant->id.': '.($filled ? implode(', ', $filled) : 'niets leeg'));
        }

        return self::SUCCESS;
    }
}
