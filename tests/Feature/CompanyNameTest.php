<?php

namespace Tests\Feature;

use App\Models\Setting;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class CompanyNameTest extends TestCase
{
    use InteractsWithTenant;

    public function test_menu_shows_company_name_from_settings_with_fallback_to_environment_name()
    {
        $this->actingAs($this->fullRightsUser());
        $this->get('/kennis')->assertInertia(fn (Assert $p) => $p->where('tenant.name', tenant('name')));

        Setting::put('general', ['company_name' => 'Foxsoft B.V.']);
        $this->get('/kennis')->assertInertia(fn (Assert $p) => $p->where('tenant.name', 'Foxsoft B.V.')->where('tenant.home_title', 'Foxsoft B.V.'));
    }
}
