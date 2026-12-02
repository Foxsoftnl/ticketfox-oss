<?php

namespace Tests\Feature\Portal;

use App\Actions\Tenants\SeedDefaultLists;
use App\Models\LookupValue;
use App\Models\Setting;
use App\Services\PortalRequestService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class EmergencyUrgencyTest extends TestCase
{
    use InteractsWithTenant;

    public function test_emergency_picks_the_urgency_with_the_highest_priority_regardless_of_order()
    {
        // Standaardlijsten: urgenties Laag, Normaal, Hoog, Kritiek (Laag staat bovenaan) met prioriteitenmatrix
        app(SeedDefaultLists::class)();
        $id = fn (string $list, string $name) => LookupValue::query()->list($list)->where('name', $name)->value('id');

        $this->assertSame($id('urgencies', 'Kritiek'), PortalRequestService::emergencyUrgency());
        $this->assertSame($id('urgencies', 'Kritiek'), PortalRequestService::emergencyUrgency($id('impacts', 'Individu')));

        // Zonder matrix: op naam
        Setting::put('tickets.priority_matrix', []);
        $this->assertSame($id('urgencies', 'Kritiek'), PortalRequestService::emergencyUrgency());
    }
}
