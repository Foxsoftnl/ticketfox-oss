<?php

namespace App\Contracts;

use App\Models\Tenant;
use App\Models\User;

/**
 * Licentie van een omgeving. De open-source kern kent geen licentie (geen beperkingen); TicketFox Cloud vult dit
 * met de licentie uit het beheerportaal.
 */
interface Licensing
{
    /** Gooit een validatiefout als deze behandelaar niet (meer) mag meetellen, bv. omdat de licentie vol is. */
    public function guardOperator(User $user): void;

    /**
     * Licentiegegevens voor Help → Over TicketFox, of null als er geen licentie is.
     *
     * @return array<string, mixed>|null
     */
    public function info(Tenant $tenant): ?array;
}
