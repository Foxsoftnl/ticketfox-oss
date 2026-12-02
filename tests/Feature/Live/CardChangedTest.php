<?php

namespace Tests\Feature\Live;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Events\CardChanged;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\LiveUpdates;
use Illuminate\Support\Facades\Event;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Wijziging door de klant (portaal of e-mail) geeft ook de balk "gewijzigd door …" bij behandelaars, met wie het was. */
class CardChangedTest extends TestCase
{
    use InteractsWithTenant;

    public function test_customer_reply_in_portal_and_by_mail_names_the_customer()
    {
        app(SeedTicketDefaults::class)();
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $sanne = Person::create(['first_name' => 'Sanne', 'last_name' => 'Jansen', 'email' => 'sanne@example.com', 'ssp_access' => true]);
        $t = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $sanne->id, 'subject' => 'Printer', 'operator_group_id' => $group->id, 'request' => '<p>Kapot</p>'], null);
        app(LiveUpdates::class)->flush();

        Event::fake([CardChanged::class]);
        $this->actingAs($sanne, 'portal')->post("/portaal/meldingen/{$t->id}/reactie", ['message' => 'Nog steeds kapot'])->assertSessionHasNoErrors();
        Event::assertDispatched(CardChanged::class, fn (CardChanged $e) => $e->by === $sanne->display_name.' (via het selfserviceportal)'
            && in_array("/meldingen/{$t->id}", array_column($e->cards, 'url'), true));

        // Mailimport (zonder ingelogde gebruiker): eigen afzender in plaats van "Systeem"
        $t->actions()->create(['type' => 'action', 'visible_to_caller' => true, 'body' => '<p>Per mail</p>']);
        app(LiveUpdates::class)->flush('Mailimport');
        Event::assertDispatched(CardChanged::class, fn (CardChanged $e) => $e->by === 'Mailimport');
    }
}
