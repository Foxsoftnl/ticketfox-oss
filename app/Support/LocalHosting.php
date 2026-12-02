<?php

namespace App\Support;

use App\Contracts\TenantHosting;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;

/** Open source: elke omgeving draait op deze installatie. */
class LocalHosting implements TenantHosting
{
    public function placement(string $kind): array
    {
        return [];
    }

    public function managesDatabase(Tenant $tenant): bool
    {
        return true;
    }

    public function scopeHostedHere(Builder $query): Builder
    {
        return $query;
    }
}
