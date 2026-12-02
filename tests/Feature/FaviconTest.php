<?php

namespace Tests\Feature;

use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class FaviconTest extends TestCase
{
    use InteractsWithTenant;

    protected function tearDown(): void
    {
        $this->tenant->update(['primary_color' => null]);
        parent::tearDown();
    }

    public function test_favicon_follows_the_environment_color()
    {
        $this->tenant->update(['primary_color' => '#1d4ed8']);
        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('data:image/svg+xml,', $html);
        $this->assertStringContainsString(rawurlencode('fill="#1d4ed8"'), $html, 'Steel in de huisstijlkleur');
        $this->assertStringNotContainsString('href="/favicon.svg"', $html);

        // Standaardkleur: gewoon het TicketFox-icoon
        $this->tenant->update(['primary_color' => null]);
        $this->assertStringContainsString('href="/favicon.svg"', $this->get('/login')->getContent());
    }
}
