<?php

namespace Tests\Feature\Platform;

use App\Models\Tenant;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class TenantResolverCacheTest extends TestCase
{
    use InteractsWithTenant;

    protected function tearDown(): void
    {
        DomainTenantResolver::$shouldCache = false;
        parent::tearDown();
    }

    public function test_cached_environment_is_forgotten_when_it_changes()
    {
        tenancy()->end();
        DomainTenantResolver::$shouldCache = true;
        $resolve = fn () => app(DomainTenantResolver::class)->resolve('test');

        $this->assertSame('active', $resolve()->status);
        Tenant::query()->whereKey('test')->toBase()->update(['status' => 'suspended']);
        $this->assertSame('active', $resolve()->status, 'uit de cache');

        Tenant::find('test')->update(['status' => 'suspended']);
        $this->assertSame('suspended', $resolve()->status, 'na wijzigen opnieuw opgehaald');

        Tenant::find('test')->update(['status' => 'active']);
        $this->assertSame('active', $resolve()->status);
    }
}
