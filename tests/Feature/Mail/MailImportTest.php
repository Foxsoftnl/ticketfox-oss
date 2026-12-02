<?php

namespace Tests\Feature\Mail;

use App\Actions\Tenants\SeedTicketDefaults;
use App\Models\ActionEvent;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Category;
use App\Models\Change;
use App\Models\LookupValue;
use App\Models\MailAccount;
use App\Models\MailAction;
use App\Models\OperatorGroup;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\MailImportService;
use App\Services\TicketService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\InteractsWithTenant;
use Tests\TestCase;

class MailImportTest extends TestCase
{
    use InteractsWithTenant;

    private MailAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array']);
        app(SeedTicketDefaults::class)();
        $group = OperatorGroup::create(['name' => 'Servicedesk', 'tasks' => ['first_line', 'second_line']]);
        $this->account = MailAccount::create(['name' => 'Servicedesk', 'host' => 'imap.example.com', 'username' => 'servicedesk@example.com', 'password' => 'geheim',
            'line' => 1, 'operator_group_id' => $group->id, 'category_id' => Category::where('name', 'Hardware')->value('id'),
            'ticket_type_id' => LookupValue::where('name', 'Storing')->value('id')]);
        Person::create(['last_name' => 'Jansen', 'first_name' => 'Sanne', 'email' => 'sanne@example.com']);
    }

    private function eml(string $subject, string $body, array $extra = [], string $from = 'Sanne Jansen <sanne@example.com>', string $id = ''): string
    {
        $id = $id ?: uniqid().'@example.com';
        $headers = array_merge(["From: {$from}", 'To: servicedesk@example.com', "Subject: {$subject}", "Message-ID: <{$id}>", 'Date: Mon, 23 Nov 2026 10:00:00 +0100', 'MIME-Version: 1.0'], $extra);
        $boundary = 'b1';

        return implode("\r\n", $headers)."\r\nContent-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n\r\n"
            ."--{$boundary}\r\nContent-Type: text/html; charset=utf-8\r\n\r\n<html><body><p>{$body}</p><script>alert(1)</script></body></html>\r\n"
            ."--{$boundary}\r\nContent-Type: text/plain; name=\"log.txt\"\r\nContent-Disposition: attachment; filename=\"log.txt\"\r\nContent-Transfer-Encoding: base64\r\n\r\n".base64_encode('foutlog')."\r\n"
            ."--{$boundary}--\r\n";
    }

    public function test_new_mail_creates_ticket_and_reply_is_appended_and_reopens()
    {
        $svc = app(MailImportService::class);
        $log = $svc->importRaw($this->account, $this->eml('Printer doet het niet', 'De printer op de 2e is stuk'));
        $this->assertSame('created', $log->result, (string) $log->note);

        $t = Ticket::sole();
        $this->assertSame('Printer doet het niet', $t->subject);
        $this->assertSame('sanne@example.com', $t->caller->email);
        $this->assertSame('E-mail', $t->entryType->name);
        $this->assertStringContainsString('De printer op de 2e is stuk', $t->actions()->where('type', 'request')->value('body'));
        $this->assertStringNotContainsString('<script', $t->actions()->where('type', 'request')->value('body'));
        $this->assertSame('log.txt', $t->attachments()->where('is_original', false)->sole()->name);
        // De originele e-mail als .eml bij de melding
        $this->assertSame('message/rfc822', $t->attachments()->where('is_original', true)->sole()->mime);
        $eml = $t->attachments()->where('is_original', true)->sole();
        $this->actingAs($this->fullRightsUser());
        $mail = $this->getJson("/bijlagen/{$eml->id}/email")->assertOk()->assertJsonPath('subject', 'Printer doet het niet');
        $this->assertSame('log.txt', $mail->json('attachments.0.name'));
        $this->get("/bijlagen/{$eml->id}/email/".$mail->json('attachments.0.index'))->assertOk()->assertHeader('Content-Disposition');
        $this->assertSame('in', $t->emails()->sole()->direction);

        // Gereedmelden, dan reageert de aanmelder met het nummer in het onderwerp
        app(TicketService::class)->save($t->fresh(), ['completed' => true], null);
        $this->assertNotNull($t->fresh()->completed_at);
        $log = $svc->importRaw($this->account, $this->eml("RE: Uw melding {$t->number}: Printer doet het niet", 'Hij doet het nog steeds niet'));
        $this->assertSame('appended', $log->result, (string) $log->note);
        $this->assertSame("Melding {$t->number}", $log->target);
        $this->assertTrue($t->actions()->where('type', 'action')->where('body', 'like', '%nog steeds niet%')->exists());
        $this->assertNull($t->fresh()->completed_at, 'Gereedgemelde melding wordt heropend door een reactie');
        $this->assertSame(1, Ticket::count(), 'Geen nieuwe melding voor een reactie');
    }

    public function test_reply_by_mail_sets_configured_reply_status_but_not_on_completed_ticket()
    {
        $svc = app(MailImportService::class);
        $svc->importRaw($this->account, $this->eml('Scherm flikkert', 'Mijn scherm flikkert'));
        $t = Ticket::sole();
        $statuses = LookupValue::query()->list('statuses')->pluck('id', 'name');
        $waiting = $statuses->except([$t->status?->name])->first();
        $this->assertNotNull($waiting);

        // Zonder instelling: status blijft staan
        $before = $t->fresh()->status_id;
        $svc->importRaw($this->account, $this->eml("RE: Uw melding {$t->number}: Scherm flikkert", 'Nog steeds'));
        $this->assertSame($before, $t->fresh()->status_id);

        // Met instelling (Instellingen → Selfserviceportal): reactie per mail zet dezelfde status als in het portaal
        // Alleen de status instellen is niet genoeg: "ook bij reactie per e-mail" staat standaard uit
        Setting::put('portal.settings', ['reply_status_id' => (string) $waiting]);
        $svc->importRaw($this->account, $this->eml("RE: Uw melding {$t->number}: Scherm flikkert", 'Nog een keer'));
        $this->assertSame($before, $t->fresh()->status_id);
        Setting::put('portal.settings', ['reply_status_id' => (string) $waiting, 'reply_status_mail' => true]);
        $log = $svc->importRaw($this->account, $this->eml("RE: Uw melding {$t->number}: Scherm flikkert", 'Nu ook na herstart'));
        $this->assertSame('appended', $log->result, (string) $log->note);
        $this->assertSame($waiting, $t->fresh()->status_id);

        // Gereedgemeld: heropenen zoals voorheen, geen statusinstelling
        $other = $statuses->except([LookupValue::find($waiting)->name])->first();
        app(TicketService::class)->save($t->fresh(), ['completed' => true, 'status_id' => $other], null);
        $svc->importRaw($this->account, $this->eml("RE: Uw melding {$t->number}: Scherm flikkert", 'Toch weer'));
        $this->assertNull($t->fresh()->completed_at);
        $this->assertNotSame($waiting, $t->fresh()->status_id);
    }

    public function test_auto_replies_duplicates_and_unknown_senders_are_ignored()
    {
        $svc = app(MailImportService::class);
        $this->assertSame('ignored', $svc->importRaw($this->account, $this->eml('Automatisch antwoord: afwezig', 'Ik ben er niet', ['Auto-Submitted: auto-replied']))->result);
        $this->assertSame('ignored', $svc->importRaw($this->account, $this->eml('Out of Office', 'Weg'))->result);

        $raw = $this->eml('Vraag', 'Hoe werkt dit?', [], 'Sanne Jansen <sanne@example.com>', 'vast-id@example.com');
        $this->assertSame('created', $svc->importRaw($this->account, $raw)->result);
        $this->assertSame('ignored', $svc->importRaw($this->account, $raw)->result, 'Zelfde Message-ID niet nog eens');

        $this->account->update(['known_senders_only' => true]);
        $this->assertSame('ignored', $svc->importRaw($this->account, $this->eml('Spam', 'Koop nu', [], 'Onbekend <iemand@spam.example>'))->result);
        $this->assertSame(1, Ticket::count());

        // Onbekende afzender (zonder beperking) → melding met naam en adres van de afzender
        $this->account->update(['known_senders_only' => false]);
        $svc->importRaw($this->account, $this->eml('Laptop traag', 'Erg traag', [], 'Piet Bakker <piet@extern.example>'));
        $t = Ticket::latest('id')->first();
        $this->assertSame('Piet Bakker', $t->caller_name);
        $this->assertSame('piet@extern.example', $t->caller_email);
    }

    public function test_change_number_in_subject_creates_ticket_with_reference_never_on_the_change()
    {
        $c = Change::create(['subject' => 'Upgrade HiX', 'kind' => 'simple']);
        $log = app(MailImportService::class)->importRaw($this->account, $this->eml("Re: {$c->number} Upgrade HiX", 'Leverancier: gepland voor vrijdag'));
        $this->assertSame('created', $log->result);
        $this->assertStringContainsString("Verwijst naar wijziging {$c->number}", (string) $log->note);
        $this->assertFalse($c->cardActions()->where('body', 'like', '%gepland voor vrijdag%')->exists(), 'Nooit mail op een wijziging');
        $this->assertStringContainsString("Verwijst naar wijziging {$c->number}", Ticket::sole()->actions()->where('type', 'request')->value('body'));
    }

    public function test_reply_to_archived_ticket_becomes_new_ticket_with_reference()
    {
        $svc = app(MailImportService::class);
        $svc->importRaw($this->account, $this->eml('Printer stuk', 'Hij doet het niet'));
        $old = Ticket::sole();
        $old->archive();
        $log = $svc->importRaw($this->account, $this->eml("RE: Uw melding {$old->number}: Printer stuk", 'Nog steeds stuk'));
        $this->assertSame('created', $log->result);
        $this->assertStringContainsString("Reactie op gearchiveerde melding {$old->number}", (string) $log->note);
        $this->assertSame(2, Ticket::count());
        $this->assertFalse($old->actions()->where('type', 'action')->where('body', 'like', '%Nog steeds stuk%')->exists());
    }

    public function test_numbering_is_configurable_for_changes_and_only_the_set_format_is_recognised()
    {
        $old = Change::create(['subject' => 'Oud formaat', 'kind' => 'simple']);
        $this->assertMatchesRegularExpression('/^W\d{4} \d{3}$/', $old->number);
        Setting::put('changes.numbering', ['format' => 'CHG-{YYYY}-{####}', 'reset' => 'never']);
        $new = Change::create(['subject' => 'Nieuw formaat', 'kind' => 'simple']);
        $this->assertSame('CHG-'.now()->format('Y').'-0001', $new->number);
        $this->assertSame('CHG-'.now()->format('Y').'-0002', Change::create(['subject' => 'x', 'kind' => 'simple'])->number);

        $svc = app(MailImportService::class);
        // Alleen het ingestelde formaat wordt herkend; het oude niet meer
        $this->assertSame("wijziging {$new->number}", $svc->mentionedCard("Vraag over {$new->number}"));
        $this->assertNull($svc->mentionedCard("Re: {$old->number}"));
        // Meer cijfers dan het aantal # (na 9999) wordt ook herkend
        $big = Change::create(['subject' => 'Groot', 'kind' => 'simple']);
        $big->forceFill(['number' => 'CHG-'.now()->format('Y').'-10000'])->save();
        $this->assertSame('wijziging CHG-'.now()->format('Y').'-10000', $svc->mentionedCard('Re: CHG-'.now()->format('Y').'-10000'));
    }

    public function test_mailbox_management_screens_and_password_handling()
    {
        $this->actingAs($this->fullRightsUser());
        $this->get('/mailboxen')->assertOk();
        $this->get('/mailboxen/nieuw')->assertOk();
        $this->post('/mailboxen', ['name' => 'Facilitair', 'active' => true, 'provider' => 'imap', 'host' => 'imap.example.com', 'port' => 993, 'encryption' => 'ssl', 'validate_cert' => true,
            'username' => 'facilitair@example.com', 'password' => 'Wacht-1', 'folder' => 'INBOX', 'after_import' => 'move', 'processed_folder' => 'Verwerkt',
            'line' => '2', 'operator_group_id' => $this->account->operator_group_id, 'known_senders_only' => false, 'reopen_completed' => true])->assertSessionHasNoErrors();
        $m = MailAccount::where('name', 'Facilitair')->sole();
        $this->assertSame('Wacht-1', $m->password);
        $this->assertNotSame('Wacht-1', DB::connection('tenant')->table('mail_accounts')->where('id', $m->id)->value('password'), 'Versleuteld opgeslagen');
        $this->assertSame('', $this->get("/mailboxen/{$m->id}")->assertOk()->viewData('page')['props']['values']['password'], 'Wachtwoord niet naar de browser');

        $this->put("/mailboxen/{$m->id}", ['name' => 'Facilitair', 'active' => true, 'provider' => 'imap', 'host' => 'imap.example.com', 'port' => 993, 'encryption' => 'ssl', 'validate_cert' => true,
            'username' => 'facilitair@example.com', 'password' => '', 'folder' => 'INBOX', 'after_import' => 'read', 'line' => '2',
            'operator_group_id' => $this->account->operator_group_id, 'known_senders_only' => false, 'reopen_completed' => true])->assertSessionHasNoErrors();
        $this->assertSame('Wacht-1', $m->fresh()->password, 'Leeg wachtwoord = ongewijzigd');
        $this->assertSame(2, $m->fresh()->line);

        // Verbinding testen tegen een niet-bestaande server: nette foutmelding, geen crash
        $this->post("/mailboxen/{$m->id}/testen")->assertRedirect()->assertSessionHas('notice', fn ($n) => $n['title'] === 'Verbinding mislukt');

        // Extra map met eigen lijn en groep: wordt bewaard en meegenomen bij ophalen
        $infra = OperatorGroup::create(['name' => 'Infrabeheer', 'tasks' => ['second_line']]);
        $this->put("/mailboxen/{$m->id}", ['name' => 'Facilitair', 'active' => true, 'provider' => 'imap', 'host' => 'imap.example.com', 'port' => 993, 'encryption' => 'ssl', 'validate_cert' => true,
            'username' => 'facilitair@example.com', 'password' => '', 'folder' => 'INBOX', 'after_import' => 'read', 'line' => '1',
            'operator_group_id' => $this->account->operator_group_id, 'known_senders_only' => false, 'reopen_completed' => true,
            'folder_rules' => [['folder' => 'INBOX/Infra', 'label' => 'INBOX / Infra', 'line' => '2', 'operator_group_id' => $infra->id, 'category_id' => null]]])->assertSessionHasNoErrors();
        $this->assertSame([['folder' => 'INBOX', 'overrides' => []], ['folder' => 'INBOX/Infra', 'overrides' => ['line' => 2, 'operator_group_id' => $infra->id]]],
            $m->fresh()->foldersToImport());
        // Mappen ophalen zonder bereikbare server: nette foutmelding
        $this->getJson("/mailboxen/{$m->id}/mappen")->assertStatus(422)->assertJsonStructure(['error']);
    }

    public function test_quoted_history_is_stripped_from_replies()
    {
        $svc = app(MailImportService::class);
        $outlook = '<div><p>Het werkt weer, dank!</p></div><div id="appendonsend"></div><hr><div id="divRplyFwdMsg"><b>Van:</b> Servicedesk<br><b>Verzonden:</b> maandag<br><b>Onderwerp:</b> Uw melding</div><div><p>Beste Sanne, probeer opnieuw op te starten.</p></div>';
        $this->assertStringNotContainsString('opnieuw op te starten', $svc->stripQuoted($outlook));
        $this->assertStringContainsString('Het werkt weer', $svc->stripQuoted($outlook));

        $outlookText = '<p>Nog steeds kapot.</p><p><b>Van:</b> Servicedesk &lt;servicedesk@example.com&gt;<br><b>Verzonden:</b> 23 november 2026 10:00<br>Onderwerp: RE: melding</p><p>Oude tekst</p>';
        $this->assertSame('<p>Nog steeds kapot.</p>', trim($svc->stripQuoted($outlookText)));

        $gmail = '<div dir="ltr">Top, bedankt!</div><br><div class="gmail_quote"><div class="gmail_attr">Op ma 23 nov 2026 om 10:00 schreef Servicedesk:</div><blockquote>Oud</blockquote></div>';
        $this->assertStringNotContainsString('Oud', $svc->stripQuoted($gmail));

        $apple = '<p>Prima zo.</p><p>Op 23 nov. 2026, om 10:00 heeft Servicedesk &lt;sd@example.com&gt; het volgende geschreven:</p><blockquote type="cite">Oud bericht</blockquote>';
        $this->assertSame('<p>Prima zo.</p>', trim($svc->stripQuoted($apple)));

        $this->assertStringContainsString('Alleen citaat', $svc->stripQuoted('<blockquote>Alleen citaat</blockquote>'), 'Niets over = origineel houden');
    }

    public function test_reply_to_closed_ticket_creates_new_ticket()
    {
        $svc = app(MailImportService::class);
        $svc->importRaw($this->account, $this->eml('Printer stuk', 'Kapot'));
        $old = Ticket::sole();
        app(TicketService::class)->save($old, ['closed' => true], null);
        $this->assertNotNull($old->fresh()->closed_at);

        $log = $svc->importRaw($this->account, $this->eml("RE: Uw melding {$old->number}", 'Hij is weer stuk'));
        $this->assertSame('created', $log->result);
        $this->assertSame(2, Ticket::count());
        $new = Ticket::latest('id')->first();
        $this->assertStringContainsString("afgemelde melding {$old->number}", $new->actions()->where('type', 'request')->value('body'));
        $this->assertNotNull($old->fresh()->closed_at, 'Afgemelde melding blijft afgemeld');
    }

    public function test_microsoft_365_mailbox_via_graph()
    {
        $ms = MailAccount::create(['name' => 'M365', 'provider' => 'microsoft', 'mailbox' => 'servicedesk@org.example', 'ms_tenant_id' => 'tid', 'ms_client_id' => 'cid',
            'ms_client_secret' => 'geheim', 'folder' => 'INBOX', 'after_import' => 'move', 'processed_folder' => 'Verwerkt', 'line' => 1, 'operator_group_id' => $this->account->operator_group_id]);
        $mime = $this->eml('Telefoon kapot', 'Mijn telefoon start niet');
        Http::fake([
            'login.microsoftonline.com/tid/oauth2/v2.0/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/mailFolders/inbox' => Http::response(['id' => 'INBOXID']),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/mailFolders/INBOXID/messages*' => Http::response(['value' => [['id' => 'M1']]]),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/messages/M1/$value' => Http::response($mime),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/mailFolders?*' => Http::response(['value' => [['id' => 'DONEID']]]),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/messages/M1/move' => Http::response(['id' => 'M1b']),
        ]);

        $this->assertNull(app(MailImportService::class)->test($ms));
        $r = app(MailImportService::class)->run($ms);
        $this->assertSame(['processed' => 1, 'error' => null], $r);
        $this->assertSame('Telefoon kapot', Ticket::sole()->subject);
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/messages/M1/move') && $req['destinationId'] === 'DONEID');
        Http::assertSent(fn ($req) => str_contains($req->url(), 'oauth2/v2.0/token') && $req['grant_type'] === 'client_credentials');
    }

    public function test_address_rules_set_category_and_priority_per_alias()
    {
        $critical = LookupValue::query()->list('urgencies')->orderBy('position')->first();
        $web = Category::create(['name' => 'Websites']);
        $this->account->update(['address_rules' => [
            ['address' => 'Storingen@example.com', 'urgency_id' => $critical->id],
            ['address' => 'websitebeheer@example.com', 'category_id' => $web->id],
        ]]);
        $svc = app(MailImportService::class);

        // Alias in CC (zoals Outlook vaak doet) en hoofdletters maken niet uit
        $log = $svc->importRaw($this->account, $this->eml('Alles ligt eruit', 'Niets werkt meer', ['Cc: STORINGEN@example.com']));
        $this->assertSame('created', $log->result, (string) $log->note);
        $this->assertSame('Adresregel storingen@example.com', $log->note);
        $t = Ticket::latest('id')->first();
        $this->assertSame($critical->id, $t->urgency_id);
        $this->assertSame('Originele aanvraag per e-mail, binnengekomen op storingen@example.com', $t->attachments()->where('mime', 'message/rfc822')->value('description'));
        $this->assertSame('storingen@example.com', $t->emails()->value('to'));

        // Afleveradres (alias die niet in Aan/CC staat, bv. via doorsturen)
        $svc->importRaw($this->account, $this->eml('Website traag', 'De site is traag', ['Delivered-To: websitebeheer@example.com']));
        $this->assertSame($web->id, Ticket::latest('id')->first()->category_id);

        // Gewoon aan de servicedesk: instellingen van de mailbox
        $svc->importRaw($this->account, $this->eml('Vraag', 'Een vraag'));
        $plain = Ticket::latest('id')->first();
        $this->assertSame($this->account->category_id, $plain->category_id);
        $this->assertNotSame($critical->id, $plain->urgency_id);
    }

    public function test_saving_mailbox_with_empty_folder_fields_uses_defaults()
    {
        $this->actingAs($this->fullRightsUser());
        $a = $this->account;
        $this->put("/mailboxen/{$a->id}", ['name' => 'Servicedesk', 'active' => false, 'provider' => 'imap', 'host' => 'imap.example.com', 'port' => 993,
            'encryption' => 'ssl', 'validate_cert' => true, 'username' => 'servicedesk@example.com', 'password' => null, 'folder' => null,
            'after_import' => 'read', 'processed_folder' => null, 'line' => '1', 'operator_group_id' => $a->operator_group_id,
            'known_senders_only' => false, 'reopen_completed' => true])->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertSame('INBOX', $a->folder);
        $this->assertSame('Verwerkt', $a->processed_folder);
    }

    public function test_outlook_single_part_html_with_divs_keeps_text()
    {
        $html = '<html><head><meta charset="utf-8"></head><body><div dir="ltr" style="font-family: Aptos">Dit is een mail&nbsp;</div>'
            .'<div dir="ltr">Tweede regel</div><table><tr><td>Met groet,</td><td>Sam</td></tr></table></body></html>';
        $raw = implode("\r\n", ['From: "Sanne" <sanne@example.com>', 'To: <servicedesk@example.com>', 'Subject: Outlook-mail', 'Message-ID: <outlook-1@example.com>',
            'Date: Fri, 27 Nov 2026 21:55:59 +0100', 'MIME-Version: 1.0', 'Content-Transfer-Encoding: base64', 'Content-Type: text/html; charset="utf-8"'])
            ."\r\n\r\n".chunk_split(base64_encode($html), 76, "\r\n");

        $log = app(MailImportService::class)->importRaw($this->account, $raw);
        $this->assertSame('created', $log->result, (string) $log->note);
        $body = Ticket::sole()->actions()->where('type', 'request')->value('body');
        $this->assertStringContainsString('Dit is een mail', $body);
        $this->assertStringContainsString('Tweede regel', $body);
        $this->assertStringContainsString('Sam', $body);
        $this->assertStringNotContainsString('(lege e-mail)', $body);
    }

    public function test_reply_keeps_full_original_mail_hidden_for_caller()
    {
        $svc = app(MailImportService::class);
        $svc->importRaw($this->account, $this->eml('Printer stuk', 'Hij doet het niet'));
        $t = Ticket::sole();
        $svc->importRaw($this->account, $this->eml("Re: Melding ontvangen: {$t->number} Printer stuk", 'Nog steeds stuk'));

        $emls = $t->attachments()->where('mime', 'message/rfc822')->reorder()->orderBy('id')->get();
        $this->assertCount(2, $emls);
        $this->assertStringStartsWith('Reactie per e-mail van', $emls[1]->description);
        $this->assertFalse((bool) $emls[1]->visible_to_caller);
        $this->assertTrue((bool) $emls[1]->is_original);
        $this->assertSame($t->actions()->where('type', 'action')->value('id'), $emls[1]->ticket_action_id);
    }

    public function test_microsoft_mail_moves_to_folder_of_address_rule_including_subfolders()
    {
        $ms = MailAccount::create(['name' => 'M365', 'provider' => 'microsoft', 'mailbox' => 'servicedesk@org.example', 'ms_tenant_id' => 'tid', 'ms_client_id' => 'cid',
            'ms_client_secret' => 'geheim', 'folder' => 'INBOX', 'after_import' => 'moveread', 'processed_folder' => 'Meldingen', 'line' => 1, 'operator_group_id' => $this->account->operator_group_id,
            'address_rules' => [['address' => 'monitoring@org.example', 'folder' => 'Infra/Monitoring']]]);
        $mime = $this->eml('Back-up mislukt', 'Job faalde', ['Cc: monitoring@org.example']);
        Http::fake([
            'login.microsoftonline.com/tid/oauth2/v2.0/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/mailFolders/inbox' => Http::response(['id' => 'INBOXID']),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/mailFolders/INBOXID/messages*' => Http::response(['value' => [['id' => 'M1']]]),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/messages/M1/$value' => Http::response($mime),
            // "Infra" bestaat, "Monitoring" daaronder nog niet → aanmaken
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/mailFolders?*' => Http::response(['value' => [['id' => 'INFRAID']]]),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/mailFolders/INFRAID/childFolders?*' => Http::response(['value' => []]),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/mailFolders/INFRAID/childFolders' => Http::response(['id' => 'MONID']),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/messages/M1/move' => Http::response(['id' => 'M1b']),
            'graph.microsoft.com/v1.0/users/servicedesk%40org.example/messages/M1' => Http::response(['id' => 'M1']),
        ]);

        $this->assertSame(['processed' => 1, 'error' => null], app(MailImportService::class)->run($ms));
        Http::assertSent(fn ($req) => $req->method() === 'POST' && str_ends_with($req->url(), '/mailFolders/INFRAID/childFolders') && $req['displayName'] === 'Monitoring');
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/messages/M1/move') && $req['destinationId'] === 'MONID');
        // Verplaatsen én als gelezen markeren
        Http::assertSent(fn ($req) => $req->method() === 'PATCH' && str_ends_with($req->url(), '/messages/M1') && $req['isRead'] === true);
    }

    public function test_spam_prevention_blocks_without_importing_and_logs_reason()
    {
        $this->account->update(['spam_rules' => ['enabled' => true, 'server_flag' => true, 'senders' => "@spam.example\nbaas@nep.example", 'allow' => 'vip@spam.example',
            'subject' => "win een\nunsubscribe", 'body' => 'bitcoin', 'extensions' => 'exe, .js', 'action' => 'folder', 'folder' => 'Ongewenste e-mail']]);
        $svc = app(MailImportService::class);

        $cases = [
            [$this->eml('Hallo', 'Tekst', [], 'Spammer <x@spam.example>'), 'Spamfilter: afzender @spam.example'],
            [$this->eml('WIN EEN iPhone', 'Tekst'), 'Spamfilter: "win een" in het onderwerp'],
            [$this->eml('Vraag', 'Koop nu Bitcoin'), 'Spamfilter: "bitcoin" in de tekst'],
            [$this->eml('Factuur', 'Zie bijlage', ['X-Spam-Flag: YES']), 'Spamfilter: door de mailserver als spam gemarkeerd'],
        ];
        foreach ($cases as [$raw, $reason]) {
            $log = $svc->importRaw($this->account, $raw);
            $this->assertSame('ignored', $log->result);
            $this->assertSame($reason, $log->note);
            $this->assertSame('Ongewenste e-mail', $svc->targetFolder);
            $this->assertTrue($svc->forceRead);
        }
        $this->assertSame(0, Ticket::count());

        // Altijd toestaan gaat voor alles; uit = niets tegenhouden
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('Hallo', 'Tekst', [], 'Vip <vip@spam.example>'))->result);
        $this->assertFalse($svc->forceRead);
        $this->account->update(['spam_rules' => ['enabled' => false, 'senders' => '@spam.example']]);
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('Hoi', 'Tekst', [], 'Spammer <y@spam.example>'))->result);
    }

    public function test_spam_prevention_skip_follows_normal_folder_and_attachment_rule()
    {
        $this->account->update(['address_rules' => [['address' => 'storingen@example.com', 'folder' => 'Meldingen/Storingen']],
            'spam_rules' => ['enabled' => true, 'extensions' => 'txt', 'action' => 'skip']]);
        $svc = app(MailImportService::class);
        $log = $svc->importRaw($this->account, $this->eml('Log', 'Zie bijlage', ['Cc: storingen@example.com']));
        $this->assertSame('Spamfilter: bijlage .txt', $log->note);
        $this->assertSame('Meldingen/Storingen', $svc->targetFolder);
        $this->assertTrue($svc->forceRead);
    }

    public function test_spam_settings_are_saved_from_the_mailbox_card()
    {
        $this->actingAs($this->fullRightsUser());
        $a = $this->account;
        $this->put("/mailboxen/{$a->id}", ['name' => 'Servicedesk', 'active' => false, 'provider' => 'imap', 'host' => 'imap.example.com', 'port' => 993,
            'encryption' => 'ssl', 'validate_cert' => true, 'username' => 'servicedesk@example.com', 'folder' => 'INBOX', 'after_import' => 'moveread', 'processed_folder' => 'Meldingen',
            'line' => '1', 'operator_group_id' => $a->operator_group_id, 'known_senders_only' => false, 'reopen_completed' => true,
            'spam_enabled' => true, 'spam_server_flag' => false, 'spam_senders' => '@spam.example', 'spam_action' => 'skip', 'spam_folder' => 'Prullenbak'])->assertSessionHasNoErrors();
        $s = $a->fresh()->spamSettings();
        $this->assertTrue($s['enabled']);
        $this->assertFalse($s['server_flag']);
        $this->assertSame('@spam.example', $s['senders']);
        $this->assertSame('skip', $s['action']);
        $this->assertSame('moveread', $a->fresh()->after_import);
    }

    public function test_spam_words_are_split_by_enter_only_and_keep_spaces()
    {
        $this->account->update(['spam_rules' => ['enabled' => true, 'server_flag' => false, 'body' => "ne gen\nprijs, gratis"]]);
        $svc = app(MailImportService::class);
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('Vraag', 'Om negen uur kom ik'))->result);
        $this->assertSame('Spamfilter: "ne gen" in de tekst', $svc->importRaw($this->account, $this->eml('Vraag', 'Dit is ne  gen test'))->note);
        // Komma hoort bij het zinsdeel: "prijs" alleen of "gratis" alleen wordt niet tegengehouden
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('Vraag', 'De prijs is gratis'))->result);
        $this->assertSame('ignored', $svc->importRaw($this->account, $this->eml('Actie', 'Win een prijs, gratis!'))->result);
    }

    public function test_spam_sender_is_informed_once_with_reason_but_never_when_spoofed()
    {
        // Knop "Spam-mailactie aanmaken": mailactie in Actiebeheer, gekoppeld aan de mailbox, kaart gaat open
        $this->actingAs($this->fullRightsUser());
        $this->post("/mailboxen/{$this->account->id}/spam-mailactie")->assertSessionHasNoErrors();
        $actionId = $this->account->fresh()->spamSettings()['notify_action_id'];
        $this->assertSame('Spampreventie → Afzender', MailAction::find($actionId)->name);
        $this->assertContains("/actiebeheer/acties/{$actionId}", session('open_tabs'));
        // Nog een keer: zelfde actie, geen tweede
        $this->post("/mailboxen/{$this->account->id}/spam-mailactie");
        $this->assertSame(1, MailAction::where('name', 'Spampreventie → Afzender')->count());

        $this->account->update(['spam_rules' => ['enabled' => true, 'server_flag' => true, 'extensions' => 'txt', 'notify' => true, 'notify_action_id' => $actionId]]);
        $svc = app(MailImportService::class);

        $klant = 'Klant <klant@klant.example>';
        $log = $svc->importRaw($this->account, $this->eml('Log', 'Zie bijlage', [], $klant));
        $this->assertSame('Spamfilter: bijlage .txt · afzender ingelicht', $log->note);
        $sent = collect(app('mailer')->getSymfonyTransport()->messages())->map(fn ($m) => $m->getOriginalMessage());
        $this->assertCount(1, $sent);
        $this->assertSame('klant@klant.example', $sent[0]->getTo()[0]->getAddress());
        $this->assertSame('Je e-mail is niet afgeleverd: Log', $sent[0]->getSubject());
        $this->assertStringContainsString('bijlage .txt', $sent[0]->getHtmlBody());
        // Zelfde afzender binnen 24 uur: geen tweede bericht; eigen domein nooit
        $this->assertSame('Spamfilter: bijlage .txt', $svc->importRaw($this->account, $this->eml('Log 2', 'Zie bijlage', [], $klant))->note);
        $this->assertSame('Spamfilter: bijlage .txt', $svc->importRaw($this->account, $this->eml('Log 3', 'Zie bijlage'))->note);
        // Door de mailserver als spam gemarkeerd (vaak vervalst): nooit antwoorden; noreply ook niet
        $this->assertStringNotContainsString('ingelicht', $svc->importRaw($this->account, $this->eml('X', 'Y', ['X-Spam-Flag: YES'], 'Iemand <iemand@elders.example>'))->note);
        $this->assertStringNotContainsString('ingelicht', $svc->importRaw($this->account, $this->eml('X', 'Y', [], 'No Reply <noreply@elders.example>'))->note);
    }

    public function test_spam_sender_rules_support_tld_and_wildcards()
    {
        $this->account->update(['spam_rules' => ['enabled' => true, 'server_flag' => false, 'senders' => ".cn\n*@*.ru\nnieuws*@*", 'allow' => '']]);
        $svc = app(MailImportService::class);
        $this->assertSame('Spamfilter: afzender .cn', $svc->importRaw($this->account, $this->eml('A', 'B', [], 'X <x@shop.example.cn>'))->note);
        $this->assertSame('Spamfilter: afzender *@*.ru', $svc->importRaw($this->account, $this->eml('A', 'B', [], 'Y <y@mail.ru>'))->note);
        $this->assertSame('Spamfilter: afzender nieuws*@*', $svc->importRaw($this->account, $this->eml('A', 'B', [], 'N <nieuwsbrief@klant.nl>'))->note);
        // Zwitserland (.ch) en een adres dat alleen "cn" bevat: niet tegenhouden
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('A', 'B', [], 'Z <z@firma.ch>'))->result);
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('A', 'B', [], 'C <cn@klant.nl>'))->result);
    }

    public function test_automatic_mail_is_imported_without_confirmation()
    {
        $confirm = MailAction::create(['name' => 'Bevestiging', 'to' => '[E-mail_aanmelder]', 'subject' => 'Bevestiging [Meldingnummer]', 'body' => '<p>Ontvangen</p>']);
        ActionEvent::create(['name' => 'Melding gemaakt', 'trigger' => 'created', 'active' => true])->actions()->attach($confirm->id);
        $svc = app(MailImportService::class);

        // Gewone mail: bevestiging naar de aanmelder
        $log = $svc->importRaw($this->account, $this->eml('Vraag', 'Hoe werkt dit?'));
        $this->assertSame('created', $log->result, (string) $log->note);
        $this->assertSame(1, Ticket::latest('id')->first()->emails()->where('direction', 'out')->count());

        // Monitoring (Auto-Submitted: auto-generated) en GitHub (List-Id): wel een melding, geen bevestiging
        foreach ([['Auto-Submitted: auto-generated'], ['List-Id: <repo.github.com>', 'Precedence: list']] as $i => $headers) {
            $log = $svc->importRaw($this->account, $this->eml("Back-up mislukt {$i}", 'Job 1 faalde', $headers, 'Proxmox <service@monitor.example>'));
            $this->assertSame('created', $log->result, (string) $log->note);
            $this->assertStringContainsString('Automatische mail: geen bevestiging', (string) $log->note);
            $this->assertSame(0, Ticket::latest('id')->first()->emails()->where('direction', 'out')->count());
        }
        // Afwezigheidsberichten blijven genegeerd (reactie op onze mail: lusgevaar)
        $this->assertSame('ignored', $svc->importRaw($this->account, $this->eml('Afwezig', 'Weg', ['Auto-Submitted: auto-replied']))->result);
        // Daarna weer gewoon bevestigen
        $svc->importRaw($this->account, $this->eml('Nog een vraag', 'Hoe?'));
        $this->assertSame(1, Ticket::latest('id')->first()->emails()->where('direction', 'out')->count());
    }

    public function test_too_many_mails_from_one_sender_are_blocked_except_unlimited_addresses()
    {
        $this->account->update(['spam_rules' => ['flood_max' => 2, 'flood_minutes' => 10, 'flood_block' => 60],
            'address_rules' => [['address' => 'monitoring@example.com', 'unlimited' => true]]]);
        $svc = app(MailImportService::class);
        $from = 'Lus <lus@elders.example>';

        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('1', 'x', [], $from))->result);
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('2', 'x', [], $from))->result);
        $log = $svc->importRaw($this->account, $this->eml('3', 'x', [], $from));
        $this->assertSame('ignored', $log->result);
        $this->assertStringContainsString('Te veel mail van dit adres (meer dan 2 in 10 minuten): geblokkeerd tot', (string) $log->note);
        $this->assertStringContainsString('geblokkeerd tot', (string) $svc->importRaw($this->account, $this->eml('4', 'x', [], $from))->note);
        // Een ander adres gewoon door; een adres met "Geen limiet" ook
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('Ander', 'x'))->result);
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('5', 'x', ['Delivered-To: monitoring@example.com'], $from))->result);
        // Na de blokkade weer door
        $this->travel(61)->minutes();
        $this->assertSame('created', $svc->importRaw($this->account, $this->eml('6', 'x', [], $from))->result);
        $this->assertSame(5, Ticket::count());
    }

    public function test_flood_settings_are_saved_from_the_mailbox_card()
    {
        $this->actingAs($this->fullRightsUser());
        $values = $this->get("/mailboxen/{$this->account->id}")->viewData('page')['props']['values'];
        $this->assertSame([5, 10, 60], [$values['spam_flood_max'], $values['spam_flood_minutes'], $values['spam_flood_block']]);
        $this->put("/mailboxen/{$this->account->id}", array_merge($values, ['spam_flood_max' => '3', 'spam_flood_minutes' => '', 'spam_flood_block' => '30',
            'address_rules' => [['address' => 'monitoring@example.com', 'unlimited' => true]]]))->assertSessionHasNoErrors();
        $a = $this->account->fresh();
        $this->assertSame([3, 10, 30], [$a->spamSettings()['flood_max'], $a->spamSettings()['flood_minutes'], $a->spamSettings()['flood_block']]);
        $this->assertTrue($a->addressRuleFor(['monitoring@example.com'])['unlimited']);
    }

    public function test_mailbox_with_secret_from_another_key_still_opens()
    {
        // Acceptatie na verversen vanaf productie: geheim versleuteld met een andere sleutel → leeg, geen fout
        DB::table('mail_accounts')->where('id', $this->account->id)->update(['password' => 'eyJpdiI6Im5pZXQtZ2VsZGlnIn0=']);
        $this->assertNull($this->account->fresh()->password);
        $this->actingAs($this->fullRightsUser());
        $this->get("/mailboxen/{$this->account->id}")->assertOk();
        // Opnieuw invullen werkt gewoon
        $this->account->fresh()->update(['password' => 'nieuw']);
        $this->assertSame('nieuw', $this->account->fresh()->password);
    }

    public function test_plain_text_mail_with_html_entities_shows_normal_characters()
    {
        // Proxmox zet HTML-codes in de platte tekst: niet letterlijk tonen
        $raw = implode("\r\n", ['From: Proxmox <service@monitor.example>', 'To: servicedesk@example.com', 'Subject: Test notification',
            'Message-ID: <'.uniqid().'@monitor.example>', 'Auto-Submitted: auto-generated', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=utf-8'])
            ."\r\n\r\nThis is a test of the notification target &#039;monitoring-mail&#039; & co.\r\n";
        $this->assertSame('created', app(MailImportService::class)->importRaw($this->account, $raw)->result);
        $body = Ticket::sole()->actions()->where('type', 'request')->value('body');
        $this->assertStringNotContainsString('&amp;#039;', $body);
        $this->assertSame("This is a test of the notification target 'monitoring-mail' & co.", html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5));
    }

    public function test_validation_messages_use_the_field_label()
    {
        $this->actingAs($this->fullRightsUser());
        $this->post('/mailboxen', ['name' => 'Nieuw', 'provider' => 'microsoft', 'line' => '1'])
            ->assertSessionHasErrors(['ms_client_secret' => 'Clientgeheim is verplicht.']);
    }

    public function test_one_mentioned_object_is_linked_but_not_when_several()
    {
        $type = AssetType::create(['name' => 'Server', 'fields' => []]);
        $prod = Asset::create(['asset_type_id' => $type->id, 'number' => 'FC1C113', 'data' => ['hostnaam' => 'AS0P0018']]);
        Asset::create(['asset_type_id' => $type->id, 'number' => 'FC4', 'data' => ['hostnaam' => 'pve04']]);
        $old = Asset::create(['asset_type_id' => $type->id, 'number' => 'FC1C110', 'data' => []]);
        $old->archive();
        $svc = app(MailImportService::class);

        // Nummer met streepje in het onderwerp
        $log = $svc->importRaw($this->account, $this->eml('Storing FC1-C113', 'Site ligt eruit'));
        $this->assertSame($prod->id, Ticket::latest('id')->first()->asset_id);
        $this->assertStringContainsString('Object FC1C113 herkend', (string) $log->note);
        // Hostnaam in de tekst
        $svc->importRaw($this->account, $this->eml('Node offline', 'pve04 reageert niet meer'));
        $this->assertSame('FC4', Ticket::latest('id')->first()->asset?->number);
        // Twee objecten genoemd: niets koppelen; gearchiveerd telt niet; een woord dat er alleen op lijkt ook niet
        $svc->importRaw($this->account, $this->eml('Back-up mislukt', 'FC1C113 en pve04 zijn niet gelukt'));
        $this->assertNull(Ticket::latest('id')->first()->asset_id);
        $svc->importRaw($this->account, $this->eml('Oud', 'FC1C110 en de pve04x'));
        $this->assertNull(Ticket::latest('id')->first()->asset_id);
    }

    public function test_encoded_subject_in_several_parts_is_decoded()
    {
        $this->assertSame('CV / Resume Full Stack IT Engineer · AI, Data & BI',
            MailImportService::decodeHeader('=?utf-8?B?Q1YgLyBSZXN1bWUgRnVsbCBTdGFjayBJVCBFbmdpbmVlciA=?= =?utf-8?B?wrcgQUksIERhdGEgJiBCSQ==?='));
        $this->assertSame('Gewoon onderwerp', MailImportService::decodeHeader('Gewoon onderwerp'));
        $log = app(MailImportService::class)->importRaw($this->account, $this->eml('=?utf-8?B?Q1YgLyBSZXN1bWUgRnVsbCBTdGFjayBJVCBFbmdpbmVlciA=?= =?utf-8?B?wrcgQUksIERhdGEgJiBCSQ==?=', 'x'));
        $this->assertSame('CV / Resume Full Stack IT Engineer · AI, Data & BI', $log->subject);
        $this->assertSame('CV / Resume Full Stack IT Engineer · AI, Data & BI', Ticket::latest('id')->first()->subject);
    }
}
