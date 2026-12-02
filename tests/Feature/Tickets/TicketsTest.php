<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class TicketsTest extends TestCase
{
    use InteractsWithTenant;

    private User $admin;

    private OperatorGroup $first;

    private OperatorGroup $second;

    private Person $caller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->first = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line']]);
        $this->second = OperatorGroup::create(['name' => 'Tweede lijn', 'tasks' => ['second_line']]);
        app(SeedTicketDefaults::class)();
        $this->admin = $this->fullRightsUser();
        $this->admin->operatorGroups()->attach([$this->first->id, $this->second->id]);
        $this->caller = Person::create(['last_name' => 'Jansen', 'first_name' => 'Sanne', 'number' => '0000042']);
        $this->actingAs($this->admin);
    }

    private function lv(string $name): int
    {
        return LookupValue::where('name', $name)->value('id');
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'line' => 1, 'caller_id' => $this->caller->id, 'subject' => 'Kassa start niet',
            'ticket_type_id' => $this->lv('Storing'), 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'impact_id' => $this->lv('Team'), 'urgency_id' => $this->lv('Kritiek'),
            'request' => '<p>Hij doet het niet <script>alert(1)</script></p>',
        ], $extra);
    }

    public function test_new_ticket_reserves_number_and_saves_with_it()
    {
        $page = $this->get('/meldingen/nieuw?lijn=1')->assertOk();
        $number = $page->viewData('page')['props']['values']['reserved_number'];
        $this->assertMatchesRegularExpression('/^\d{2} \d{2} \d{2} \d{3}$/', $number);

        // Een tweede nieuwe kaart krijgt een ander nummer (gereserveerd, niet hergebruikt)
        $other = $this->get('/meldingen/nieuw?lijn=1')->viewData('page')['props']['values']['reserved_number'];
        $this->assertNotSame($number, $other);

        $this->post('/meldingen', $this->payload(['reserved_number' => $number]))->assertSessionHasNoErrors();
        $this->assertSame($number, Ticket::sole()->number);
    }

    public function test_priority_deadline_group_and_sanitized_request()
    {
        $this->post('/meldingen', $this->payload())->assertSessionHasNoErrors();
        $t = Ticket::sole();

        $matrix = Setting::get('tickets.priority_matrix');
        $this->assertSame($matrix[$this->lv('Kritiek')][$this->lv('Team')], $t->priority_id);
        $this->assertSame('P2', $t->priority->name);
        $this->assertNotNull($t->deadline_at);
        $this->assertSame('Nieuw', $t->status->name);
        $this->assertStringNotContainsString('<script', $t->actions()->first()->body);
    }

    public function test_required_fields_are_enforced()
    {
        $this->post('/meldingen', ['line' => 1])->assertSessionHasErrors(['caller_id', 'subject', 'ticket_type_id', 'category_id', 'impact_id', 'urgency_id']);
    }

    public function test_object_completion_prefers_exact_and_shortest_name()
    {
        $type = AssetType::create(['name' => 'Applicatie']);
        foreach (['ticketfox.cloud', 'TicketFox'] as $n) {
            Asset::create(['asset_type_id' => $type->id, 'number' => $n, 'data' => []]);
        }
        $this->getJson('/meldingen/aanvullen?veld=object&begin=TicketF')->assertJsonPath('0.text', 'TicketFox');
        $this->getJson('/meldingen/aanvullen?veld=object&begin=ticketfox')->assertJsonPath('0.text', 'TicketFox');
    }

    public function test_object_can_be_required_and_filled_without_asset_card()
    {
        Setting::put('tickets.fields.1', ['fields' => ['asset_id' => ['required' => 'always']]]);
        $this->post('/meldingen', $this->payload())->assertSessionHasErrors('asset_id');

        $free = LookupValue::create(['list' => 'objects_without_asset', 'name' => 'Bestelling']);
        $this->post('/meldingen', $this->payload(['object_value_id' => $free->id]))->assertSessionHasNoErrors();
        $this->assertSame($free->id, Ticket::sole()->object_value_id);

        // Aanvullen in het objectveld: alleen met vrij=1 (meldingen), met negatieve id
        $this->getJson('/meldingen/aanvullen?veld=object&begin=bes&vrij=1')->assertJsonFragment(['id' => -$free->id, 'text' => 'Bestelling']);
        $this->getJson('/meldingen/aanvullen?veld=object&begin=bes')->assertJsonMissing(['text' => 'Bestelling']);
    }

    public function test_escalation_requires_second_line_group_and_logs_action()
    {
        $this->post('/meldingen', $this->payload(['operator_group_id' => $this->first->id]));
        $t = Ticket::sole();

        $this->put("/meldingen/{$t->id}", $this->payload(['line' => 2, 'operator_group_id' => $this->first->id]))->assertSessionHasErrors('operator_group_id');
        $this->put("/meldingen/{$t->id}", $this->payload(['line' => 2, 'operator_group_id' => $this->second->id]))->assertSessionHasNoErrors();

        $t->refresh();
        $this->assertSame(2, $t->line);
        $this->assertNotNull($t->escalated_at);
        $this->assertTrue($t->actions()->where('type', 'system')->where('body', 'like', 'Geëscaleerd%')->exists());
    }

    public function test_deescalation_reason_can_be_required()
    {
        Setting::put('tickets.general', ['deescalation_reason' => true]);
        $this->post('/meldingen', $this->payload(['line' => 2, 'operator_group_id' => $this->second->id]));
        $t = Ticket::sole();

        $this->put("/meldingen/{$t->id}", $this->payload(['line' => 1, 'operator_group_id' => $this->first->id]))->assertSessionHasErrors('escalation_reason');
        $this->put("/meldingen/{$t->id}", $this->payload(['line' => 1, 'operator_group_id' => $this->first->id, 'escalation_reason' => 'Onterecht geëscaleerd']))->assertSessionHasNoErrors();
        $this->assertTrue($t->actions()->where('body', 'like', '%Onterecht geëscaleerd%')->exists());
    }

    public function test_status_gereed_and_checkbox_stay_in_sync()
    {
        $this->post('/meldingen', $this->payload());
        $t = Ticket::sole();

        $this->put("/meldingen/{$t->id}", $this->payload(['status_id' => $this->lv('Gereed')]));
        $this->assertNotNull($t->fresh()->completed_at);

        $this->put("/meldingen/{$t->id}", $this->payload(['completed' => false, 'status_id' => $this->lv('Gereed')]));
        $this->assertSame('In behandeling', $t->fresh()->status->name);
        $this->assertNull($t->fresh()->completed_at);
    }

    public function test_status_afgemeld_closes_and_reopens()
    {
        $this->post('/meldingen', $this->payload());
        $t = Ticket::sole();

        $this->put("/meldingen/{$t->id}", $this->payload(['status_id' => $this->lv('Afgemeld')]));
        $this->assertNotNull($t->fresh()->closed_at);
        $this->assertNotNull($t->fresh()->completed_at);

        // Vinkje afgemeld uit en status weer "In behandeling" → heropend
        $this->put("/meldingen/{$t->id}", $this->payload(['status_id' => $this->lv('In behandeling')]));
        $this->assertNull($t->fresh()->closed_at);
        $this->assertTrue($t->actions()->where('type', 'system')->where('body', 'Melding heropend')->exists());
    }

    public function test_actions_can_be_flagged_and_time_registration_can_be_disabled()
    {
        $this->post('/meldingen', $this->payload());
        $t = Ticket::sole();

        $this->put("/meldingen/{$t->id}", $this->payload(['action' => '<p>Herstart gedaan</p>', 'time_spent' => 15]));
        $action = $t->actions()->where('type', 'action')->sole();
        $this->assertSame(0, $action->time_spent_minutes, 'tijdregistratie staat standaard uit');

        $this->patch("/meldingen/{$t->id}/vermeldingen/{$action->id}", ['flagged' => true])->assertRedirect();
        $this->assertTrue($action->fresh()->flagged);
        // Direct gemarkeerd vanuit het vlaggetje bij het schrijven
        $this->put("/meldingen/{$t->id}", $this->payload(['action' => '<p>Belangrijk</p>', 'action_flagged' => true]));
        $this->assertTrue($t->actions()->where('type', 'action')->latest('id')->first()->flagged);
    }

    public function test_inline_completion_matches_prefix_only()
    {
        $this->getJson('/meldingen/aanvullen?veld=nummer&begin=000')->assertJsonPath('0.text', '0000042');
        $this->getJson('/meldingen/aanvullen?veld=nummer&begin=004')->assertExactJson([]);
        $this->getJson('/meldingen/aanvullen?veld=naam&begin=jan')->assertJsonPath('0.id', $this->caller->id);
    }

    public function test_operator_without_rights_cannot_see_tickets()
    {
        $this->actingAs(User::factory()->create());
        $this->get('/meldingen/eerstelijns')->assertForbidden();
        $this->get('/meldingen/nieuw')->assertForbidden();
    }

    public function test_caller_phone_and_email_update_the_person_card()
    {
        $this->post('/meldingen', $this->payload(['caller_phone' => '06-99887766', 'caller_email' => 'nieuw@example.com']))->assertSessionHasNoErrors();
        $this->assertSame('06-99887766', $this->caller->fresh()->phone);
        $this->assertSame('nieuw@example.com', $this->caller->fresh()->email);
    }

    public function test_refresh_from_neutral_address_stays_on_current_page()
    {
        $this->get('/werkplek', ['X-Inertia' => 'true', 'X-TF-Page' => '/meldingen/eerstelijns'])->assertRedirect('/meldingen/eerstelijns');
        $this->get('/werkplek')->assertRedirect('/dashboard?herstel=1');
        $this->get('/werkplek', ['X-Inertia' => 'true', 'X-TF-Page' => '//evil.example.com'])->assertRedirect('/dashboard?herstel=1');
    }

    public function test_ticket_can_be_archived_and_deleted_with_rights()
    {
        $this->post('/meldingen', $this->payload());
        $t = Ticket::sole();

        $this->post("/meldingen/{$t->id}/archiveren")->assertRedirect();
        $this->assertTrue($t->fresh()->isArchived());

        $this->delete("/meldingen/{$t->id}")->assertRedirect('/meldingen/eerstelijns');
        $this->assertNull(Ticket::find($t->id));
    }

    public function test_field_rules_per_line_and_time_rounding()
    {
        // Afmeldcode verplicht bij afmelden op de eerste lijn, bestede tijd afronden op 15 minuten
        Setting::put('tickets.general', ['time_registration' => true]);
        Setting::put('tickets.fields.1', ['fields' => ['closure_code_id' => ['visible' => true, 'required' => 'closed']], 'auto_operator' => 'self', 'min_time' => 0, 'round_time' => 15]);

        $this->post('/meldingen', $this->payload(['operator_group_id' => $this->first->id]))->assertSessionHasNoErrors();
        $t = Ticket::sole();
        $this->assertNotNull($t->operator_id, 'Behandelaar automatisch ingevuld met de ingelogde behandelaar');

        $this->put("/meldingen/{$t->id}", $this->payload(['status_id' => $this->lv('Afgemeld')]))->assertSessionHasErrors('closure_code_id');
        $this->put("/meldingen/{$t->id}", $this->payload(['action' => '<p>Gedaan</p>', 'time_spent' => 7]))->assertSessionHasNoErrors();
        $this->assertSame(15, $t->actions()->where('type', 'action')->latest('id')->value('time_spent_minutes'));
    }

    public function test_completed_ticket_is_auto_closed_after_configured_days()
    {
        $this->post('/meldingen', $this->payload());
        $t = Ticket::sole();
        $this->put("/meldingen/{$t->id}", $this->payload(['status_id' => $this->lv('Gereed')]));
        $this->assertTrue($t->actions()->where('body', 'Melding gereedgemeld')->exists());

        $t->forceFill(['completed_at' => now()->subDays(15)])->save();
        $this->artisan('tickets:auto-close', ['--tenant' => 'test'])->assertSuccessful();
        tenancy()->initialize($this->tenant);

        $this->assertNotNull($t->fresh()->closed_at);
        $this->assertSame('Afgemeld', $t->fresh()->status->name);
        $this->assertTrue($t->actions()->where('body', 'like', 'Automatisch afgemeld%')->exists());
    }

    public function test_copy_ticket_takes_only_the_chosen_parts()
    {
        $this->post('/meldingen', $this->payload(['operator_group_id' => $this->first->id]))->assertSessionHasNoErrors();
        $t = Ticket::sole();

        $only = fn (string $mee) => $this->get("/meldingen/nieuw?lijn=1&kopie={$t->id}&mee={$mee}")->assertOk()->viewData('page')['props']['values'];

        $v = $only('aanmelder');
        $this->assertSame($this->caller->id, $v['caller_id']);
        $this->assertSame('', $v['subject']);
        $this->assertSame('', $v['request']);

        $v = $only('aanmelder,aanvraag,overig');
        $this->assertSame('Kassa start niet', $v['subject']);
        $this->assertStringContainsString('Hij doet het niet', $v['request']);
        $this->assertSame($this->first->id, $v['operator_group_id']);
        $this->assertNotEmpty($v['deadline_at'], 'Streefdatum opnieuw berekend');
        $this->assertNotSame($t->number, $v['reserved_number'], 'Altijd een nieuw nummer');

        $v = $only('overig');
        $this->assertNull($v['caller_id']);
    }

    public function test_action_required_when_completing_via_status()
    {
        Setting::put('tickets.fields.1', ['fields' => ['action' => ['visible' => true, 'required' => 'completed']], 'auto_operator' => 'never', 'min_time' => 0, 'round_time' => 0]);
        $this->post('/meldingen', $this->payload(['operator_group_id' => $this->first->id]))->assertSessionHasNoErrors();
        $t = Ticket::sole();
        $this->put("/meldingen/{$t->id}", $this->payload(['operator_group_id' => $this->first->id, 'status_id' => $this->lv('Gereed')]))->assertSessionHasErrors('action');
        $this->assertNull($t->fresh()->completed_at);
    }

    public function test_globally_disabled_fields_are_never_required_and_locked_in_settings()
    {
        Setting::put('tickets.fields.1', ['fields' => ['closure_code_id' => ['visible' => true, 'required' => 'closed'], 'external_number' => ['visible' => true, 'required' => 'always']], 'auto_operator' => 'never', 'min_time' => 0, 'round_time' => 0]);
        Setting::put('tickets.general', ['use_closure_code' => false, 'show_external_number' => false]);

        $this->post('/meldingen', $this->payload(['operator_group_id' => $this->first->id]))->assertSessionHasNoErrors();
        $t = Ticket::sole();
        $this->put("/meldingen/{$t->id}", $this->payload(['operator_group_id' => $this->first->id, 'status_id' => $this->lv('Afgemeld'), 'action' => '<p>Klaar</p>']))->assertSessionHasNoErrors();

        // Instellingenpagina: eigen waarden blijven bewaard, regel is geblokkeerd
        $data = $this->get('/instellingen/meldingen-eerstelijns')->assertOk()->viewData('page')['props']['data'];
        $this->assertTrue($data['values']['fields']['closure_code_id']['visible']);
        $this->assertArrayHasKey('closure_code_id', $data['globallyOff']);
        $this->assertArrayHasKey('external_number', $data['globallyOff']);
    }

    public function test_line_defaults_prefill_new_ticket_and_fill_empty_fields_on_create()
    {
        $tel = $this->lv('Telefonisch');
        $normaal = $this->lv('Normaal');
        // Instellingenpagina: standaard kiezen per veld
        $data = $this->get('/instellingen/meldingen-eerstelijns')->assertOk()->viewData('page')['props']['data'];
        $this->assertContains($tel, array_column($data['defaultOptions']['entry_type_id'], 'value'));
        $this->assertSame([$this->first->id], array_column($data['defaultOptions']['operator_group_id'], 'value'), 'Alleen eerstelijns groepen');
        $fields = $data['values']['fields'];
        $fields['entry_type_id']['default'] = $tel;
        $fields['urgency_id']['default'] = $normaal;
        $fields['operator_group_id']['default'] = $this->first->id;
        $this->put('/instellingen/meldingen-eerstelijns', ['fields' => $fields, 'auto_operator' => 'never', 'min_time' => 0, 'round_time' => 0])->assertSessionHasNoErrors();

        // Nieuwe lege melding: standaard al ingevuld
        $this->get('/meldingen/nieuw?lijn=1')->assertInertia(fn ($p) => $p->where('values.entry_type_id', $tel)
            ->where('values.urgency_id', $normaal)->where('values.operator_group_id', $this->first->id));

        // Aanmaken met lege velden (bv. portaal/mail): standaard; wat het kanaal zelf meegeeft blijft staan
        $mail = $this->lv('E-mail');
        $t = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $this->caller->id, 'subject' => 'Via mail', 'entry_type_id' => $mail,
            'request' => '<p>Hoi</p>'], null);
        $this->assertSame($mail, $t->entry_type_id);
        $this->assertSame($normaal, $t->urgency_id);
        $this->assertSame($this->first->id, $t->operator_group_id);
    }
}
