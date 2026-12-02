<?php

namespace App\Events;

use App\Models\Tenant;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Een nieuwe omgeving is ingericht (standaardlijsten, eerste account). Wordt uitgevoerd binnen de omgeving, zodat
 * luisteraars meteen gegevens kunnen toevoegen (bv. een welkomstbericht).
 */
class TenantProvisioned
{
    use Dispatchable;

    public function __construct(public Tenant $tenant, public ?string $locale = null) {}
}
