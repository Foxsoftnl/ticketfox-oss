<?php

namespace Tests\Feature;

use App\Http\Middleware\InitializeTenancy;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Eigen installatie (TICKETFOX_SINGLE): één organisatie op elk adres, links op het eigen domein. */
class SingleTenantTest extends TestCase
{
    use InteractsWithTenant;

    protected function setUp(): void
    {
        parent::setUp();
        tenancy()->end();
        config(['ticketfox.single' => true, 'tenancy.central_domains' => [], 'app.url' => 'https://servicedesk.acme.example']);
    }

    public function test_any_host_reaches_the_one_organisation()
    {
        $this->assertSame('test', InitializeTenancy::singleTenant()?->id);

        $this->get('https://servicedesk.acme.example/login')->assertOk();
        $this->assertSame('test', tenant('id'));

        // Ook via een IP-adres of een ander domein (bv. achter een proxy)
        tenancy()->end();
        $this->get('http://10.0.0.5/login')->assertOk();
        $this->assertSame('test', tenant('id'));
    }

    public function test_links_use_the_own_address()
    {
        $this->assertSame('https://servicedesk.acme.example/portaal', $this->tenant->url('/portaal'));
    }

    public function test_signed_in_operator_works_on_own_domain()
    {
        tenancy()->initialize($this->tenant);
        $user = $this->fullRightsUser();
        tenancy()->end();

        $this->actingAs($user)->get('https://servicedesk.acme.example/dashboard')->assertOk();
        $this->assertSame('test', tenant('id'));
    }
}
