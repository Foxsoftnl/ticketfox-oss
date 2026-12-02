<?php

namespace App\Support;

use App\Contracts\Licensing;
use App\Models\Tenant;
use App\Models\User;

/** Open source: geen licentie, geen beperking op het aantal behandelaars. */
class NoLicensing implements Licensing
{
    public function guardOperator(User $user): void {}

    public function info(Tenant $tenant): ?array
    {
        return null;
    }
}
