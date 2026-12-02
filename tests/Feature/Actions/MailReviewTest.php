<?php

namespace Tests\Feature\Actions;

use App\Actions\Tenants\SeedActionDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\ActionEvent;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\MailAction;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Problem;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ActionService;
use App\Services\TicketService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class MailReviewTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array']);
        Storage::fake('local');
        app(SeedTicketDefaults::class)();
        app(SeedActionDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $u = $this->fullRightsUser();
        $u->operatorGroups()->attach($this->group);
        $this->actingAs($u);
        ActionEvent::where('name', 'Melding gereedgemeld')->update(['active' => true, 'review' => true]);
    }

    private function ticket(string $name, array $extra = []): Ticket
    {
        return app(TicketService::class)->save(new Ticket, array_merge([
            'line' => 1, 'caller_id' => Person::create(['last_name' => $name, 'first_name' => 'Test', 'email' => strtolower($name).'@example.com'])->id,
            'subject' => 'Storing '.$name, 'operator_group_id' => $this->group->id, 'request' => '<p>Iets werkt niet</p>',
        ], $extra), auth()->user());
    }

    public function test_completion_by_operator_opens_mail_instead_of_sending_and_mail_can_be_sent_with_attachment()
    {
        $t = $this->ticket('Jansen');
        $this->put("/meldingen/{$t->id}", ['line' => 1, 'caller_id' => $t->caller_id, 'subject' => $t->subject, 'operator_group_id' => $this->group->id,
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id'),
            'completed' => true, 'action' => '<p>Opgelost: printer vervangen</p>'])->assertSessionHasNoErrors();
        $this->assertNotNull($t->fresh()->completed_at);
        $this->assertSame(0, $t->emails()->count(), 'Niet direct verstuurd: eerst tonen');

        // Volgende pagina: de mail staat klaar om te openen (eenmalig)
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('mailReview.0.ticket_id', $t->id));
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('mailReview', []));

        $actionId = ActionEvent::where('name', 'Melding gereedgemeld')->first()->actions()->value('mail_actions.id');
        $this->get("/meldingen/{$t->id}/mail/opstellen?actie={$actionId}")->assertInertia(fn (Assert $p) => $p->component('tickets/mail')
            ->where('draft.template_id', $actionId)->where('draft.to', 'jansen@example.com'));

        $att = $this->postJson("/meldingen/{$t->id}/bijlagen", ['files' => [UploadedFile::fake()->create('rapport.pdf', 20, 'application/pdf')], 'visible' => 1])->json('0.id');
        $this->postJson("/meldingen/{$t->id}/mail", ['to' => 'jansen@example.com', 'subject' => 'Gereed', 'body' => '<p>Klaar</p>', 'template_id' => $actionId,
            'attachment_ids' => [$att], 'reason' => 'Gebeurtenis: Melding gereedgemeld'])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('sent', $t->emails()->sole()->status);
        $this->assertCount(1, app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getAttachments());
    }

    public function test_major_close_wizard_composes_one_mail_for_all_callers()
    {
        $major = $this->ticket('Major', ['is_major' => true]);
        $a = $this->ticket('Aap', ['major_ticket_id' => $major->id]);
        $b = $this->ticket('Beer', ['major_ticket_id' => $major->id]);
        $gereed = LookupValue::query()->list('statuses')->where('name', 'Gereed')->value('id');

        $r = $this->postJson("/meldingen/{$major->id}/major/afmelden", ['status_id' => $gereed, 'action' => '<p>Opgelost</p>', 'mail' => 'compose'])->assertOk()->json();
        $this->assertSame(2, $r['changed']);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $r['ids']);
        $this->assertSame(0, $a->emails()->count() + $b->emails()->count(), 'Geen losse gebeurtenismails bij zelf opstellen');

        $this->get("/meldingen/{$major->id}/mail/opstellen?gekoppeld={$a->id},{$b->id}")->assertInertia(fn (Assert $p) => $p->has('linked', 2)
            ->where('draft.to', '[E-mail_aanmelder]'));
        $this->postJson("/meldingen/{$major->id}/major/mail", ['ids' => [$a->id, $b->id], 'subject' => 'Melding [Meldingnummer] is opgelost',
            'body' => '<p>Beste [Naam_aanmelder], de storing is verholpen.</p>'])->assertOk()->assertJson(['sent' => 2]);
        $ma = $a->emails()->sole();
        $this->assertSame('aap@example.com', $ma->to);
        $this->assertSame("Melding {$a->number} is opgelost", $ma->subject);
        $this->assertStringContainsString('Aap, Test', html_entity_decode($ma->body));
        $this->assertSame('beer@example.com', $b->emails()->sole()->to);
    }

    public function test_problem_close_wizard_completes_open_tickets_and_composes_one_mail()
    {
        $problem = Problem::create(['subject' => 'Wifi instabiel', 'known_error' => true]);
        $a = $this->ticket('Aap');
        $b = $this->ticket('Beer');
        Ticket::whereKey([$a->id, $b->id])->update(['problem_id' => $problem->id]);
        $a->refresh();
        $other = $this->ticket('Cobra');
        $gereed = LookupValue::query()->list('statuses')->where('name', 'Gereed')->value('id');

        $r = $this->postJson("/problemen/{$problem->id}/meldingen/afmelden", ['status_id' => $gereed, 'action' => '<p>Firmware bijgewerkt</p>', 'mail' => 'compose'])->assertOk()->json();
        $this->assertSame(2, $r['changed']);
        $this->assertNotNull($a->fresh()->completed_at);
        $this->assertNull($other->fresh()->completed_at, 'Niet-gekoppelde melding blijft');
        $this->assertSame(0, $a->emails()->count() + $b->emails()->count());

        $this->get("/meldingen/{$a->id}/mail/opstellen?probleem={$problem->id}&gekoppeld={$a->id},{$b->id},{$other->id}")
            ->assertInertia(fn (Assert $p) => $p->has('linked', 2)->where('problem.id', $problem->id));
        $this->postJson("/meldingen/{$a->id}/major/mail", ['problem_id' => $problem->id, 'ids' => [$a->id, $b->id, $other->id],
            'subject' => 'Opgelost', 'body' => '<p>Beste [Naam_aanmelder]</p>'])->assertOk()->assertJson(['sent' => 2]);
        $this->assertSame(0, $other->emails()->count());

        // Gereedmelding is ook los te kiezen in het puntjesmenu naast Status
        $this->getJson("/meldingen/{$other->id}/mail")->assertJsonFragment(['name' => 'Gereedmelding → Aanmelder']);
    }

    public function test_event_mail_by_operator_always_opens_first_even_without_review_setting()
    {
        ActionEvent::where('name', 'Melding gereedgemeld')->update(['active' => true, 'review' => false]);
        $t = $this->ticket('Pietersen');
        $this->put("/meldingen/{$t->id}", ['line' => 1, 'caller_id' => $t->caller_id, 'subject' => $t->subject, 'operator_group_id' => $this->group->id,
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id'),
            'completed' => true, 'action' => '<p>Klaar</p>'])->assertSessionHasNoErrors();
        $this->assertSame(0, $t->emails()->count());
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('mailReview.0.ticket_id', $t->id));
    }

    public function test_internal_notification_is_sent_directly_with_details_but_not_to_the_operator_who_made_the_change()
    {
        $urgent = LookupValue::query()->list('urgencies')->value('id');
        $mail = MailAction::create(['name' => 'Nieuwe melding → Servicedesk', 'to' => 'servicedesk@example.com, '.auth()->user()->email, 'active' => true,
            'subject' => 'Nieuw: [Meldingnummer]', 'body' => '<p>[Aangemaakt_door] | [Urgentie] | [Object] | [Telefoon_aanmelder] | groet [Voornaam_behandelaar] | [Link_portaal]</p>[Verzoek]']);
        ActionEvent::create(['name' => 'Nieuwe melding intern', 'trigger' => 'created', 'active' => true, 'conditions' => [['field' => 'urgency', 'op' => 'is', 'value' => (string) $urgent]]])
            ->actions()->attach($mail);
        $self = MailAction::create(['name' => 'Gewijzigd → mij', 'to' => auth()->user()->email, 'active' => true, 'subject' => 'Gewijzigd', 'body' => '<p>[Laatste_actie_intern]</p>']);
        ActionEvent::create(['name' => 'Gewijzigd intern', 'trigger' => 'updated', 'active' => true])->actions()->attach($self);

        $t = $this->ticket('Klaassen', ['urgency_id' => $urgent, 'caller_phone' => '0612345678']);
        $sent = $t->emails()->sole();
        $this->assertSame('sent', $sent->status, 'Interne mail gaat direct, niet eerst tonen');
        $this->assertStringContainsString(auth()->user()->name, $sent->body);
        $this->assertStringContainsString('0612345678', $sent->body);
        $this->assertStringContainsString('/portaal/meldingen/'.$t->id, $sent->body);
        $this->assertStringContainsString('groet '.ActionService::firstName(auth()->user()), $sent->body);
        $this->assertSame('Eva', ActionService::firstName(new User(['name' => 'Jansen, Eva'])));
        $this->assertSame('Piet', ActionService::firstName(new User(['name' => 'Piet Post'])));
        // Selfserviceportal: de ingelogde gebruiker is een persoon (aanmelder), geen behandelaar → leeg, geen fout (gaf een 500)
        $this->assertSame('', ActionService::firstName(new Person(['first_name' => 'Jos'])));
        $this->actingAs(Person::first() ?? Person::factory()->create(), 'portal');
        $this->assertIsString(app(ActionService::class)->values(Ticket::find($t->id)->setRelation('operator', null))['Voornaam_behandelaar']);
        $this->actingAs($this->user ?? User::first());
        $this->assertSame('Test', app(ActionService::class)->values($t)['Voornaam_aanmelder']);
        $this->assertSame('Jos', ActionService::firstNameOf('Alblas, Jos'));
        $this->assertSame('Meldingsbevestiging → Aanmelder', ActionService::confirmationAction(1)?->name);
        $this->assertSame('Test Klaassen', app(ActionService::class)->values($t)['Volledige_naam_aanmelder']);
        $this->assertSame('Jos Alblas', ActionService::fullName(new Ticket(['caller_name' => 'Alblas, Jos'])));
        $this->assertSame('', ActionService::firstNameOf('info@example.com'));
        $this->assertStringContainsString('Iets werkt niet', $sent->body);

        // Eigen wijziging: geen mail aan jezelf; een reactie van de aanmelder in het portaal wel
        app(TicketService::class)->save($t->fresh(), ['action' => '<p>Intern bekeken</p>', 'action_internal' => true], auth()->user());
        $this->assertSame(1, $t->emails()->count());
        $t->actions()->create(['type' => 'action', 'visible_to_caller' => true, 'body' => '<p>Nieuwe reactie</p>']);
        $t->actions()->create(['type' => 'action', 'visible_to_caller' => true, 'body' => '<p>Laatste reactie</p>']);
        app(ActionService::class)->callerReacted($t->fresh());
        $last = $t->emails()->latest('id')->first();
        $this->assertSame('Gewijzigd', $last->subject);
        $this->assertStringContainsString('Laatste reactie', $last->body);
        $this->assertStringNotContainsString('Nieuwe reactie', $last->body);
    }

    public function test_internal_notification_is_not_sent_for_own_change_when_operator_is_also_the_caller()
    {
        $me = auth()->user();
        $own = MailAction::create(['name' => 'Bijgewerkt → mij', 'to' => $me->email, 'active' => true, 'subject' => 'Bijgewerkt', 'body' => '<p>[Meldingnummer]</p>']);
        ActionEvent::create(['name' => 'Bijgewerkt intern', 'trigger' => 'updated', 'active' => true])->actions()->attach($own);
        // Testmelding met jezelf als aanmelder (zelfde e-mailadres)
        $caller = Person::create(['last_name' => 'Zelf', 'first_name' => 'Ik', 'email' => $me->email]);
        $t = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $caller->id, 'subject' => 'Test', 'operator_group_id' => $this->group->id,
            'request' => '<p>Test</p>'], $me);

        ActionService::$noReview = true; // zoals de afmeldmagiër
        try {
            app(TicketService::class)->save($t->fresh(), ['action' => '<p>Afgehandeld</p>', 'action_internal' => true], $me);
        } finally {
            ActionService::$noReview = false;
        }
        $this->assertSame(0, $t->emails()->where('subject', 'Bijgewerkt')->count(), 'Eigen wijziging: geen interne mail aan jezelf');
        $this->assertSame([], session('mail_review', []) ? array_filter(session('mail_review'), fn ($r) => $r['action_id'] === $own->id) : []);
    }

    private function completeData(Ticket $t, array $extra = []): array
    {
        return array_merge(['line' => 1, 'caller_id' => $t->caller_id, 'subject' => $t->subject, 'operator_group_id' => $this->group->id,
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id')], $extra);
    }

    /** Nieuwe melding via de werkplek (HTTP, met sessie): zoals een behandelaar hem opslaat. */
    private function create(string $name, array $extra = []): Ticket
    {
        $caller = Person::create(['last_name' => $name, 'first_name' => 'Test', 'email' => strtolower($name).'@example.com']);
        $this->post('/meldingen', array_merge($this->completeData(new Ticket(['caller_id' => $caller->id, 'subject' => 'Storing '.$name])),
            ['request' => '<p>Iets werkt niet</p>'], $extra))->assertSessionHasNoErrors();

        return Ticket::latest('id')->first();
    }

    public function test_confirmation_asks_first_when_created_by_operator_and_is_sent_directly_from_portal_or_mail_import()
    {
        ActionEvent::where('name', 'Aanmelden melding')->update(['active' => true]);
        $t = $this->create('Vragen');
        $this->assertSame(0, $t->emails()->count());
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('mailReview.0.ticket_id', $t->id)->where('mailReview.0.ask', true)
            ->where('mailReview.0.name', 'Meldingsbevestiging → Aanmelder'));

        // Zonder behandelaar (portaal, mailimport): direct versturen
        $auto = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $t->caller_id, 'subject' => 'Via portaal', 'operator_group_id' => $this->group->id, 'request' => '<p>Hulp</p>'], null);
        $this->assertSame('sent', $auto->emails()->sole()->status);

        // Instelbaar: automatisch niet versturen, door een behandelaar direct
        $event = ActionEvent::where('name', 'Aanmelden melding')->first();
        $action = $event->actions()->first();
        $this->put("/actiebeheer/gebeurtenissen/{$event->id}/mailacties/{$action->id}", ['match' => 'all', 'conditions' => [], 'operator_mode' => 'send', 'auto_mode' => 'skip'])
            ->assertSessionHasNoErrors();
        $auto2 = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $t->caller_id, 'subject' => 'Via mail', 'operator_group_id' => $this->group->id, 'request' => '<p>Hulp</p>'], null);
        $this->assertSame(0, $auto2->emails()->count());
        $direct = $this->create('Direct');
        $this->assertSame('sent', $direct->emails()->sole()->status);
        $this->get("/actiebeheer/gebeurtenissen/{$event->id}")->assertInertia(fn (Assert $p) => $p->where('links.0.operator_mode', 'send')->where('links.0.auto_mode', 'skip'));
    }

    public function test_new_ticket_saved_as_completed_proposes_completion_mail_instead_of_confirmation_and_closed_neither()
    {
        ActionEvent::where('name', 'Aanmelden melding')->update(['active' => true]);
        // Zoals in productie: Gereedmelden als eigen soort gebeurtenis
        ActionEvent::where('name', 'Melding gereedgemeld')->update(['trigger' => 'completed', 'conditions' => []]);
        $done = MailAction::where('name', 'Gereedmelding → Aanmelder')->value('id');
        $confirm = MailAction::where('name', 'Meldingsbevestiging → Aanmelder')->value('id');

        $t = $this->create('Telefoon', ['completed' => true, 'action' => '<p>Telefonisch opgelost</p>']);
        $this->assertNotNull($t->completed_at);
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->has('mailReview', 1)->where('mailReview.0.action_id', $done));

        $c = $this->create('Afgemeld', ['closed' => true, 'action' => '<p>Direct afgemeld</p>']);
        $this->assertNotNull($c->closed_at);
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('mailReview', []));
        $this->assertSame(0, $c->emails()->count() + $t->emails()->count());
        $this->assertNotSame($confirm, $done);
    }

    public function test_not_changed_to_condition_is_the_opposite_of_changed_to()
    {
        $wait = (string) LookupValue::query()->list('statuses')->value('id');
        $other = (string) LookupValue::query()->list('statuses')->where('id', '!=', $wait)->value('id');
        $t = new Ticket(['status_id' => $wait]);
        $svc = app(ActionService::class);
        $cond = fn (string $op) => [['field' => 'status', 'op' => $op, 'value' => $wait]];
        // Overgang naar de status: changed_to waar, not_changed_to niet
        $this->assertTrue($svc->conditionsMatch($cond('changed_to'), 'all', $t, ['status_id' => $other], false));
        $this->assertFalse($svc->conditionsMatch($cond('not_changed_to'), 'all', $t, ['status_id' => $other], false));
        // Stond al op die status (bv. tweede reactie): wel mailen via not_changed_to
        $this->assertFalse($svc->conditionsMatch($cond('changed_to'), 'all', $t, ['status_id' => $wait], false));
        $this->assertTrue($svc->conditionsMatch($cond('not_changed_to'), 'all', $t, ['status_id' => $wait], false));
        $this->assertSame('Status is niet gewijzigd naar '.LookupValue::find($wait)->name, ActionService::conditionSummary($cond('not_changed_to'), 'all'));
    }
}
