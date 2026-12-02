<?php

namespace App\Imports;

use App\Models\ImportBatch;
use App\Models\User;

/** Gegevens van één import(stuk) die elke regel nodig heeft. */
class ImportRun
{
    public Lookups $lookups;

    /**
     * @param  string  $match  veldsleutel om bestaande kaarten te herkennen
     * @param  string  $mode  both | new | update
     * @param  bool  $dry  proefrun (voorbeeld): alles wordt na afloop teruggedraaid
     */
    public function __construct(
        public User $user,
        public string $match,
        public string $mode,
        public bool $dry,
        public ?ImportBatch $batch = null,
        public ?string $fileName = null,
    ) {
        $this->lookups = new Lookups;
    }
}
