<?php

namespace Tests\Feature\Settings;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\Category;
use App\Models\Change;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Ticket;
use App\Reports\ReportEngine;
use App\Support\ChangeFields;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

/**
 * Instellingen die organisaties zelf invullen en die nu ook iets doen: Reden van wijziging, Attentie, Reden voor
 * tijdregistratie en de vinkjes in het blok Taken van een leverancier.
 */
class GeneralLookupsInUseTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line', 'changes']]);
        $u = $this->fullRightsUser();
        $u->operatorGroups()->attach($this->group);
        $this->actingAs($u);
    }

    private function value(string $list, string $name, array $meta = []): LookupValue
    {
        return LookupValue::create(['list' => $list, 'name' => $name, 'meta' => $meta ?: null]);
    }

    private function report(array $def): array
    {
        $user = auth()->user();

        return ReportEngine::run(ReportEngine::normalize($def, $user), $user);
    }

    private function ticket(Person $caller): Ticket
    {
        $this->post('/meldingen', [
            'line' => 1, 'caller_id' => $caller->id, 'subject' => 'Printer doet het niet', 'ticket_type_id' => LookupValue::query()->list('ticket_types')->value('id'),
            'category_id' => Category::query()->value('id'), 'impact_id' => LookupValue::query()->list('impacts')->value('id'),
            'urgency_id' => LookupValue::query()->list('urgencies')->value('id'), 'operator_group_id' => $this->group->id, 'request' => '<p>Kapot</p>',
        ])->assertSessionHasNoErrors();

        return Ticket::latest('id')->firstOrFail();
    }

    public function test_change_suppliers_follow_the_task_checkboxes_and_overview_filters_on_them()
    {
        $yes = Supplier::create(['name' => 'Wijzigt BV', 'for_changes' => true, 'for_service' => true]);
        Supplier::create(['name' => 'Alleen meldingen BV', 'for_changes' => false]);

        $ids = collect($this->getJson('/zoek/leveranciers?where[for_changes]=1')->json())->pluck('id')->all();
        $this->assertSame([$yes->id], $ids);

        $this->get('/leveranciers?taak=for_service')->assertInertia(fn ($p) => $p->where('rows', fn ($rows) => collect($rows)->pluck('id')->all() === [$yes->id]));
    }

    public function test_change_reason_is_a_field_on_the_change_and_in_reports()
    {
        // Zonder waarden in de opzoeklijst: veld standaard verborgen; met waarden: zichtbaar
        $this->assertFalse(ChangeFields::config('simple')['fields']['change_reason_id']['visible']);
        $reason = $this->value('change_reasons', 'Wettelijke verplichting');
        $this->assertTrue(ChangeFields::config('simple')['fields']['change_reason_id']['visible']);

        $this->post('/wijzigingen', ['kind' => 'simple', 'subject' => 'AVG-update', 'change_reason_id' => $reason->id])->assertSessionHasNoErrors();
        $change = Change::latest('id')->firstOrFail();
        $this->assertSame($reason->id, $change->change_reason_id);
        $this->get("/wijzigingen/{$change->id}")->assertInertia(fn ($p) => $p->where('values.change_reason_id', $reason->id)
            ->where('options.change_reasons.0.label', 'Wettelijke verplichting'));

        // Waarde uit een andere lijst: geweigerd
        $wrong = LookupValue::query()->list('change_types')->value('id') ?? $this->value('change_types', 'Standaard')->id;
        $this->post('/wijzigingen', ['kind' => 'simple', 'subject' => 'Fout', 'change_reason_id' => $wrong])->assertSessionHasErrors('change_reason_id');

        // Verplicht via Wijzigingsbeheer → Velden
        Setting::put('changes.fields', ['simple' => ['change_reason_id' => ['visible' => true, 'required' => 'always']]]);
        $this->post('/wijzigingen', ['kind' => 'simple', 'subject' => 'Zonder reden'])->assertSessionHasErrors('change_reason_id');

        // Rapport: groeperen op reden
        $this->assertSame('Wettelijke verplichting', $this->report(['source' => 'changes', 'measure' => 'count', 'group' => 'change_reason'])['rows'][0]['label']);
    }

    public function test_attention_on_person_and_organisation_is_shown_with_the_caller_and_filterable()
    {
        $vip = $this->value('attention', 'VIP', ['color' => '#c0392b']);
        $phone = $this->value('attention', 'Alleen telefonisch');
        $org = Organisation::create(['name' => 'Ziekenhuis', 'attention_id' => $phone->id]);
        $person = Person::create(['last_name' => 'Jansen', 'number' => 'P1', 'organisation_id' => $org->id]);
        Person::create(['last_name' => 'Pietersen', 'number' => 'P2']);

        // Op de persoonskaart te kiezen (keuzelijst vergelijkt tekst)
        $this->put("/personen/{$person->id}", ['last_name' => 'Jansen', 'number' => 'P1', 'type' => 'employee', 'language' => 'nl', 'organisation_id' => $org->id, 'attention_id' => (string) $vip->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($vip->id, $person->fresh()->attention_id);
        $this->get("/personen/{$person->id}")->assertInertia(fn ($p) => $p->where('values.attention_id', (string) $vip->id));

        // Bij de aanmelder: persoon én organisatie
        $expected = [['name' => 'VIP', 'color' => '#c0392b', 'source' => 'persoon'], ['name' => 'Alleen telefonisch', 'color' => null, 'source' => 'organisatie']];
        $this->assertSame($expected, $this->getJson("/meldingen/aanmelder/{$person->id}")->json('attention'));
        $ticket = $this->ticket($person);
        $this->get("/meldingen/{$ticket->id}")->assertInertia(fn ($p) => $p->where('caller.attention', $expected));

        // Filter in de overzichten
        $this->get('/personen?attentie=met')->assertInertia(fn ($p) => $p->where('rows', fn ($rows) => collect($rows)->pluck('id')->all() === [$person->id]));
        $this->get('/organisaties?attentie='.$phone->id)->assertInertia(fn ($p) => $p->where('rows', fn ($rows) => collect($rows)->pluck('id')->all() === [$org->id]));
    }

    public function test_time_reason_comes_from_the_lookup_list_with_optional_note()
    {
        Setting::put('tickets.general', ['time_registration' => true, 'time_ask_complete' => true, 'time_reason' => true]);
        $reason = $this->value('time_reasons', 'Op locatie');
        $caller = Person::create(['last_name' => 'Jansen', 'number' => 'P1']);
        $t = $this->ticket($caller);
        $this->get("/meldingen/{$t->id}")->assertInertia(fn ($p) => $p->where('options.time_reasons.0.label', 'Op locatie'));

        $this->put("/meldingen/{$t->id}", ['line' => $t->line, 'caller_id' => $t->caller_id, 'subject' => $t->subject, 'ticket_type_id' => $t->ticket_type_id,
            'category_id' => $t->category_id, 'impact_id' => $t->impact_id, 'urgency_id' => $t->urgency_id, 'operator_group_id' => $t->operator_group_id,
            'completed' => true, 'time_spent' => 30, 'time_reason_id' => $reason->id, 'time_reason' => 'Printer vervangen'])->assertSessionHasNoErrors();

        $action = $t->actions()->where('time_spent_minutes', '>', 0)->sole();
        $this->assertSame($reason->id, $action->time_reason_id);
        $this->assertSame('Printer vervangen', $action->time_reason);
        $this->get("/meldingen/{$t->id}")->assertInertia(fn ($p) => $p->where('ticket.timeline', fn ($rows) => collect($rows)->contains('time_reason', 'Op locatie – Printer vervangen')));

        // Rapport Bestede tijd: groeperen op reden (opzoeklijst)
        $this->assertSame('Op locatie', $this->report(['source' => 'time', 'measure' => 'time_spent', 'group' => 'reason', 'period' => ['preset' => 'this_year']])['rows'][0]['label']);
    }

    public function test_concurrent_editing_setting_is_shared_with_the_page()
    {
        $this->get('/dashboard')->assertInertia(fn ($p) => $p->where('ui.concurrent_warning', true));
        Setting::put('general', ['concurrent_warning' => false]);
        $this->get('/dashboard')->assertInertia(fn ($p) => $p->where('ui.concurrent_warning', false));
    }
}
