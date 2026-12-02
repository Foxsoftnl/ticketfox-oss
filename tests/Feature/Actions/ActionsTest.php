<?php

namespace Tests\Feature\Actions;

use App\Actions\Tenants\SeedActionDefaults;
use App\Actions\Tenants\SeedAssetDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\ActionEvent;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\Location;
use App\Models\LookupValue;
use App\Models\MailAction;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\TicketEmail;
use App\Models\User;
use App\Services\ActionService;
use App\Services\TicketService;
use App\Support\MailHtml;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class ActionsTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array']);
        app(SeedTicketDefaults::class)();
        app(SeedActionDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $u = $this->fullRightsUser();
        $u->operatorGroups()->attach($this->group);
        $this->actingAs($u);
    }

    private function ticket(array $extra = []): Ticket
    {
        return app(TicketService::class)->save(new Ticket, array_merge([
            'line' => 1, 'caller_id' => Person::create(['last_name' => 'Jansen', 'first_name' => 'Sanne', 'email' => 'sanne@example.com'])->id, 'subject' => 'Kassa hangt',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $this->group->id, 'request' => '<p>De kassa start niet</p>',
        ], $extra), auth()->user());
    }

    public function test_events_are_off_by_default_and_confirmation_is_sent_when_active()
    {
        $t = $this->ticket();
        $this->assertSame(0, $t->emails()->count(), 'Standaard staan gebeurtenissen uit');

        ActionEvent::where('name', 'Aanmelden melding')->update(['active' => true]);
        $t = $this->ticket();
        $mail = $t->emails()->sole();
        $this->assertSame('sent', $mail->status);
        $this->assertSame('sanne@example.com', $mail->to);
        $this->assertSame("Nieuwe melding: {$t->number} Kassa hangt", $mail->subject);
        $this->assertStringContainsString('Beste Jansen, Sanne', html_entity_decode($mail->body));
        $this->assertStringContainsString('De kassa start niet', $mail->body);
        $this->assertTrue($t->actions()->where('type', 'system')->where('body', 'like', "'%' verzonden naar aanmelder (%@%)")->exists());
    }

    public function test_links_with_if_condition_choose_the_right_mail_and_escalation_triggers()
    {
        $storing = LookupValue::where('name', 'Storing')->value('id');
        $normal = MailAction::create(['name' => 'Bevestiging', 'to' => '[E-mail_aanmelder]', 'subject' => 'Bevestiging [Meldingnummer]', 'body' => '<p>Gewoon</p>']);
        $urgent = MailAction::create(['name' => 'Spoedbevestiging', 'to' => '[E-mail_aanmelder]', 'subject' => 'Spoed [Meldingnummer]', 'body' => '<p>Met spoed</p>']);
        $event = ActionEvent::create(['name' => 'Melding gemaakt', 'trigger' => 'created', 'active' => true]);

        // Koppelen vanaf beide kanten (tabbladen), met per koppeling een ALS-voorwaarde
        $this->post("/actiebeheer/gebeurtenissen/{$event->id}/mailacties", ['ids' => [$normal->id]])->assertSessionHasNoErrors();
        $this->post("/actiebeheer/acties/{$urgent->id}/gebeurtenissen", ['ids' => [$event->id]])->assertSessionHasNoErrors();
        $this->put("/actiebeheer/gebeurtenissen/{$event->id}/mailacties/{$urgent->id}", ['match' => 'all', 'conditions' => [['field' => 'ticket_type', 'op' => 'is', 'value' => (string) $storing]]])->assertSessionHasNoErrors();
        $this->put("/actiebeheer/gebeurtenissen/{$event->id}/mailacties/{$normal->id}", ['match' => 'all', 'conditions' => [['field' => 'ticket_type', 'op' => 'is_not', 'value' => (string) $storing]]])->assertSessionHasNoErrors();
        $links = $this->get("/actiebeheer/gebeurtenissen/{$event->id}")->viewData('page')['props']['links'];
        $this->assertSame(['Bevestiging', 'Spoedbevestiging'], array_column($links, 'name'));
        $this->assertStringContainsString('Soort melding is gelijk aan Storing', $links[1]['summary']);
        $this->assertSame([['id' => $event->id]], array_map(fn ($r) => ['id' => $r['id']], $this->get("/actiebeheer/acties/{$urgent->id}")->viewData('page')['props']['action']['events']));
        $this->getJson('/actiebeheer/zoek/acties?tabel=1&q=spoed')->assertJsonPath('rows.0.name', 'Spoedbevestiging');

        // Storing → alleen de spoedbevestiging; vraag → alleen de gewone (direct versturen, niet eerst ter controle openen)
        ActionService::$noReview = true;
        $t = $this->ticket();
        $this->assertSame(['Spoed '.$t->number], $t->emails()->pluck('subject')->all());
        $t2 = $this->ticket(['ticket_type_id' => LookupValue::where('name', 'Vraag')->value('id')]);
        $this->assertSame(['Bevestiging '.$t2->number], $t2->emails()->pluck('subject')->all());

        // Escaleren naar de tweede lijn is een eigen gebeurtenis
        $escalated = MailAction::create(['name' => 'Geëscaleerd', 'to' => '[E-mail_aanmelder]', 'subject' => 'Doorgezet [Meldingnummer]', 'body' => '<p>2e lijn</p>']);
        ActionEvent::create(['name' => 'Escaleren', 'trigger' => 'escalated', 'active' => true])->actions()->attach($escalated);
        OperatorGroup::where('id', $this->group->id)->update(['tasks' => ['first_line', 'second_line']]);
        app(TicketService::class)->save($t2->fresh(), ['subject' => 'Andere tekst'], auth()->user());
        $this->assertSame(1, $t2->emails()->count(), 'Gewone wijziging: geen escalatiemail');
        app(TicketService::class)->save($t2->fresh(), ['line' => 2], auth()->user());
        $this->assertTrue($t2->emails()->where('subject', 'Doorgezet '.$t2->number)->exists());

        ActionService::$noReview = false;

        // Ontkoppelen
        $this->delete("/actiebeheer/gebeurtenissen/{$event->id}/mailacties/{$normal->id}")->assertSessionHasNoErrors();
        $this->assertSame([$urgent->id], $event->actions()->pluck('mail_actions.id')->all());
    }

    public function test_asset_events_send_mail_on_assignment_with_if_condition()
    {
        app(SeedAssetDefaults::class)();
        $laptop = AssetType::where('name', 'PC / laptop')->firstOrFail();
        $mail = MailAction::create(['name' => 'Laptop uitgegeven', 'to' => '[E-mail_persoon]', 'subject' => '[Asset_ID] is aan je toegewezen', 'body' => '<p>[Middelsoort] [Toegewezen_aan]</p>']);
        $event = ActionEvent::query()->forceCreate(['name' => 'Asset toegewezen', 'subject' => 'asset', 'trigger' => 'asset_assigned', 'active' => true]);
        $event->actions()->attach($mail->id, ['conditions' => json_encode([['field' => 'assignment_kind', 'op' => 'is', 'value' => 'person']])]);
        $this->get("/actiebeheer/gebeurtenissen/{$event->id}")->assertInertia(fn ($p) => $p->where('values.subject', 'asset')
            ->where('links.0.summary', 'Toegewezen aan (soort) is gelijk aan Persoon'));

        $this->post('/assets', ['asset_type_id' => $laptop->id, 'number' => 'LAP-1', 'data' => ['merk' => 'Lenovo', 'type' => 'T14', 'serienummer' => 'S1']])->assertSessionHasNoErrors();
        $asset = Asset::where('number', 'LAP-1')->sole();
        $eva = Person::create(['last_name' => 'Jansen', 'first_name' => 'Eva', 'email' => 'eva@example.com']);
        $loc = Location::create(['name' => 'Alkmaar']);

        // Toewijzen aan een vestiging: ALS-voorwaarde (alleen persoon) → geen mail
        $this->post("/assets/{$asset->id}/toewijzen", ['kind' => 'location', 'id' => $loc->id])->assertRedirect();
        $this->assertFalse($asset->history()->where('event', 'mail')->exists());
        // Aan een persoon: mail naar die persoon, vastgelegd in de geschiedenis
        $this->post("/assets/{$asset->id}/toewijzen", ['kind' => 'person', 'id' => $eva->id])->assertRedirect();
        $h = $asset->history()->where('event', 'mail')->sole();
        $this->assertSame("'Laptop uitgegeven' verzonden naar eva@example.com", $h->new);
        // Melding-gebeurtenissen reageren niet op assets en andersom
        $this->assertSame(0, TicketEmail::count());
    }

    public function test_changed_to_condition_and_date_events()
    {
        ActionEvent::where('name', 'Melding gereedgemeld')->update(['active' => true]);
        $t = $this->ticket();
        app(TicketService::class)->save($t->fresh(), ['subject' => 'Andere omschrijving'], auth()->user());
        $this->assertSame(0, $t->emails()->count(), 'Geen gereedmelding bij een andere wijziging');
        app(TicketService::class)->save($t->fresh(), ['completed' => true], auth()->user());
        $this->assertSame(1, $t->emails()->count());

        // Kaartdatum: 7 dagen na gereed → één keer
        $mail = MailAction::create(['name' => 'Na 7 dagen', 'to' => '[E-mail_aanmelder]', 'subject' => 'Hoe ging het?', 'body' => '<p>Feedback</p>']);
        ActionEvent::create(['name' => '7 dagen na gereed', 'trigger' => 'date', 'date_field' => 'completed_at', 'date_offset' => 7])->actions()->attach($mail);
        $this->assertSame(0, app(ActionService::class)->runDateEvents());
        $this->travel(8)->days();
        $this->assertSame(1, app(ActionService::class)->runDateEvents());
        $this->assertSame(0, app(ActionService::class)->runDateEvents(), 'Maar één keer per melding');
    }

    public function test_missing_address_is_logged_as_failed()
    {
        ActionEvent::where('name', 'Aanmelden melding')->update(['active' => true]);
        $t = app(TicketService::class)->save(new Ticket, [
            'line' => 1, 'caller_name' => 'Onbekende beller', 'subject' => 'Zonder e-mail',
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'operator_group_id' => $this->group->id,
        ], auth()->user());
        $this->assertSame('failed', $t->emails()->sole()->status);
    }

    public function test_manual_mail_from_ticket_and_management_pages()
    {
        $t = $this->ticket();
        $draft = $this->getJson("/meldingen/{$t->id}/mail")->assertOk()->json();
        $this->assertSame('sanne@example.com', $draft['to']);
        $this->assertStringContainsString($t->number, $draft['subject']);

        $this->postJson("/meldingen/{$t->id}/mail", ['to' => 'sanne@example.com', 'subject' => 'Vraag', 'body' => '<p>Kun je herstarten?</p>'])->assertOk()->assertJson(['ok' => true]);
        // Ongeldig adres: uitleg terug naar het mailtabblad, geen melding via de sessie
        $this->postJson("/meldingen/{$t->id}/mail", ['to' => 'geen-adres', 'subject' => 'Vraag', 'body' => '<p>x</p>'])->assertStatus(422)
            ->assertJson(['ok' => false, 'title' => 'Ongeldig e-mailadres'])->assertSessionMissing('notice');
        $this->assertSame(1, $t->emails()->count());
        $this->assertCount(1, $this->get("/meldingen/{$t->id}")->viewData('page')['props']['ticket']['emails']);

        $this->get('/actiebeheer')->assertOk();
        $a = MailAction::first();
        $this->get("/actiebeheer/acties/{$a->id}")->assertOk();
        $this->put("/actiebeheer/acties/{$a->id}", ['name' => 'Bevestiging', 'lines' => [1], 'to' => '[E-mail_aanmelder]', 'subject' => 'Hoi [Naam_aanmelder]', 'body' => '<p>X</p>'])->assertSessionHasNoErrors();
        $this->postJson('/actiebeheer/voorbeeld', ['subject' => 'Hoi [Naam_aanmelder]', 'body' => '<p>[Meldingnummer]</p>'])->assertJsonFragment(['subject' => 'Hoi Jansen, Sanne']);

        $e = ActionEvent::first();
        $this->put("/actiebeheer/gebeurtenissen/{$e->id}", ['name' => 'X', 'lines' => [1, 2], 'trigger' => 'updated', 'match' => 'any', 'conditions' => [['field' => 'status', 'op' => 'changed']], 'actions' => [$a->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame('any', $e->fresh()->match);

        $this->actingAs(User::factory()->create());
        $this->get('/actiebeheer')->assertForbidden();
        $this->getJson("/meldingen/{$t->id}/mail")->assertForbidden();
    }

    public function test_mail_html_sanitizer_keeps_design_and_strips_code()
    {
        $out = MailHtml::clean('<html><head><style>td{color:red;background:url(javascript:alert(1))}</style><script>alert(1)</script></head>'
            .'<body onload="x()"><table width="600" style="background:#fff"><tr><td bgcolor="#f26514"><a href="javascript:alert(1)">a</a> <a href="https://foxsoft.nl">b</a>'
            .'<img src="https://x.nl/logo.png"><img src="data:image/png;base64,AAAA"><iframe src="https://evil"></iframe><form action="https://evil"><input></form></td></tr></table></body></html>');

        $this->assertStringContainsString('<table width="600" style="background:#fff">', $out);
        $this->assertStringContainsString('bgcolor="#f26514"', $out);
        $this->assertStringContainsString('<style>', $out);
        $this->assertStringContainsString('href="https://foxsoft.nl"', $out);
        $this->assertStringContainsString('src="data:image/png;base64,AAAA"', $out);
        foreach (['<script', 'onload', 'javascript:', '<iframe', '<form', '<input'] as $bad) {
            $this->assertStringNotContainsString($bad, $out);
        }
    }

    public function test_custom_html_action_is_sent_as_is_and_layout_wraps_editor_mails()
    {
        Mail::fake();
        $html = '<!doctype html><html><head><style>.k{color:#123456}</style></head><body><table><tr><td class="k">Melding [Meldingnummer] voor [Naam_aanmelder]</td></tr></table></body></html>';
        $this->post('/actiebeheer/acties', ['name' => 'Eigen ontwerp', 'lines' => [1, 2], 'to' => '[E-mail_aanmelder]', 'subject' => 'Ontwerp', 'format' => 'html', 'body' => $html.'<script>x</script>'])
            ->assertSessionHasNoErrors();
        $a = MailAction::where('name', 'Eigen ontwerp')->sole();
        $this->assertSame('html', $a->format);
        $this->assertStringNotContainsString('<script', $a->body);

        $t = $this->ticket();
        $preview = $this->postJson('/actiebeheer/voorbeeld', ['body' => $a->body, 'format' => 'html', 'ticket' => $t->number])->json('document');
        $this->assertStringContainsString("Melding {$t->number} voor Jansen, Sanne", $preview);
        $this->assertStringContainsString('.k{color:#123456}', $preview);

        $mail = app(ActionService::class)->send($t, ['to' => '[E-mail_aanmelder]', 'subject' => 'Ontwerp', 'body' => $a->body, 'format' => 'html'], auth()->user(), $a);
        $this->assertSame('html', $mail->format);
        $this->assertStringContainsString('<style>', $mail->body);

        // Huisstijl: [Inhoud] verplicht; editor-mails komen erin
        $this->put('/actiebeheer/opmaak', ['layout' => '<html><body><div class="x">zonder plek</div></body></html>'])->assertSessionHasErrors('layout');
        $this->put('/actiebeheer/opmaak', ['layout' => '<html><body><div id="huisstijl">[Omgeving]</div>[Inhoud]<p>Groet</p></body></html>'])->assertSessionHasNoErrors();
        $doc = $this->postJson('/actiebeheer/voorbeeld', ['body' => '<p>Hallo</p>', 'ticket' => $t->number])->json('document');
        $this->assertStringContainsString('<div id="huisstijl">', $doc);
        $this->assertMatchesRegularExpression('#<p>Hallo</p>\s*<p>Groet</p>#', $doc);
        $this->put('/actiebeheer/opmaak', ['layout' => ''])->assertSessionHasNoErrors();
        $std = $this->postJson('/actiebeheer/voorbeeld', ['body' => '<p>Hallo</p>', 'ticket' => $t->number])->json('document');
        $this->assertStringContainsString('<!--[if mso]>', $std, 'Outlook classic: Office-instellingen blijven staan');
        $this->assertMatchesRegularExpression('/<p style="[^"]*font-family[^"]*">Hallo<\/p>/', $std, 'CSS inline voor Outlook/Gmail');
        $this->assertStringNotContainsString('huisstijl', $this->postJson('/actiebeheer/voorbeeld', ['body' => '<p>Hallo</p>'])->json('document'));
    }
}
