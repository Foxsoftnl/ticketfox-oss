<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Change;
use App\Models\KnowledgeItem;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** ticketfox:demo vult een omgeving met voorbeeldgegevens (via de gewone services, dus met nummers en tijdlijn). */
class DemoDataTest extends TestCase
{
    use InteractsWithTenant;

    public function test_demo_command_fills_an_environment_with_example_data()
    {
        $this->artisan('ticketfox:demo', ['tenant' => 'test', '--password' => 'demo-wachtwoord-123'])->assertSuccessful();
        tenancy()->initialize($this->tenant);

        $this->assertGreaterThanOrEqual(20, Ticket::count());
        $this->assertTrue(Ticket::where('is_major', true)->whereHas('linkedTickets')->exists());
        $this->assertTrue(Ticket::where('line', 2)->exists() && Ticket::whereNotNull('closed_at')->exists());
        $this->assertGreaterThanOrEqual(5, Change::count());
        $this->assertTrue(Change::where('phase', 'closed')->exists() && Change::where('phase', 'progress')->exists());
        $this->assertTrue(Problem::where('known_error', true)->exists());
        $this->assertGreaterThanOrEqual(20, Asset::count());
        $this->assertGreaterThanOrEqual(15, Person::count());
        $this->assertGreaterThanOrEqual(6, KnowledgeItem::where('is_news', false)->count());
        $this->assertSame(0, Person::where('email', 'not like', '%@acme.example')->count());

        // Datums verspreid over de afgelopen weken, niet in de toekomst
        $this->assertTrue(Ticket::min('created_at') < now()->subWeeks(2));
        $this->assertFalse(Ticket::where('created_at', '>', now()->addMinute())->exists());

        $demo = User::where('email', 'demo@acme.example')->firstOrFail();
        $this->assertTrue(Hash::check('demo-wachtwoord-123', $demo->password));
        $this->assertTrue($demo->permits('tickets.close', 'write'));
        $this->assertSame('en', $demo->preference('language'));

        // Kaarten openen zonder fouten
        $this->actingAs($demo);
        $this->get('/meldingen/'.Ticket::where('is_major', true)->value('id'))->assertOk();
        $this->get('/wijzigingen/'.Change::where('phase', 'progress')->value('id'))->assertOk();

        // Tweede keer zonder --fresh: weigeren
        $this->artisan('ticketfox:demo', ['tenant' => 'test'])->assertFailed();
    }
}
