<?php

namespace Tests\Feature;

use App\Contracts\Licensing;
use App\Support\NoLicensing;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Help → Over TicketFox op een eigen installatie: geen licentie, wel de belasting van de server. */
class AboutPageTest extends TestCase
{
    use InteractsWithTenant;

    public function test_self_hosted_shows_no_licence_but_server_resources()
    {
        $this->app->instance(Licensing::class, new NoLicensing);

        $this->actingAs($this->fullRightsUser())->get('/over-ticketfox')->assertOk()
            ->assertInertia(fn ($p) => $p->component('over')->where('license', null)
                ->has('resources', fn ($r) => $r->etc())->has('version.version'));
    }
}
