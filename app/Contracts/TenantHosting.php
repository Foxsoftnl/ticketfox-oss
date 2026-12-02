<?php

namespace App\Contracts;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Waar omgevingen draaien. Open source: alles op deze installatie. TicketFox Cloud verdeelt omgevingen over servers
 * (het beheerportaal houdt een registratie bij van omgevingen die elders draaien).
 */
interface TenantHosting
{
    /**
     * Extra kolommen voor een nieuwe omgeving (bv. de server waar hij komt).
     *
     * @return array<string, mixed>
     */
    public function placement(string $kind): array;

    /** Maakt/verwijdert deze installatie de database van deze omgeving zelf? */
    public function managesDatabase(Tenant $tenant): bool;

    /** Beperk een query tot omgevingen die op deze installatie draaien (voor geplande taken). */
    public function scopeHostedHere(Builder $query): Builder;
}
