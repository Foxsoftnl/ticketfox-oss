<?php

namespace Tests\Feature\Tickets;

use App\Actions\Tenants\SeedAssetDefaults;
use App\Actions\Tenants\SeedTicketDefaults;
use App\Http\Responses\PasswordResetLinkResponse;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\LookupValue;
use App\Models\OperatorGroup;
use App\Models\OperatorNotification;
use App\Models\Organisation;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\AutoCategorize;
use App\Support\BusinessTime;
use App\Support\PortalStarterForm;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class TicketSettingsTest extends TestCase
{
    use InteractsWithTenant;

    private OperatorGroup $group;

    private Person $caller;

    protected function setUp(): void
    {
        parent::setUp();
        app(SeedTicketDefaults::class)();
        $this->group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line']]);
        $u = $this->fullRightsUser();
        $u->operatorGroups()->attach($this->group);
        $this->actingAs($u);
        $this->caller = Person::create(['last_name' => 'Jansen', 'email' => 'jansen@example.com', 'ssp_access' => true]);
    }

    private function lv(string $name): ?int
    {
        return LookupValue::where('name', $name)->value('id');
    }

    private function ticket(array $extra = []): Ticket
    {
        $this->post('/meldingen', array_merge([
            'line' => 1, 'caller_id' => $this->caller->id, 'subject' => 'Printer doet het niet', 'ticket_type_id' => $this->lv('Storing'),
            'category_id' => Category::where('name', 'Hardware')->value('id'), 'impact_id' => LookupValue::query()->list('impacts')->value('id'),
            'urgency_id' => LookupValue::query()->list('urgencies')->value('id'), 'operator_group_id' => $this->group->id, 'request' => '<p>Kapot</p>',
        ], $extra))->assertSessionHasNoErrors();

        return Ticket::latest('id')->firstOrFail();
    }

    private function payload(Ticket $t, array $extra = []): array
    {
        return array_merge(['line' => $t->line, 'caller_id' => $t->caller_id, 'subject' => $t->subject, 'ticket_type_id' => $t->ticket_type_id,
            'category_id' => $t->category_id, 'impact_id' => $t->impact_id, 'urgency_id' => $t->urgency_id, 'operator_group_id' => $t->operator_group_id], $extra);
    }

    public function test_holidays_and_closing_days_do_not_count_for_deadlines()
    {
        // Vrijdag 24-04-2026 16:00 + 1 werkdag (510 min): maandag 27-04 is Koningsdag → dinsdag
        $from = Carbon::parse('2026-04-24 16:00');
        $this->assertSame('2026-04-28', BusinessTime::addMinutes($from, 510)->format('Y-m-d'));

        // Eigen sluitingsdag
        Setting::put('locale.settings', ['closed_days' => [['date' => '2026-11-27', 'name' => 'Teamuitje']]]);
        $this->assertSame('2026-11-30', BusinessTime::addMinutes(Carbon::parse('2026-11-26 16:30'), 60)->format('Y-m-d'));

        // Feestdagen uit: maandag 27-04 telt weer
        Setting::put('locale.settings', ['dutch_holidays' => false]);
        $this->assertSame('2026-04-27', BusinessTime::addMinutes($from, 510)->format('Y-m-d'));
    }

    public function test_auto_archive_and_watched_period_in_nightly_job()
    {
        Setting::put('tickets.general', ['auto_archive_days' => 60, 'watch_days' => 10, 'auto_close_days' => 14, 'deadline_from' => 'created']);
        $old = $this->ticket();
        $old->forceFill(['completed_at' => now()->subDays(90), 'closed_at' => now()->subDays(61)])->save();
        $recent = $this->ticket();
        $recent->forceFill(['completed_at' => now()->subDays(5), 'closed_at' => now()->subDays(5)])->save();

        $stale = $this->ticket(['line' => 2, 'operator_id' => auth()->id()]);
        $stale->actions()->update(['created_at' => now()->subDays(12)]);
        $stale->forceFill(['created_at' => now()->subDays(12)])->saveQuietly();

        Artisan::call('tickets:auto-close', ['--tenant' => 'test']);
        $this->assertNotNull($old->fresh()->archived_at);
        $this->assertTrue($old->actions()->where('type', 'system')->where('body', 'like', 'Automatisch gearchiveerd door het systeem%')->exists());
        $this->assertSame(0, OperatorNotification::where('title', 'like', "%{$old->number}%")->where('title', 'not like', '%ligt al%')->count());
        $this->assertNull($recent->fresh()->archived_at);
        $this->assertSame(1, OperatorNotification::where('title', 'like', "Melding {$stale->number} ligt al%")->count());
        $this->assertGreaterThanOrEqual(12, $this->get("/meldingen/{$stale->id}")->viewData('page')['props']['ticket']['stale_days']);

        // Niet nog eens zolang er geen nieuwe actie is
        Artisan::call('tickets:auto-close', ['--tenant' => 'test']);
        $this->assertSame(1, OperatorNotification::where('title', 'like', "Melding {$stale->number} ligt al%")->count());
    }

    public function test_reported_at_editable_and_duration_on_escalation()
    {
        $t = $this->ticket();
        $this->put("/meldingen/{$t->id}", $this->payload($t, ['reported_at' => now()->subDays(3)->format('Y-m-d\TH:i')]))->assertSessionHasNoErrors();
        $this->assertTrue($t->fresh()->reported_at->isToday(), 'Standaard niet wijzigbaar');

        Setting::put('tickets.general', ['reported_at_editable' => true]);
        $this->put("/meldingen/{$t->id}", $this->payload($t, ['reported_at' => now()->subDays(3)->format('Y-m-d\TH:i')]))->assertSessionHasNoErrors();
        $this->assertTrue($t->fresh()->reported_at->isSameDay(now()->subDays(3)));

        // Escaleren met "leegmaken"
        Setting::put('tickets.general', ['escalation_duration' => 'clear']);
        $this->assertNotNull($t->fresh()->duration_id);
        $this->put("/meldingen/{$t->id}", $this->payload($t->fresh(), ['line' => 2]))->assertSessionHasNoErrors();
        $this->assertNull($t->fresh()->duration_id);
        $this->assertNull($t->fresh()->deadline_at);

        // Escaleren met standaardwaarde
        $week = LookupValue::query()->list('durations')->orderByDesc('id')->value('id');
        Setting::put('tickets.general', ['escalation_duration' => 'default', 'escalation_duration_id' => $week]);
        $t2 = $this->ticket();
        $this->put("/meldingen/{$t2->id}", $this->payload($t2, ['line' => 2]))->assertSessionHasNoErrors();
        $this->assertSame($week, $t2->fresh()->duration_id);
        $this->assertNotNull($t2->fresh()->deadline_at);
    }

    public function test_portal_reply_reopen_and_close_set_configured_status()
    {
        $waiting = LookupValue::query()->list('statuses')->where('name', 'In behandeling')->value('id');
        $t = $this->ticket();
        Setting::put('portal.settings', ['enabled' => true, 'reply_status_id' => (string) $waiting, 'allow_reopen' => true]);
        $this->actingAs($this->caller, 'portal');

        $this->post("/portaal/meldingen/{$t->id}/reactie", ['message' => '<p>Nog steeds kapot</p>']);
        $this->assertSame($waiting, $t->fresh()->status_id);

        app(TicketService::class)->save($t->fresh(), ['completed' => true], null);
        $this->post("/portaal/meldingen/{$t->id}/heropenen", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/portaal/meldingen/{$t->id}/heropenen", ['reason' => 'Werkt nog niet'])->assertRedirect();
        $this->assertNull($t->fresh()->completed_at);
        $this->assertTrue($t->actions()->where('body', 'like', '%toch niet opgelost%')->exists());
    }

    public function test_lookup_default_value_and_alphabetical_sorting()
    {
        $rows = LookupValue::query()->list('ticket_types')->get()->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'meta' => $v->meta, 'archived' => false])->all();
        $vraag = array_search('Vraag', array_column($rows, 'name'), true);
        $this->put('/instellingen/opzoeklijst-ticket-types', ['rows' => $rows, 'default_index' => $vraag, 'alpha' => true])->assertSessionHasNoErrors();

        $this->assertSame($this->lv('Vraag'), LookupValue::defaultId('ticket_types'));
        $names = LookupValue::query()->list('ticket_types')->pluck('name')->all();
        $sorted = $names;
        natcasesort($sorted);
        $this->assertSame(array_values($sorted), $names, 'Alfabetisch gesorteerd');

        $this->get('/meldingen/nieuw?lijn=1')->assertInertia(fn ($p) => $p->where('values.ticket_type_id', $this->lv('Vraag')));
    }

    public function test_spent_time_is_required_with_reason_on_configured_moments()
    {
        Setting::put('tickets.general', ['time_registration' => true, 'time_ask_complete' => true, 'time_required' => true, 'time_reason' => true]);
        $t = $this->ticket();

        // Gereedmelden zonder tijd: niet opgeslagen
        $this->put("/meldingen/{$t->id}", $this->payload($t, ['completed' => true]))->assertSessionHasErrors('time_spent');
        $this->assertNull($t->fresh()->completed_at);

        // Met tijd en reden: opgeslagen als actie met tijd en reden
        $this->put("/meldingen/{$t->id}", $this->payload($t, ['completed' => true, 'time_spent' => 20, 'time_reason' => 'Op afstand meegekeken']))->assertSessionHasNoErrors();
        $this->assertNotNull($t->fresh()->completed_at);
        $action = $t->actions()->where('time_spent_minutes', '>', 0)->sole();
        $this->assertGreaterThanOrEqual(20, $action->time_spent_minutes);
        $this->assertSame('Op afstand meegekeken', $action->time_reason);
        $this->get("/meldingen/{$t->id}")->assertInertia(fn ($p) => $p->where('ticket.timeline', fn ($rows) => collect($rows)->contains('time_reason', 'Op afstand meegekeken')));

        // Statuswijziging valt (nog) niet onder een aangevinkt moment: geen tijd nodig
        $t2 = $this->ticket();
        $other = LookupValue::query()->list('statuses')->where('id', '!=', $t2->status_id)->value('id');
        $this->put("/meldingen/{$t2->id}", $this->payload($t2, ['status_id' => $other]))->assertSessionHasNoErrors();
        Setting::put('tickets.general', ['time_registration' => true, 'time_ask_status' => true, 'time_required' => true]);
        $third = LookupValue::query()->list('statuses')->whereNotIn('id', [$other])->value('id');
        $this->put("/meldingen/{$t2->id}", $this->payload($t2->fresh(), ['status_id' => $third]))->assertSessionHasErrors('time_spent');

        // Niet verplicht: overslaan mag
        Setting::put('tickets.general', ['time_registration' => true, 'time_ask_status' => true, 'time_required' => false]);
        $this->put("/meldingen/{$t2->id}", $this->payload($t2->fresh(), ['status_id' => $third]))->assertSessionHasNoErrors();

        $this->assertTrue(app(TicketService::class)->settings()['time_ask_status']);
    }

    public function test_object_filter_limits_objects_to_caller()
    {
        app(SeedAssetDefaults::class)();
        $type = AssetType::where('name', 'PC / laptop')->value('id');
        $mine = Asset::forceCreate(['asset_type_id' => $type, 'number' => 'PC-MINE', 'data' => []]);
        $other = Asset::forceCreate(['asset_type_id' => $type, 'number' => 'PC-OTHER', 'data' => []]);
        $mine->assignments()->create(['assignable_type' => Person::class, 'assignable_id' => $this->caller->id]);
        $q = fn () => collect($this->getJson("/meldingen/aanvullen?veld=object&lijst=1&aanmelder={$this->caller->id}")->json())->pluck('text')->all();

        $this->assertEqualsCanonicalizing(['PC-MINE', 'PC-OTHER'], $q());
        $this->assertFalse($this->getJson("/meldingen/aanvullen?veld=object&lijst=1&aanmelder={$this->caller->id}")->headers->has('X-Objectfilter'));
        Setting::put('tickets.general', ['object_filter' => 'caller']);
        $this->assertSame(['PC-MINE'], $q());
        $this->getJson("/meldingen/aanvullen?veld=object&lijst=1&aanmelder={$this->caller->id}")->assertHeader('X-Objectfilter', 'aan');

        // "Andere objecten tonen": alles, met de mogelijkheid terug te schakelen
        $all = $this->getJson("/meldingen/aanvullen?veld=object&lijst=1&alle=1&aanmelder={$this->caller->id}")->assertHeader('X-Objectfilter', 'uit');
        $this->assertEqualsCanonicalizing(['PC-MINE', 'PC-OTHER'], collect($all->json())->pluck('text')->all());

        // Aanmelder zonder objecten: gewoon alle objecten, zonder filterregel
        $nobody = Person::create(['last_name' => 'Zonder', 'is_requester' => true]);
        $none = $this->getJson("/meldingen/aanvullen?veld=object&lijst=1&aanmelder={$nobody->id}");
        $this->assertEqualsCanonicalizing(['PC-MINE', 'PC-OTHER'], collect($none->json())->pluck('text')->all());
        $this->assertFalse($none->headers->has('X-Objectfilter'));
    }

    public function test_caller_block_unregistered_and_organisation_follows_caller()
    {
        Setting::put('tickets.caller_block', ['allow_unregistered' => false]);
        $this->post('/meldingen', ['line' => 1, 'caller_name' => 'Onbekende beller', 'subject' => 'x', 'operator_group_id' => $this->group->id,
            'request' => '<p>x</p>'])->assertSessionHasErrors('caller_id');

        // Organisatie is een leesveld: altijd die van de gekozen aanmelder (ook met de oude instelling uit)
        $orgA = Organisation::create(['name' => 'A']);
        $orgB = Organisation::create(['name' => 'B']);
        $this->caller->update(['organisation_id' => $orgA->id]);
        $t = $this->ticket();
        $this->assertSame($orgA->id, $t->caller_organisation_id);
        $other = Person::create(['last_name' => 'Anders', 'organisation_id' => $orgB->id]);
        Setting::put('tickets.caller_block', ['overwrite_organisation' => false]);
        $this->put("/meldingen/{$t->id}", $this->payload($t, ['caller_id' => $other->id]))->assertSessionHasNoErrors();
        $this->assertSame($orgB->id, $t->fresh()->caller_organisation_id);
        $particulier = Person::create(['last_name' => 'Particulier']);
        $this->put("/meldingen/{$t->id}", $this->payload($t->fresh(), ['caller_id' => $particulier->id]))->assertSessionHasNoErrors();
        $this->assertNull($t->fresh()->caller_organisation_id);
    }

    public function test_password_reset_can_be_disabled_and_hides_user_existence()
    {
        auth('web')->logout();
        Notification::fake();
        $this->post('/forgot-password', ['email' => 'bestaat-niet@example.com'])->assertSessionHasNoErrors()
            ->assertSessionHas('status', __(PasswordResetLinkResponse::NEUTRAL));

        Setting::put('auth.settings', ['hide_user_existence' => false]);
        $this->post('/forgot-password', ['email' => 'bestaat-niet@example.com'])->assertSessionHasErrors('email');

        Setting::put('auth.settings', ['password_reset_operators' => false]);
        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password', ['email' => 'x@example.com'])->assertNotFound();
    }

    public function test_external_access_page_is_gone_and_currency()
    {
        $this->get('/instellingen/externe-toegang')->assertNotFound();
        Setting::put('locale.settings', ['currency' => '$|prefix']);
        $this->get('/dashboard')->assertInertia(fn ($p) => $p->where('ui.currency.symbol', '$')->where('ui.currency.position', 'prefix'));
    }

    public function test_look_and_feel_settings_reach_login_and_dashboard()
    {
        $this->put('/instellingen/huisstijl', ['primary_color' => '#123456', 'login_welcome' => 'Hoi', 'home_title' => 'Servicedesk Acme', 'avatars' => 'initials',
            'login_link_url' => 'https://foxsoft.nl', 'login_link_text' => 'Naar Foxsoft', 'privacy_url' => 'https://foxsoft.nl/privacy', 'sso_text' => 'Werkaccount'])
            ->assertSessionHasNoErrors();
        $this->put('/instellingen/huisstijl', ['primary_color' => '#123456', 'avatars' => 'auto', 'privacy_url' => 'javascript:alert(1)'])->assertSessionHasErrors('privacy_url');

        $this->get('/dashboard')->assertInertia(fn ($p) => $p->where('tenant.home_title', 'Servicedesk Acme')->where('ui.avatars', 'initials'));
        auth('web')->logout();
        $this->get('/login')->assertInertia(fn ($p) => $p->where('login.link.url', 'https://foxsoft.nl')->where('login.privacy_url', 'https://foxsoft.nl/privacy')
            ->where('login.sso_text', 'Werkaccount')->where('login.portal_logo_url', null));
    }

    public function test_portal_form_fields_required_and_detail_settings()
    {
        app(SeedAssetDefaults::class)();
        $type = AssetType::where('name', 'PC / laptop')->value('id');
        $mine = Asset::forceCreate(['asset_type_id' => $type, 'number' => 'PC-EIGEN', 'data' => []]);
        $mine->assignments()->create(['assignable_type' => Person::class, 'assignable_id' => $this->caller->id]);
        $other = Asset::forceCreate(['asset_type_id' => $type, 'number' => 'PC-VREEMD', 'data' => []]);
        $entry = LookupValue::query()->list('entry_types')->value('id');
        Setting::put('portal.settings', ['enabled' => true, 'entry_type_id' => (string) $entry, 'detail_fields' => ['object', 'priority'], 'profile_edit_contact' => true]);
        // Velden per formulier (formulierdesigner): soort melding, object en telefoonnummer, de laatste twee verplicht
        $form = PortalStarterForm::ensure(['form_type' => true, 'form_object' => true, 'form_phone' => true, 'required_fields' => ['object', 'phone']]);
        $this->actingAs($this->caller, 'portal');

        $this->get("/portaal/formulieren/{$form->id}")->assertInertia(fn ($p) => $p->has('options.ticket_types')->where('assets.object.0.value', $mine->id)->has('assets.object', 1));
        $url = "/portaal/formulieren/{$form->id}";
        $this->post($url, ['answers' => ['onderwerp' => 'Kapot', 'omschrijving' => 'Doet niets']])->assertSessionHasErrors(['answers.object', 'answers.telefoon']);
        $this->post($url, ['answers' => ['onderwerp' => 'Kapot', 'omschrijving' => 'Doet niets', 'object' => $other->id, 'telefoon' => '0612345678']])->assertSessionHasErrors('answers.object');
        $this->post($url, ['answers' => ['onderwerp' => 'Kapot', 'omschrijving' => 'Doet niets', 'object' => $mine->id, 'telefoon' => '0612345678',
            'soort' => $this->lv('Vraag')]])->assertRedirect();
        $t = Ticket::latest('id')->firstOrFail();
        $this->assertSame([$mine->id, $entry, $this->lv('Vraag')], [$t->asset_id, $t->entry_type_id, $t->ticket_type_id]);
        $this->assertSame('0612345678', $this->caller->fresh()->phone);

        $this->get("/portaal/meldingen/{$t->id}")->assertInertia(fn ($p) => $p->where('ticket.type', null)->where('ticket.extra.0.0', 'Object'));
        $this->put('/portaal/profiel/contact', ['phone' => '010-1234567', 'mobile' => ''])->assertRedirect();
        $this->assertSame('010-1234567', $this->caller->fresh()->phone);
    }

    public function test_privacy_job_anonymizes_and_applies_retention()
    {
        Storage::fake('local');
        Setting::put('privacy.settings', ['anonymize_persons_months' => 6, 'anonymize_tickets_months' => 12, 'attachment_retention_months' => 12, 'email_retention_months' => 12]);
        $gone = Person::create(['first_name' => 'Oud', 'last_name' => 'Medewerker', 'email' => 'oud@example.com']);
        $gone->forceFill(['archived_at' => now()->subMonths(7)])->save();
        $t = $this->ticket();
        $t->forceFill(['completed_at' => now()->subMonths(14), 'closed_at' => now()->subMonths(13)])->save();
        Storage::disk('local')->put('attachments/x.png', 'img');
        $a = $t->attachments()->create(['name' => 'x.png', 'path' => 'attachments/x.png', 'mime' => 'image/png', 'size' => 3]);
        $t->emails()->create(['direction' => 'out', 'to' => 'a@b.nl', 'subject' => 's', 'body' => 'b', 'status' => 'sent']);
        $fresh = $this->ticket();

        $this->get('/instellingen/dataopslag')->assertOk()->assertInertia(fn ($p) => $p->where('data.storage.to_anonymize.persons', 1));
        Artisan::call('privacy:run', ['--tenant' => 'test']);

        $this->assertSame('Geanonimiseerd '.$gone->id, $gone->fresh()->last_name);
        $this->assertNull($gone->fresh()->email);
        $this->assertNull($t->fresh()->caller_id);
        $this->assertModelMissing($a);
        Storage::disk('local')->assertMissing('attachments/x.png');
        $this->assertSame(0, $t->emails()->count());
        $this->assertSame($this->caller->id, $fresh->fresh()->caller_id, 'Recente meldingen blijven ongemoeid');
    }

    public function test_recommended_category_while_typing()
    {
        $hw = Category::where('name', 'Hardware')->firstOrFail();
        $printer = Category::create(['name' => 'Printer', 'parent_id' => $hw->id, 'keywords' => 'printer, toner']);

        $this->getJson('/meldingen/categorie-suggestie?tekst='.urlencode('De toner is op'))->assertOk()
            ->assertJsonPath('suggestion.category_id', $hw->id)->assertJsonPath('suggestion.subcategory_id', $printer->id)->assertJsonPath('suggestion.keyword', 'toner');
        $this->getJson('/meldingen/categorie-suggestie?tekst=niets+herkenbaars')->assertOk()->assertJsonPath('suggestion', null);

        // Automatisch categoriseren uit → ook geen aanbeveling
        Setting::put('tickets.general', [...(array) Setting::get('tickets.general', []), 'auto_categorize' => false]);
        $this->getJson('/meldingen/categorie-suggestie?tekst='.urlencode('De toner is op'))->assertJsonPath('suggestion', null);
    }

    public function test_auto_categorize_on_keywords()
    {
        $hw = Category::where('name', 'Hardware')->firstOrFail();
        $printer = Category::create(['name' => 'Printer', 'parent_id' => $hw->id, 'keywords' => 'printer, toner']);
        $this->post('/meldingen', ['line' => 1, 'caller_id' => $this->caller->id, 'subject' => 'De printer op 2 doet het niet', 'ticket_type_id' => $this->lv('Storing'),
            'impact_id' => LookupValue::query()->list('impacts')->value('id'), 'urgency_id' => LookupValue::query()->list('urgencies')->value('id'),
            'operator_group_id' => $this->group->id, 'request' => '<p>x</p>'])->assertSessionHasNoErrors();
        $t = Ticket::latest('id')->first();
        $this->assertSame([$hw->id, $printer->id], [$t->category_id, $t->subcategory_id]);

        // Exact: "printers" is geen hele-woord-treffer van "printer"
        $this->assertNotNull(AutoCategorize::guess('twee printers kapot'));
        $this->assertNull(AutoCategorize::guess('twee printers kapot', true));

        // Alleen het onderwerp telt: een steekwoord in de tekst (bv. handtekening "Verzonden vanaf Outlook") niet;
        // geen treffer in het onderwerp = categorie leeg
        Category::create(['name' => 'E-mail', 'parent_id' => $hw->id, 'keywords' => 'outlook']);
        // Zoals de mailimport een melding maakt
        $t = app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $this->caller->id, 'operator_group_id' => $this->group->id, 'subject' => 'Aanpassing website',
            'request' => '<p>Kun je iets aanpassen?</p><p>Verzonden vanaf Outlook voor Mac</p>'], null);
        $this->assertSame([null, null], [$t->category_id, $t->subcategory_id]);
        $this->getJson('/meldingen/categorie-suggestie?tekst='.urlencode('Aanpassing website'))->assertJsonPath('suggestion', null);
    }

    public function test_portal_search_terms_overview()
    {
        Setting::put('portal.settings', ['enabled' => true]);
        $this->actingAs($this->caller, 'portal');
        $this->get('/portaal/zoeken?q=wachtwoord')->assertOk();
        $this->get('/portaal/zoeken?q=wachtwoord')->assertOk();
        $this->get('/portaal/zoeken?q=xyznietsgevonden')->assertOk();
        $this->actingAs($this->fullRightsUser());
        $this->get('/instellingen/portaal-zoektermen')->assertInertia(fn ($p) => $p->where('data.terms.total', 3)
            ->where('data.terms.top.0.term', 'wachtwoord')->where('data.terms.top.0.n', 2)->where('data.terms.empty', fn ($e) => collect($e)->pluck('term')->contains('xyznietsgevonden')));
    }

    public function test_auto_assign_round_robin_and_least_busy()
    {
        $a = User::factory()->create(['can_login' => true]);
        $b = User::factory()->create(['can_login' => true]);
        $g = OperatorGroup::create(['name' => 'Werkplek', 'tasks' => ['first_line'], 'auto_assign' => 'round_robin']);
        $g->operators()->attach([$a->id, $b->id]);
        $mk = fn () => app(TicketService::class)->save(new Ticket, ['line' => 1, 'caller_id' => $this->caller->id, 'subject' => 'x', 'operator_group_id' => $g->id], null)->operator_id;
        $this->assertSame([$a->id, $b->id, $a->id], [$mk(), $mk(), $mk()]);

        // Minst druk: b heeft er 1, a 2 → b
        $g->update(['auto_assign' => 'least_busy']);
        $this->assertSame($b->id, $mk());
        $g->update(['auto_assign' => 'off']);
        $this->assertNull($mk());
    }

    public function test_second_line_duration_per_priority()
    {
        $durations = LookupValue::query()->list('durations')->pluck('id')->values();
        $t = $this->ticket();
        $prio = LookupValue::find($t->priority_id);
        $prio->update(['meta' => array_merge($prio->meta ?? [], ['duration_id' => $durations[0], 'duration_id_2' => $durations[1]])]);
        $this->assertSame($durations[1], app(TicketService::class)->durationForPriority($prio->id, 2));
        $this->assertSame($durations[0], app(TicketService::class)->durationForPriority($prio->id, 1));

        Setting::put('tickets.general', ['escalation_duration' => 'priority']);
        $this->put("/meldingen/{$t->id}", $this->payload($t->fresh(), ['line' => 2]))->assertSessionHasNoErrors();
        $this->assertSame($durations[1], $t->fresh()->duration_id);
    }

    public function test_unregistered_caller_can_be_registered_from_the_ticket()
    {
        $svc = app(TicketService::class);
        $t = $svc->save(new Ticket, ['line' => 1, 'caller_name' => 'Eva Jansen', 'caller_email' => 'Info@EvaJansen.example', 'caller_phone' => '0612345678',
            'subject' => 'Test', 'operator_group_id' => $this->group->id], null);

        $this->post("/meldingen/{$t->id}/aanmelder-registreren")->assertSessionHasNoErrors()->assertSessionMissing('error');
        $p = Person::where('email', 'info@evajansen.example')->sole();
        $this->assertSame(['Eva', 'Jansen', '0612345678'], [$p->first_name, $p->last_name, $p->phone]);
        $t->refresh();
        $this->assertSame([$p->id, null, null], [$t->caller_id, $t->caller_name, $t->caller_email]);
        $this->assertContains("/personen/{$p->id}", session('open_tabs'));

        // Bestaande persoon met hetzelfde adres: koppelen, geen dubbele persoon
        $t2 = $svc->save(new Ticket, ['line' => 1, 'caller_name' => 'info@evajansen.example', 'caller_email' => 'info@evajansen.example',
            'subject' => 'Nog een', 'operator_group_id' => $this->group->id], null);
        $this->post("/meldingen/{$t2->id}/aanmelder-registreren");
        $this->assertSame($p->id, $t2->fresh()->caller_id);
        $this->assertSame(1, Person::where('email', 'info@evajansen.example')->count());
    }
}
