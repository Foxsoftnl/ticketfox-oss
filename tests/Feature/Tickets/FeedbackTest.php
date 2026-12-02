<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\ActionEvent;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\FeedbackService;
use App\Services\TicketService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/** Feedback (klanttevredenheid): mail na X dagen gereed, openbare pagina, één keer, beoordeling op de behandelaar. */
class FeedbackTest extends TestCase
{
    use InteractsWithTenant;

    private User $operator;

    private Person $caller;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line']]);
        $this->operator = $this->fullRightsUser();
        $this->operator->operatorGroups()->attach($this->group);
        $this->actingAs($this->operator);
        $this->caller = Person::create(['first_name' => 'Eva', 'last_name' => 'Jansen', 'email' => 'eva@example.com']);
    }

    private function enable(array $extra = []): void
    {
        Setting::put('tickets.general', array_merge(app(TicketService::class)->settings(), ['feedback_enabled' => true, 'feedback_comment_required_max' => 3], $extra));
    }

    private function completed(\DateTimeInterface $at): Ticket
    {
        $t = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $this->caller->id, 'subject' => 'Printer doet het niet',
            'operator_group_id' => $this->group->id, 'operator_id' => $this->operator->id], $this->operator);
        $t->forceFill(['completed_at' => $at])->saveQuietly();

        return $t->fresh();
    }

    public function test_enabling_creates_action_and_date_event_and_mail_goes_once_after_seven_days()
    {
        Mail::fake();
        $old = $this->completed(now()->subDays(20));
        $v = app(TicketService::class)->settings();
        $this->put('/instellingen/meldingen-algemeen', array_merge($v, ['feedback_enabled' => true, 'feedback_comment_required_max' => 3]))->assertSessionHasNoErrors();

        $event = ActionEvent::where('name', FeedbackService::EVENT_NAME)->firstOrFail();
        $this->assertTrue($event->active);
        $this->assertSame(['date', 'completed_at', 7], [$event->trigger, $event->date_field, $event->date_offset]);
        $action = $event->actions()->firstOrFail();
        $this->assertStringContainsString('[Feedback_sterren]', $action->body);

        // Een melding die nu 7 dagen gereed is (na het aanzetten aan de beurt), maar geen oude
        $event->forceFill(['updated_at' => now()->subDays(8)])->saveQuietly();
        $due = $this->completed(now()->subDays(7)->subMinutes(3));
        $tooEarly = $this->completed(now()->subDays(6));
        $this->artisan('actions:date-events', ['--tenant' => 'test'])->assertSuccessful();
        $this->assertNotNull($due->fresh()->feedback_requested_at);
        $this->assertSame($this->operator->id, $due->fresh()->feedback_operator_id);
        $this->assertNull($tooEarly->fresh()->feedback_requested_at);
        $this->assertNull($old->fresh()->feedback_requested_at, 'Aanzetten mailt geen oude meldingen');
        $mail = $due->emails()->latest('id')->firstOrFail();
        $this->assertStringContainsString('/feedback/', $mail->body);
        $this->assertStringContainsString('&#9733;', $mail->body);
        $this->assertStringNotContainsString(FeedbackService::MARKER, $mail->body);

        // Nog een run: niet opnieuw. Uitzetten zet de gebeurtenis uit.
        $this->artisan('actions:date-events', ['--tenant' => 'test'])->assertSuccessful();
        $this->assertSame(1, $due->emails()->count());
        $this->put('/instellingen/meldingen-algemeen', array_merge(app(TicketService::class)->settings(), ['feedback_enabled' => false]))->assertSessionHasNoErrors();
        $this->assertFalse($event->fresh()->active);
    }

    public function test_public_page_rating_comment_rules_one_time_and_operator_rating()
    {
        $this->enable();
        $t = $this->completed(now()->subDays(7));
        $token = Str::random(40);
        $t->forceFill(['feedback_requested_at' => now(), 'feedback_token_hash' => hash('sha256', $token), 'feedback_operator_id' => $this->operator->id])->saveQuietly();

        auth('web')->logout();
        $this->get("/feedback/{$token}?sterren=2")->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('feedback')->where('state', 'open')->where('stars', 2)->where('commentRequiredMax', 3));
        $this->get('/feedback/'.Str::random(40))->assertInertia(fn (Assert $p) => $p->where('state', 'invalid'));

        // 1–3 sterren: toelichting verplicht
        $this->post("/feedback/{$token}", ['rating' => 2])->assertSessionHasErrors('comment');
        $this->post("/feedback/{$token}", ['rating' => 2, 'comment' => 'Duurde lang'])->assertRedirect("/feedback/{$token}");
        $this->assertSame(2, $t->fresh()->feedback_rating);

        // Eén keer: een tweede poging verandert niets
        $this->post("/feedback/{$token}", ['rating' => 5])->assertRedirect("/feedback/{$token}");
        $this->assertSame(2, $t->fresh()->feedback_rating);
        $this->get("/feedback/{$token}")->assertInertia(fn (Assert $p) => $p->where('state', 'done')->where('given.rating', 2));

        $this->assertSame(['average' => 2.0, 'count' => 1], FeedbackService::ratingFor($this->operator));

        // Op de melding en in de Sterrenparade
        $this->actingAs($this->operator);
        $this->get("/meldingen/{$t->id}")->assertInertia(fn (Assert $p) => $p->where('ticket.feedback.rating', 2)->where('ticket.feedback.comment', 'Duurde lang'));
        $this->get('/meldingen/sterrenparade')->assertInertia(fn (Assert $p) => $p->has('rows', 1)->where('rows.0.cells.feedback', '★★☆☆☆'));
    }

    public function test_link_expires_seven_days_after_sending_and_four_stars_need_no_comment()
    {
        $this->enable();
        $t = $this->completed(now()->subDays(20));
        $token = Str::random(40);
        $t->forceFill(['feedback_requested_at' => now()->subDays(8), 'feedback_token_hash' => hash('sha256', $token)])->saveQuietly();
        auth('web')->logout();
        $this->get("/feedback/{$token}")->assertInertia(fn (Assert $p) => $p->where('state', 'expired'));
        $this->post("/feedback/{$token}", ['rating' => 4])->assertNotFound();

        $t->forceFill(['feedback_requested_at' => now()->subDays(6)])->saveQuietly();
        $this->post("/feedback/{$token}", ['rating' => 4])->assertRedirect();
        $this->assertSame(4, $t->fresh()->feedback_rating);
    }
}
